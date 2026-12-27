<?php
declare(strict_types=1);

/**
 * Pemeriksaan kesehatan sistem untuk dashboard & halaman developer.
 * Setiap hasil: ['name', 'status' => ok|warn|error, 'detail', 'href' => ?string]
 */
final class SystemCheck
{
    public const TABLES = [
        'barang', 'cctv', 'detail_opname', 'detail_pesanan', 'log_scan', 'orders', 'packing', 'picking',
        'rak', 'rak_cctv', 'rak_slot', 'rfid_tag', 'scanner', 'stock', 'stock_opname', 'tingkat_rak', 'users',
    ];

    public static function run(): array
    {
        $r = [];

        // Lingkungan
        $r[] = self::item('Versi PHP', version_compare(PHP_VERSION, '8.1.0', '>=') ? 'ok' : 'error',
            'PHP ' . PHP_VERSION . ' (minimal 8.1)');
        $r[] = self::item('Ekstensi pdo_mysql', extension_loaded('pdo_mysql') ? 'ok' : 'error',
            extension_loaded('pdo_mysql') ? 'Aktif' : 'Belum aktif');
        $r[] = self::item('Kunci API scanner', cfg('scan_api_key') === 'ganti-dengan-kunci-rahasia' ? 'warn' : 'ok',
            cfg('scan_api_key') === 'ganti-dengan-kunci-rahasia' ? 'Masih memakai kunci bawaan, segera ganti di config/app.php' : 'Sudah diganti');

        // Database
        $version = (string) Database::value('SELECT VERSION()');
        $r[] = self::item('Koneksi database', 'ok', 'Terhubung ke ' . (string) Database::value('SELECT DATABASE()') . ' (' . $version . ')');

        $r[] = self::item('Migrasi alur pesanan', Flow::ready() ? 'ok' : 'error',
            Flow::ready() ? 'Kolom orders.id_packing tersedia' : 'Jalankan database/migrasi_01_alur_pesanan.sql di phpMyAdmin', Flow::ready() ? null : 'pages/orders.php');

        $existing = array_column(Database::all('SHOW TABLES'), null);
        $names = [];
        foreach ($existing as $row) {
            $names[] = (string) array_values($row)[0];
        }
        $missing = array_diff(self::TABLES, $names);
        $r[] = self::item('Tabel database', $missing ? 'error' : 'ok',
            $missing ? 'Tabel hilang: ' . implode(', ', $missing) : count(self::TABLES) . ' tabel lengkap');
        if ($missing) {
            return $r;
        }

        // Integritas data
        $checks = [
            ['Barang tanpa rak', 'SELECT COUNT(*) FROM barang WHERE id_rak IS NULL', 'pages/barang.php'],
            ['Stok di bawah minimum', 'SELECT COUNT(*) FROM barang WHERE stok <= stok_minimum', 'pages/barang.php'],
            ['RFID tag belum dipasang di tingkat rak', 'SELECT COUNT(*) FROM rfid_tag WHERE id_tingkat IS NULL', 'pages/rfid_tag.php'],
            ['Rak belum punya tingkat', 'SELECT COUNT(*) FROM rak r WHERE NOT EXISTS (SELECT 1 FROM tingkat_rak t WHERE t.id_rak = r.id_rak)', 'pages/tingkat_rak.php'],
            ['Rak belum dipantau CCTV', 'SELECT COUNT(*) FROM rak r WHERE NOT EXISTS (SELECT 1 FROM rak_cctv x WHERE x.id_rak = r.id_rak)', 'pages/integrasi_cctv.php'],
            ['Order selesai di-picking tetapi belum punya packing', Flow::ready()
                ? "SELECT COUNT(*) FROM orders o JOIN picking p ON p.id_picking = o.id_picking WHERE p.status = 'selesai' AND o.id_packing IS NULL" : 'SELECT 0', 'pages/orders.php'],
            ['Picking menggantung lebih dari 24 jam', "SELECT COUNT(*) FROM picking WHERE status = 'proses' AND waktu_mulai < (NOW() - INTERVAL 1 DAY)", 'pages/picking.php'],
        ];
        foreach ($checks as [$name, $sql, $href]) {
            $n = (int) Database::value($sql, [], 0);
            $r[] = self::item($name, $n > 0 ? 'warn' : 'ok', $n > 0 ? $n . ' data perlu diperiksa' : 'Tidak ada masalah', $n > 0 ? $href : null);
        }

        $multi = (int) Database::value('SELECT COUNT(*) FROM (SELECT id_rak FROM barang WHERE id_rak IS NOT NULL GROUP BY id_rak HAVING COUNT(*) > 1) x', [], 0);
        $r[] = self::item('Rak berisi lebih dari satu jenis barang', $multi ? 'warn' : 'ok', $multi ? $multi . ' rak melanggar aturan satu rak satu barang' : 'Tidak ada pelanggaran', $multi ? 'pages/rak.php' : null);
        $mismatch = (int) Database::value('SELECT COUNT(*) FROM barang b WHERE b.id_rak IS NOT NULL
            AND (SELECT COUNT(*) FROM rak_slot s WHERE s.id_barang = b.id_barang) <> LEAST(b.stok, (SELECT COUNT(*) FROM rak_slot s2 WHERE s2.id_rak = b.id_rak))', [], 0);
        $r[] = self::item('Stok sesuai posisi di rak', $mismatch ? 'warn' : 'ok', $mismatch ? $mismatch . ' barang belum sinkron (buka Peta rak untuk menyelaraskan)' : 'Semua posisi sesuai stok', $mismatch ? 'pages/peta_rak.php' : null);

        $devs = (int) Database::value("SELECT COUNT(*) FROM users WHERE role = 'developer'", [], 0);
        $r[] = self::item('Akun developer', $devs > 0 ? 'ok' : 'error', $devs . ' akun developer');

        return $r;
    }

    /** Jumlah baris tiap tabel untuk halaman developer. */
    public static function tableCounts(): array
    {
        $out = [];
        foreach (self::TABLES as $t) {
            $out[$t] = (int) Database::value("SELECT COUNT(*) FROM `$t`", [], 0);
        }
        return $out;
    }

    /** Ringkasan: jumlah error & peringatan. */
    public static function summary(array $results): array
    {
        $s = ['ok' => 0, 'warn' => 0, 'error' => 0];
        foreach ($results as $x) {
            $s[$x['status']]++;
        }
        return $s;
    }

    private static function item(string $name, string $status, string $detail, ?string $href = null): array
    {
        return ['name' => $name, 'status' => $status, 'detail' => $detail, 'href' => $href];
    }
}
