<?php
require __DIR__ . '/../core/bootstrap.php';

Crud::run([
    'title' => 'Stock (transaksi)', 'noun' => 'Transaksi', 'subtitle' => 'Barang keluar tercatat otomatis dari picking. Retur (barang masuk kembali) dicatat manual',
    'table' => 'stock', 'pk' => 'id_transaksi',
    'from' => 'stock s LEFT JOIN users u ON u.id_user = s.id_user LEFT JOIN orders o ON o.id_order = s.id_order',
    // nomor_order = nomor yang sama dengan halaman Orders. ID asli di database tidak diubah.
    'columns' => 's.*, u.nama AS nama_pencatat, o.nama_order,
                  (SELECT COUNT(*) FROM orders x WHERE x.id_order <= o.id_order) AS nomor_order',
    'order' => 's.id_transaksi DESC',
    'search' => ['o.nama_order', 'u.nama', 's.jenis'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'allow' => ['edit' => false, 'delete' => false],          // riwayat transaksi tidak boleh diubah
    'create_href' => url('pages/stock_form.php'),
    'list' => [
        ['key' => 'id_transaksi', 'label' => 'ID', 'width' => '8%', 'html' => fn($r) => '#' . (int) $r['id_transaksi']],
        ['key' => 'waktu', 'label' => 'Waktu', 'type' => 'datetime'],
        ['key' => 'jenis', 'label' => 'Jenis', 'type' => 'chip'],
        ['key' => 'nama_order', 'label' => 'Order', 'html' => fn($r) => $r['nama_order'] !== null
            ? '<a href="' . e(url('pages/order_detail.php?id=' . (int) $r['id_order'])) . '">#' . (int) $r['nomor_order'] . ' ' . e($r['nama_order']) . '</a>'
            : '<span class="muted">-</span>'],
        ['key' => 'jumlah', 'label' => 'Jumlah', 'type' => 'number', 'align' => 'right'],
        ['key' => 'nama_pencatat', 'label' => 'Dicatat oleh'],
    ],
]);