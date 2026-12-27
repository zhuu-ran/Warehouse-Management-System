<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Flow::requireReady();

// Picking dibuat otomatis saat order dibuat, jadi halaman ini berupa daftar kerja (tanpa input manual).
Crud::run([
    'title' => 'Picking', 'noun' => 'Picking', 'subtitle' => 'Dibuat otomatis dari order. Saat selesai, stok berkurang dan packing otomatis dibuat',
    'table' => 'picking', 'pk' => 'id_picking',
    'from' => 'picking p',
    // nomor_urut = nomor picking di tabel; nomor di orders_list sama dengan nomor di halaman Orders. ID asli tidak diubah.
    'columns' => "p.*, (SELECT COUNT(*) FROM picking y WHERE y.id_picking <= p.id_picking) AS nomor_urut,
                  (SELECT GROUP_CONCAT(CONCAT('#', (SELECT COUNT(*) FROM orders x WHERE x.id_order <= o.id_order), ' ', o.nama_order) ORDER BY o.id_order SEPARATOR ', ')
                     FROM orders o WHERE o.id_picking = p.id_picking) AS orders_list,
                  (SELECT COALESCE(SUM(d.jumlah), 0) FROM detail_pesanan d JOIN orders o ON o.id_order = d.id_order WHERE o.id_picking = p.id_picking) AS total_item",
    'order' => "FIELD(p.status, 'proses', 'menunggu', 'selesai'), p.id_picking DESC",
    'search' => ['p.status'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'allow' => ['create' => false, 'edit' => false, 'delete' => false],
    'list' => [
        ['key' => 'id_picking', 'label' => 'No', 'width' => '7%', 'html' => fn($r) => '#' . (int) $r['nomor_urut']],
        ['key' => 'orders_list', 'label' => 'Order', 'html' => fn($r) => $r['orders_list'] ? e($r['orders_list']) : '<span class="muted">Tanpa order (data lama)</span>'],
        ['key' => 'total_item', 'label' => 'Total item', 'type' => 'number', 'align' => 'right'],
        ['key' => 'waktu_mulai', 'label' => 'Mulai', 'type' => 'datetime'],
        ['key' => 'waktu_selesai', 'label' => 'Selesai', 'type' => 'datetime'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'chip'],
    ],
    'row_actions' => function (array $r): string {
        $h = '<a class="btn btn-sm btn-soft" href="' . e(url('pages/picking_detail.php?id=' . (int) $r['id_picking'])) . '">Daftar ambil</a>';
        if ($r['status'] === 'menunggu') {
            $h .= Crud::postButton('mulai', $r['id_picking'], 'Mulai', 'btn-sm btn-primary');
        } elseif ($r['status'] === 'proses') {
            $h .= Crud::postButton('selesai', $r['id_picking'], 'Selesai', 'btn-sm btn-primary');
        }
        return $h;
    },
    'post_handlers' => [
        'mulai'   => fn(array $c) => Flow::run(fn() => Flow::startPicking((int) ($_POST['id'] ?? 0)), 'Picking dimulai.'),
        'selesai' => fn(array $c) => Flow::run(fn() => Flow::finishPicking((int) ($_POST['id'] ?? 0), Auth::id()), 'Picking selesai. Stok berkurang dan packing dibuat otomatis untuk tiap order.'),
    ],
]);