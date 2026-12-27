<?php
declare(strict_types=1);

/** Kesalahan yang aman ditampilkan ke pengguna (stok kurang, aturan alur, dsb). */
class UserError extends RuntimeException
{
}

/**
 * Alur pesanan yang tersambung:  Barang -> Order -> Picking -> Packing
 *
 *  - Order mengambil item dari Barang (dicek terhadap stok).
 *  - Saat Picking selesai: stok barang berkurang otomatis (transaksi "keluar" tercatat di Stock)
 *    dan Packing untuk tiap order terbentuk otomatis.
 *  - Packing mengikuti order (kolom orders.id_packing), barangnya diambil dari item order.
 *
 * Semua metode yang mengubah data harus dipanggil di dalam transaksi database oleh pemanggil.
 */
final class Flow
{
    /** Apakah kolom orders.id_packing sudah ada (migrasi sudah dijalankan)? */
    public static function ready(): bool
    {
        static $ok = null;
        return $ok ??= (bool) Database::value(
            "SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'orders' AND COLUMN_NAME = 'id_packing'"
        );
    }

    /** Tampilkan petunjuk migrasi jika kolom belum ada, lalu hentikan halaman. */
    public static function requireReady(): void
    {
        if (self::ready()) {
            return;
        }
        render_header('Perlu pembaruan database', ['subtitle' => 'Jalankan satu kali perintah SQL di bawah']);
        echo '<div class="card pad"><p>Alur Orders → Picking → Packing membutuhkan satu kolom baru. '
           . 'Buka phpMyAdmin, pilih database, tab <strong>SQL</strong>, tempel perintah berikut, lalu klik Go. '
           . 'Setelah itu muat ulang halaman ini.</p>'
           . '<pre class="code">ALTER TABLE `orders`
  ADD COLUMN `id_packing` int(11) DEFAULT NULL AFTER `id_picking`,
  ADD KEY `id_packing` (`id_packing`),
  ADD CONSTRAINT `orders_ibfk_3` FOREIGN KEY (`id_packing`) REFERENCES `packing` (`id_packing`);</pre>'
           . '<p class="note">Perintah yang sama ada di berkas <code>database/migrasi_01_alur_pesanan.sql</code>. Data yang sudah ada tidak berubah.</p></div>';
        render_footer();
        exit;
    }

    /** Order terkunci jika picking-nya selesai atau stok keluar sudah tercatat. */
    public static function orderLocked(int $orderId): bool
    {
        return (bool) Database::value(
            "SELECT 1 FROM orders o LEFT JOIN picking p ON p.id_picking = o.id_picking
              WHERE o.id_order = :o AND (p.status = 'selesai'
                    OR EXISTS (SELECT 1 FROM stock s WHERE s.id_order = o.id_order AND s.jenis = 'keluar'))",
            ['o' => $orderId]
        );
    }

    public static function hasMovement(int $orderId, string $jenis): bool
    {
        return (bool) Database::value('SELECT 1 FROM stock WHERE id_order = :o AND jenis = :j', ['o' => $orderId, 'j' => $jenis]);
    }

    /**
     * Catat transaksi stok untuk satu order dan ubah stok barang.
     * @throws UserError jika order kosong, transaksi sudah ada, atau stok tidak cukup.
     */
    public static function moveStock(int $orderId, string $jenis, int $userId): void
    {
        $items = Database::all(
            'SELECT d.id_barang, d.jumlah, b.nama_box, b.stok, b.id_rak
               FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
              WHERE d.id_order = :o FOR UPDATE',
            ['o' => $orderId]
        );
        if (!$items) {
            throw new UserError('Order ini belum punya item.');
        }
        if (self::hasMovement($orderId, $jenis)) {
            throw new UserError('Transaksi ' . $jenis . ' untuk order ini sudah pernah dicatat.');
        }
        if ($jenis === 'masuk' && !self::hasMovement($orderId, 'keluar')) {
            throw new UserError('Barang masuk (retur) hanya bisa dicatat untuk order yang barangnya sudah keluar.');
        }

        $total = 0;
        $short = [];
        foreach ($items as $i) {
            $total += (int) $i['jumlah'];
            if ($jenis === 'keluar' && (int) $i['stok'] < (int) $i['jumlah']) {
                $short[] = $i['nama_box'] . ' (stok ' . (int) $i['stok'] . ', dibutuhkan ' . (int) $i['jumlah'] . ')';
            }
        }
        if ($short) {
            throw new UserError('Stok tidak cukup: ' . implode('; ', $short) . '.');
        }
        if ($jenis === 'masuk') {
            $full = [];
            foreach ($items as $i) {
                if ($i['id_rak'] && (int) $i['stok'] + (int) $i['jumlah'] > Slots::capacity((int) $i['id_rak'])) {
                    $full[] = $i['nama_box'] . ' (kapasitas rak ' . Slots::capacity((int) $i['id_rak']) . ' box, stok ' . (int) $i['stok'] . ', retur ' . (int) $i['jumlah'] . ')';
                }
            }
            if ($full) {
                throw new UserError('Rak penuh: ' . implode('; ', $full) . '.');
            }
        }

        foreach ($items as $i) {
            $delta = $jenis === 'masuk' ? (int) $i['jumlah'] : -(int) $i['jumlah'];
            Database::run('UPDATE barang SET stok = stok + :d WHERE id_barang = :b', ['d' => $delta, 'b' => $i['id_barang']]);
            Slots::resync((int) $i['id_barang']);
        }
        Database::run(
            'INSERT INTO stock (id_user, id_order, waktu, jenis, jumlah) VALUES (:u, :o, NOW(), :j, :n)',
            ['u' => $userId, 'o' => $orderId, 'j' => $jenis, 'n' => $total]
        );
    }

