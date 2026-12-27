<?php
declare(strict_types=1);

/**
 * Peta rak: posisi box per rak (kode 1A..5D).
 *
 *  - Satu rak = 4 sekat (A..D) x 5 posisi = 20 posisi (1 stok = 1 box).
 *  - Sekat memakai tabel tingkat_rak (nomor 1..4, kapasitas_box 5); tiap posisi satu baris di rak_slot.
 *  - Angka stok barang adalah sumber kebenaran. Posisi terisi selalu mengikuti stok lewat resync():
 *    posisi kosong diisi dari yang paling depan (1A), posisi yang diambil dibebaskan dari yang paling depan.
 *  - Satu rak hanya boleh dipakai satu jenis barang (barang.id_rak).
 */
final class Slots
{
    public const SEKAT = 4;
    public const KAPASITAS = 5;

    /** Urutan posisi: sekat (nomor tingkat), lalu nomor posisi. */
    private const ORDER = 'CAST(t.nomor_tingkat AS UNSIGNED), t.id_tingkat, s.nomor';

    public static function ready(): bool
    {
        static $ok = null;
        return $ok ??= (bool) Database::value(
            "SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'rak_slot'"
        );
    }

    /** Tampilkan petunjuk SQL jika tabel rak_slot belum ada, lalu hentikan halaman. */
    public static function requireReady(): void
    {
        if (self::ready()) {
            return;
        }
        render_header('Perlu pembaruan database', ['subtitle' => 'Jalankan satu kali perintah SQL di bawah']);
        echo '<div class="card pad"><p>Peta rak membutuhkan satu tabel baru. Buka phpMyAdmin, pilih database, tab <strong>SQL</strong>, '
           . 'tempel perintah berikut, lalu klik Go. Setelah itu muat ulang halaman ini.</p>'
           . '<pre class="code">' . e(self::migrationSql()) . '</pre>'
           . '<p class="note">Perintah yang sama ada di berkas <code>database/migrasi_02_peta_rak.sql</code>. Data yang ada tidak hilang; posisi rak dibuat otomatis dari stok.</p></div>';
        render_footer();
        exit;
    }

