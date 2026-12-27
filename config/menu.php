<?php
/**
 * Susunan menu sidebar.
 * - roles : role yang boleh melihat menu / grup
 * - match : daftar file halaman yang menandai menu ini aktif
 * - icon  : nama ikon di includes/icons.php
 */
$both = ['admin', 'developer'];

return [
    [
        'key' => 'utama', 'title' => 'Utama', 'roles' => $both,
        'items' => [
            ['label' => 'Dashboard', 'href' => 'pages/dashboard.php', 'icon' => 'grid',  'roles' => $both,
             'match' => ['dashboard.php']],
            ['label' => 'Gudang 3D', 'href' => 'pages/gudang3d.php',  'icon' => 'cube',  'roles' => ['admin'],
             'match' => ['gudang3d.php']],
                         ['label' => 'Layout Gudang3D', 'href' => 'pages/layout_gudang.php',  'icon' => 'cube',  'roles' => ['admin'],
             'match' => ['layout_gudang.php']],
        ],
    ],
    [
        'key' => 'pesanan', 'title' => 'Alur pesanan', 'roles' => ['admin'],
        'items' => [
            ['label' => 'Orders',  'href' => 'pages/orders.php',  'icon' => 'clipboard', 'roles' => ['admin'],
             'match' => ['orders.php', 'order_detail.php']],
            ['label' => 'Picking', 'href' => 'pages/picking.php', 'icon' => 'check',     'roles' => ['admin'],
             'match' => ['picking.php', 'picking_detail.php']],
            ['label' => 'Packing', 'href' => 'pages/packing.php', 'icon' => 'package',   'roles' => ['admin'],
             'match' => ['packing.php', 'packing_detail.php']],
        ],
    ],
    [
        'key' => 'inventori', 'title' => 'Inventori', 'roles' => ['admin'],
        'items' => [
            ['label' => 'Barang',             'href' => 'pages/barang.php',        'icon' => 'archive', 'roles' => ['admin'],
             'match' => ['barang.php']],
            ['label' => 'Rak',                'href' => 'pages/rak.php',           'icon' => 'server',  'roles' => ['admin'],
             'match' => ['rak.php']],
            ['label' => 'Peta rak',           'href' => 'pages/peta_rak.php',      'icon' => 'layers',  'roles' => ['admin'],
             'match' => ['peta_rak.php', 'tingkat_rak.php']],
            ['label' => 'Stock (transaksi)',  'href' => 'pages/stock.php',         'icon' => 'repeat',  'roles' => ['admin'],
             'match' => ['stock.php', 'stock_form.php']],
            ['label' => 'Stock opname',       'href' => 'pages/stock_opname.php',  'icon' => 'checkcircle', 'roles' => ['admin'],
             'match' => ['stock_opname.php', 'opname_detail.php']],
        ],
    ],
    [
        'key' => 'pemeriksaan', 'title' => 'Pemeriksaan sistem', 'roles' => ['developer'],
        'items' => [
            ['label' => 'Sistem & database',      'href' => 'pages/system.php',           'icon' => 'database', 'roles' => ['developer'],
             'match' => ['system.php']],
            ['label' => 'Integrasi RFID & scanner','href' => 'pages/integrasi_rfid.php',  'icon' => 'radio',    'roles' => ['developer'],
             'match' => ['integrasi_rfid.php']],
            ['label' => 'Integrasi CCTV',         'href' => 'pages/integrasi_cctv.php',   'icon' => 'cpu',      'roles' => ['developer'],
             'match' => ['integrasi_cctv.php']],
        ],
    ],
    [
        'key' => 'rfid', 'title' => 'RFID & pemantauan', 'roles' => $both,
        'items' => [
            ['label' => 'RFID tag', 'href' => 'pages/rfid_tag.php', 'icon' => 'tag',      'roles' => $both,
             'match' => ['rfid_tag.php']],
            ['label' => 'Log scan', 'href' => 'pages/log_scan.php', 'icon' => 'activity', 'roles' => $both,
             'match' => ['log_scan.php']],
            ['label' => 'Scanner',  'href' => 'pages/scanner.php',  'icon' => 'radio',    'roles' => $both,
             'match' => ['scanner.php']],
            ['label' => 'CCTV',     'href' => 'pages/cctv.php',     'icon' => 'video',    'roles' => $both,
             'match' => ['cctv.php']],
        ],
    ],
    [
        'key' => 'pengaturan', 'title' => 'Pengaturan', 'roles' => ['developer'],
        'items' => [
            ['label' => 'Users', 'href' => 'pages/users.php', 'icon' => 'users', 'roles' => ['developer'],
             'match' => ['users.php']],
        ],
    ],
];