    /** Buat packing untuk order bila belum ada. Mengembalikan id packing. */
    public static function ensurePacking(int $orderId): int
    {
        $existing = Database::value('SELECT id_packing FROM orders WHERE id_order = :o', ['o' => $orderId]);
        if ($existing) {
            return (int) $existing;
        }
        Database::run("INSERT INTO packing (status) VALUES ('menunggu')");
        $pid = (int) Database::lastId();
        Database::run('UPDATE orders SET id_packing = :p WHERE id_order = :o', ['p' => $pid, 'o' => $orderId]);
        return $pid;
    }

    /**
     * Selesaikan picking: kurangi stok tiap order (sekali saja) dan buat packing-nya.
     * Aman dipanggil berulang. @throws UserError
     */
    public static function completePicking(int $pickingId, int $userId): void
    {
        $orders = Database::all('SELECT id_order, nama_order FROM orders WHERE id_picking = :p FOR UPDATE', ['p' => $pickingId]);
        if (!$orders) {
            throw new UserError('Picking belum berisi order. Hubungkan minimal satu order dulu.');
        }
        foreach ($orders as $o) {
            $oid = (int) $o['id_order'];
            if (!self::hasMovement($oid, 'keluar')) {
                try {
                    self::moveStock($oid, 'keluar', $userId);
                } catch (UserError $e) {
                    throw new UserError('Order #' . $oid . ' (' . $o['nama_order'] . '): ' . $e->getMessage());
                }
            }
            self::ensurePacking($oid);
        }
    }

    /* ------------------------------------------------------------------
     * Alur otomatis per order
     * ------------------------------------------------------------------ */

    /** Buat picking untuk order bila belum ada (dipanggil saat order dibuat). */
    public static function ensurePicking(int $orderId): int
    {
        $existing = Database::value('SELECT id_picking FROM orders WHERE id_order = :o', ['o' => $orderId]);
        if ($existing) {
            return (int) $existing;
        }
        Database::run("INSERT INTO picking (status) VALUES ('menunggu')");
        $pid = (int) Database::lastId();
        Database::run('UPDATE orders SET id_picking = :p WHERE id_order = :o', ['p' => $pid, 'o' => $orderId]);
        return $pid;
    }

    /** Jalankan aksi dalam satu transaksi; pesan sukses/galat langsung dikirim sebagai flash. */
    public static function run(callable $fn, string $success): bool
    {
        $pdo = Database::pdo();
        try {
            $pdo->beginTransaction();
            $fn();
            $pdo->commit();
            flash('success', $success);
            return true;
        } catch (UserError $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            flash('error', $e->getMessage());
            return false;
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            throw $e;
        }
    }

    public static function startPicking(int $pickingId): void
    {
        $row = Database::one('SELECT status FROM picking WHERE id_picking = :p FOR UPDATE', ['p' => $pickingId]);
        if (!$row) {
            throw new UserError('Picking tidak ditemukan.');
        }
        if ($row['status'] !== 'menunggu') {
            throw new UserError('Picking ini sudah dimulai.');
        }
        $orders = Database::all('SELECT id_order FROM orders WHERE id_picking = :p', ['p' => $pickingId]);
        if (!$orders) {
            throw new UserError('Picking belum berisi order.');
        }
        foreach ($orders as $o) {
            if (!Database::value('SELECT 1 FROM detail_pesanan WHERE id_order = :o LIMIT 1', ['o' => $o['id_order']])) {
                throw new UserError('Order #' . (int) $o['id_order'] . ' belum punya barang. Tambahkan item dulu.');
            }
        }
        Database::run("UPDATE picking SET status = 'proses', waktu_mulai = COALESCE(waktu_mulai, NOW()) WHERE id_picking = :p", ['p' => $pickingId]);
    }