    public static function migrationSql(): string
    {
        return "CREATE TABLE `rak_slot` (
  `id_slot` int(11) NOT NULL AUTO_INCREMENT,
  `id_rak` int(11) NOT NULL,
  `id_tingkat` int(11) NOT NULL,
  `nomor` tinyint(4) NOT NULL,
  `kode` varchar(10) NOT NULL,
  `id_barang` int(11) DEFAULT NULL,
  PRIMARY KEY (`id_slot`),
  UNIQUE KEY `uniq_tingkat_nomor` (`id_tingkat`,`nomor`),
  KEY `id_rak` (`id_rak`),
  KEY `id_barang` (`id_barang`),
  CONSTRAINT `rak_slot_ibfk_1` FOREIGN KEY (`id_rak`) REFERENCES `rak` (`id_rak`),
  CONSTRAINT `rak_slot_ibfk_2` FOREIGN KEY (`id_tingkat`) REFERENCES `tingkat_rak` (`id_tingkat`),
  CONSTRAINT `rak_slot_ibfk_3` FOREIGN KEY (`id_barang`) REFERENCES `barang` (`id_barang`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `barang` DROP COLUMN `jumlah`;";
    }

    public static function letter(int $index): string
    {
        return chr(ord('A') + $index);
    }

    /** Pastikan rak punya sekat dan semua posisinya (idempotent, tidak menghapus apa pun). */
    public static function build(int $rakId): void
    {
        if (!self::ready()) {
            return;
        }
        $levels = self::levels($rakId);
        if (!$levels) {
            for ($i = 1; $i <= self::SEKAT; $i++) {
                Database::run('INSERT INTO tingkat_rak (id_rak, nomor_tingkat, kapasitas_box) VALUES (:r, :n, :k)',
                    ['r' => $rakId, 'n' => (string) $i, 'k' => self::KAPASITAS]);
            }
            $levels = self::levels($rakId);
        }
        foreach ($levels as $idx => $t) {
            $cap = (int) $t['kapasitas_box'] > 0 ? (int) $t['kapasitas_box'] : self::KAPASITAS;
            $have = array_column(Database::all('SELECT nomor FROM rak_slot WHERE id_tingkat = :t', ['t' => $t['id_tingkat']]), 'nomor');
            for ($n = 1; $n <= $cap; $n++) {
                if (!in_array((string) $n, array_map('strval', $have), true)) {
                    Database::run('INSERT INTO rak_slot (id_rak, id_tingkat, nomor, kode) VALUES (:r, :t, :n, :k)',
                        ['r' => $rakId, 't' => $t['id_tingkat'], 'n' => $n, 'k' => $n . self::letter($idx)]);
                }
            }
        }
    }

    private static function levels(int $rakId): array
    {
        return Database::all(
            'SELECT t.id_tingkat, t.nomor_tingkat, t.kapasitas_box FROM tingkat_rak t WHERE t.id_rak = :r
              ORDER BY CAST(t.nomor_tingkat AS UNSIGNED), t.id_tingkat',
            ['r' => $rakId]
        );
    }

    /** Kapasitas rak (jumlah posisi). Posisi dibuat bila belum ada. */
    public static function capacity(int $rakId): int
    {
        if (!self::ready()) {
            return PHP_INT_MAX;
        }
        $n = (int) Database::value('SELECT COUNT(*) FROM rak_slot WHERE id_rak = :r', ['r' => $rakId], 0);
        if ($n === 0) {
            self::build($rakId);
            $n = (int) Database::value('SELECT COUNT(*) FROM rak_slot WHERE id_rak = :r', ['r' => $rakId], 0);
        }
        return $n;
    }

    /** Samakan posisi terisi dengan stok barang (maksimal kapasitas rak). */
    public static function resync(int $barangId): void
    {
        if (!self::ready()) {
            return;
        }
        $b = Database::one('SELECT id_rak, stok FROM barang WHERE id_barang = :b', ['b' => $barangId]);
        if (!$b || !$b['id_rak']) {
            Database::run('UPDATE rak_slot SET id_barang = NULL WHERE id_barang = :b', ['b' => $barangId]);
            return;
        }
        $rak = (int) $b['id_rak'];
        // posisi di rak lain (barang dipindah) dibebaskan
        Database::run('UPDATE rak_slot SET id_barang = NULL WHERE id_barang = :b AND id_rak <> :r', ['b' => $barangId, 'r' => $rak]);
        self::build($rak);

        $cap = (int) Database::value('SELECT COUNT(*) FROM rak_slot WHERE id_rak = :r', ['r' => $rak], 0);
        $target = min(max(0, (int) $b['stok']), $cap);
        $occ = (int) Database::value('SELECT COUNT(*) FROM rak_slot WHERE id_barang = :b', ['b' => $barangId], 0);

        if ($occ < $target) {
            $need = $target - $occ;
            $ids = array_column(Database::all(
                'SELECT s.id_slot FROM rak_slot s JOIN tingkat_rak t ON t.id_tingkat = s.id_tingkat
                  WHERE s.id_rak = :r AND s.id_barang IS NULL ORDER BY ' . self::ORDER . ' LIMIT ' . $need,
                ['r' => $rak]
            ), 'id_slot');
            foreach ($ids as $sid) {
                Database::run('UPDATE rak_slot SET id_barang = :b WHERE id_slot = :s', ['b' => $barangId, 's' => $sid]);
            }
        } elseif ($occ > $target) {
            $free = $occ - $target;
            $ids = array_column(Database::all(
                'SELECT s.id_slot FROM rak_slot s JOIN tingkat_rak t ON t.id_tingkat = s.id_tingkat
                  WHERE s.id_barang = :b ORDER BY ' . self::ORDER . ' LIMIT ' . $free,
                ['b' => $barangId]
            ), 'id_slot');
            foreach ($ids as $sid) {
                Database::run('UPDATE rak_slot SET id_barang = NULL WHERE id_slot = :s', ['s' => $sid]);
            }
        }
    }

    /** Bebaskan semua posisi sebuah barang. */
    public static function release(int $barangId): void
    {
        if (self::ready()) {
            Database::run('UPDATE rak_slot SET id_barang = NULL WHERE id_barang = :b', ['b' => $barangId]);
        }
    }

    /** Bangun posisi semua rak dan selaraskan semua barang (menyembuhkan data lama / hasil impor). */
    public static function reconcileAll(): void
    {
        if (!self::ready()) {
            return;
        }
        foreach (Database::all('SELECT id_rak FROM rak') as $r) {
            self::build((int) $r['id_rak']);
        }
        foreach (Database::all('SELECT id_barang FROM barang WHERE id_rak IS NOT NULL') as $b) {
            self::resync((int) $b['id_barang']);
        }
    }

    /** Rak yang belum dipakai barang mana pun. */
    public static function emptyRaks(): array
    {
        return Database::all('SELECT r.id_rak, r.nama_rak, r.klasifikasi FROM rak r WHERE NOT EXISTS (SELECT 1 FROM barang b WHERE b.id_rak = r.id_rak) ORDER BY r.nama_rak');
    }

    /**
     * Data peta: tiap rak dengan barangnya dan sekat -> posisi.
     * @return array<int, array{rak: array, barang: ?string, sekat: array, total: int, terisi: int, kosong: string[]}>
     */
    public static function map(): array
    {
        $out = [];
        foreach (Database::all('SELECT r.id_rak, r.nama_rak, r.klasifikasi,
                    (SELECT b.nama_box FROM barang b WHERE b.id_rak = r.id_rak ORDER BY b.id_barang LIMIT 1) AS barang,
                    (SELECT b.id_barang FROM barang b WHERE b.id_rak = r.id_rak ORDER BY b.id_barang LIMIT 1) AS id_barang
               FROM rak r ORDER BY r.nama_rak') as $r) {
            $out[(int) $r['id_rak']] = ['rak' => $r, 'barang' => $r['barang'], 'sekat' => [], 'total' => 0, 'terisi' => 0, 'kosong' => []];
        }
        $rows = Database::all(
            'SELECT s.id_rak, s.id_tingkat, s.kode, s.nomor, s.id_barang, b.nama_box
               FROM rak_slot s JOIN tingkat_rak t ON t.id_tingkat = s.id_tingkat LEFT JOIN barang b ON b.id_barang = s.id_barang
              ORDER BY s.id_rak, ' . self::ORDER
        );
        $letters = [];
        foreach ($rows as $s) {
            $rid = (int) $s['id_rak'];
            if (!isset($out[$rid])) {
                continue;
            }
            $tid = (int) $s['id_tingkat'];
            if (!isset($letters[$rid][$tid])) {
                $letters[$rid][$tid] = self::letter(count($letters[$rid] ?? []));
            }
            $L = $letters[$rid][$tid];
            $filled = $s['id_barang'] !== null;
            $out[$rid]['sekat'][$L][] = ['kode' => $s['kode'], 'terisi' => $filled, 'barang' => $s['nama_box']];
            $out[$rid]['total']++;
            if ($filled) {
                $out[$rid]['terisi']++;
            } else {
                $out[$rid]['kosong'][] = $s['kode'];
            }
        }
        return $out;
    }

    /** Ringkas daftar kode: ['1A','2A','3A','5A','1B'] -> "1A–3A, 5A, 1B". */
    public static function compact(array $codes): string
    {
        $by = [];
        foreach ($codes as $c) {
            if (preg_match('/^(\d+)([A-Za-z]+)$/', (string) $c, $m)) {
                $by[$m[2]][] = (int) $m[1];
            }
        }
        ksort($by);
        $parts = [];
        foreach ($by as $letter => $nums) {
            sort($nums);
            $start = $prev = null;
            foreach (array_merge($nums, [null]) as $n) {
                if ($start === null) {
                    $start = $prev = $n;
                    continue;
                }
                if ($n !== null && $n === $prev + 1) {
                    $prev = $n;
                    continue;
                }
                $parts[] = $start === $prev ? $start . $letter : $start . $letter . '–' . $prev . $letter;
                $start = $prev = $n;
            }
        }
        return implode(', ', $parts);
    }
}
