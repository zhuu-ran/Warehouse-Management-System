<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Flow::requireReady();

// Packing dibuat otomatis saat picking selesai, jadi halaman ini berupa daftar kerja (tanpa input manual).
Crud::run([
    'title' => 'Packing', 'noun' => 'Packing', 'subtitle' => 'Dibuat otomatis saat picking selesai. Tinggal mulai dan selesaikan',
    'table' => 'packing', 'pk' => 'id_packing',
    'from' => 'packing k',
    'columns' => "k.*, (SELECT GROUP_CONCAT(CONCAT('#', o.id_order, ' ', o.nama_order) SEPARATOR ', ') FROM orders o WHERE o.id_packing = k.id_packing) AS orders_list,
                  (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_pesanan d JOIN orders o ON o.id_order = d.id_order WHERE o.id_packing = k.id_packing) AS total_item",
    'order' => "FIELD(k.status, 'proses', 'menunggu', 'selesai'), k.id_packing DESC",
    'search' => ['k.status'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'allow' => ['create' => false, 'edit' => false, 'delete' => false],
    'list' => [
        ['key' => 'id_packing', 'label' => 'ID', 'width' => '7%', 'html' => fn($r) => '#' . (int) $r['id_packing']],
        ['key' => 'orders_list', 'label' => 'Order', 'html' => fn($r) => $r['orders_list'] ? e($r['orders_list']) : '<span class="muted">Tanpa order (data lama)</span>'],
        ['key' => 'total_item', 'label' => 'Total item', 'type' => 'number', 'align' => 'right'],
        ['key' => 'waktu_mulai', 'label' => 'Mulai', 'type' => 'datetime'],
        ['key' => 'waktu_selesai', 'label' => 'Selesai', 'type' => 'datetime'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'chip'],
    ],
    'row_actions' => function (array $r): string {
        $h = '<a class="btn btn-sm btn-soft" href="' . e(url('pages/packing_detail.php?id=' . (int) $r['id_packing'])) . '">Isi paket</a>';
        if ($r['status'] === 'menunggu') {
            $h .= Crud::postButton('mulai', $r['id_packing'], 'Mulai', 'btn-sm btn-primary');
        } elseif ($r['status'] === 'proses') {
            $h .= Crud::postButton('selesai', $r['id_packing'], 'Selesai', 'btn-sm btn-primary');
        }
        return $h;
    },
    'post_handlers' => [
        'mulai'   => fn(array $c) => Flow::run(fn() => Flow::startPacking((int) ($_POST['id'] ?? 0)), 'Packing dimulai.'),
        'selesai' => fn(array $c) => Flow::run(fn() => Flow::finishPacking((int) ($_POST['id'] ?? 0)), 'Packing selesai.'),
    ],
]);