    public static function finishPicking(int $pickingId, int $userId): void
    {
        $row = Database::one('SELECT status FROM picking WHERE id_picking = :p FOR UPDATE', ['p' => $pickingId]);
        if (!$row) {
            throw new UserError('Picking tidak ditemukan.');
        }
        if ($row['status'] === 'selesai') {
            throw new UserError('Picking ini sudah selesai.');
        }
        Database::run("UPDATE picking SET status = 'selesai', waktu_mulai = COALESCE(waktu_mulai, NOW()), waktu_selesai = NOW() WHERE id_picking = :p", ['p' => $pickingId]);
        self::completePicking($pickingId, $userId);
    }

    public static function startPacking(int $packingId): void
    {
        $row = Database::one('SELECT status FROM packing WHERE id_packing = :p FOR UPDATE', ['p' => $packingId]);
        if (!$row) {
            throw new UserError('Packing tidak ditemukan.');
        }
        if ($row['status'] !== 'menunggu') {
            throw new UserError('Packing ini sudah dimulai.');
        }
        Database::run("UPDATE packing SET status = 'proses', waktu_mulai = COALESCE(waktu_mulai, NOW()) WHERE id_packing = :p", ['p' => $packingId]);
    }

    public static function finishPacking(int $packingId): void
    {
        $row = Database::one('SELECT status FROM packing WHERE id_packing = :p FOR UPDATE', ['p' => $packingId]);
        if (!$row) {
            throw new UserError('Packing tidak ditemukan.');
        }
        if ($row['status'] === 'selesai') {
            throw new UserError('Packing ini sudah selesai.');
        }
        Database::run("UPDATE packing SET status = 'selesai', waktu_mulai = COALESCE(waktu_mulai, NOW()), waktu_selesai = NOW() WHERE id_packing = :p", ['p' => $packingId]);
    }

    /** Tahap order: [kunci, label, nomor 1-4], dihitung dari status picking dan packing. */
    public static function stage(array $o): array
    {
        $pk = $o['picking_status'] ?? null;
        $kk = $o['packing_status'] ?? null;
        if ($kk === 'selesai') {
            return ['selesai', 'Selesai', 4];
        }
        if ($pk === 'selesai') {
            return ['packing', 'Packing', 3];
        }
        if ($pk === 'proses') {
            return ['picking', 'Picking', 2];
        }
        return ['dipesan', 'Dipesan', 1];
    }

    /** Aksi utama untuk tahap order saat ini: [do, label] atau null bila sudah selesai. */
    public static function nextAction(array $o): ?array
    {
        switch (self::stage($o)[2]) {
            case 1:
                return ['mulai_picking', 'Mulai picking'];
            case 2:
                return ['selesai_picking', 'Selesai picking'];
            case 3:
                if (empty($o['id_packing'])) {
                    return ['buat_packing', 'Buat packing'];
                }
                return ($o['packing_status'] ?? '') === 'proses' ? ['selesai_packing', 'Selesai packing'] : ['mulai_packing', 'Mulai packing'];
        }
        return null;
    }

    /** Garis kemajuan kecil untuk tabel. */
    public static function miniSteps(int $step): string
    {
        $h = '<span class="steps" aria-hidden="true">';
        for ($i = 1; $i <= 4; $i++) {
            $h .= '<i' . ($i <= $step ? ' class="on"' : '') . '></i>';
        }
        return $h . '</span>';
    }

    /** Stepper besar untuk halaman detail order. */
    public static function stepper(int $step): string
    {
        $labels = ['Dipesan', 'Picking', 'Packing', 'Selesai'];
        $h = '<ol class="stepper" aria-label="Tahap order">';
        foreach ($labels as $i => $l) {
            $n = $i + 1;
            $cls = $n < $step ? 'done' : ($n === $step ? 'current' : '');
            $h .= '<li class="' . $cls . '"' . ($n === $step ? ' aria-current="step"' : '') . '>' . $l . '</li>';
        }
        return $h . '</ol>';
    }

    /** Item gabungan per barang untuk sekumpulan order (daftar ambil). */
    public static function itemsForOrders(array $orderIds): array
    {
        $orderIds = array_values(array_filter(array_map('intval', $orderIds)));
        if (!$orderIds) {
            return [];
        }
        $in = implode(',', $orderIds);
        return Database::all(
            "SELECT b.id_barang, b.nama_box, b.stok, r.nama_rak, SUM(d.jumlah) AS jumlah
               FROM detail_pesanan d JOIN barang b ON b.id_barang = d.id_barang
               LEFT JOIN rak r ON r.id_rak = b.id_rak
              WHERE d.id_order IN ($in)
              GROUP BY b.id_barang, b.nama_box, b.stok, r.nama_rak ORDER BY r.nama_rak, b.nama_box"
        );
    }
}
