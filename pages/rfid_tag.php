<?php
require __DIR__ . '/../core/bootstrap.php';

Crud::run([
    'title' => 'RFID tag', 'noun' => 'Tag', 'subtitle' => 'Daftar tag RFID dan posisinya di rak',
    'table' => 'rfid_tag', 'pk' => 'kode_tag', 'pk_input' => true,
    'from' => 'rfid_tag t LEFT JOIN tingkat_rak tr ON tr.id_tingkat = t.id_tingkat LEFT JOIN rak r ON r.id_rak = tr.id_rak',
    'columns' => 't.*, r.nama_rak, tr.nomor_tingkat',
    'order' => 't.kode_tag ASC',
    'search' => ['t.kode_tag', 'r.nama_rak'],
    'perm' => ['read' => ['admin', 'developer'], 'write' => ['admin', 'developer']],
    'list' => [
        ['key' => 'kode_tag', 'label' => 'Kode tag', 'html' => fn($r) => '<code>' . e($r['kode_tag']) . '</code>'],
        ['key' => 'nama_rak', 'label' => 'Rak'],
        ['key' => 'nomor_tingkat', 'label' => 'Tingkat'],
        ['key' => 'id_transaksi', 'label' => 'Transaksi stok', 'html' => fn($r) => $r['id_transaksi'] ? '#' . (int) $r['id_transaksi'] : '<span class="muted">-</span>'],
    ],
    'fields' => [
        ['name' => 'kode_tag', 'label' => 'Kode tag', 'required' => true, 'max' => 50, 'pk' => true, 'help' => 'Sama persis dengan yang dibaca scanner. Tidak bisa diubah setelah dibuat.'],
        ['name' => 'id_tingkat', 'label' => 'Dipasang di tingkat rak', 'type' => 'select', 'blank' => '— Belum dipasang —',
         'options' => "SELECT t.id_tingkat v, CONCAT(r.nama_rak, ' · tingkat ', t.nomor_tingkat) l FROM tingkat_rak t JOIN rak r ON r.id_rak = t.id_rak ORDER BY r.nama_rak, t.nomor_tingkat"],
        ['name' => 'id_transaksi', 'label' => 'Transaksi stok', 'type' => 'select', 'blank' => '— Tidak dihubungkan —',
         'options' => "SELECT s.id_transaksi v, CONCAT('#', s.id_transaksi, ' · ', COALESCE(s.jenis, '-'), ' · order #', s.id_order) l FROM stock s ORDER BY s.id_transaksi DESC",
         'help' => 'Satu transaksi hanya bisa dihubungkan ke satu tag.'],
    ],
    'hooks' => [
        'can_delete' => function (array $row): ?string {
            return Database::value('SELECT 1 FROM log_scan WHERE kode_tag = :k LIMIT 1', ['k' => $row['kode_tag']])
                ? 'Tag sudah punya riwayat scan sehingga tidak bisa dihapus.' : null;
        },
    ],
]);
