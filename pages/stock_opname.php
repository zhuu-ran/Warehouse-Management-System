<?php
require __DIR__ . '/../core/bootstrap.php';

Crud::run([
    'title' => 'Stock opname', 'noun' => 'Opname', 'subtitle' => 'Cocokkan jumlah fisik dengan stok sistem',
    'table' => 'stock_opname', 'pk' => 'id_opname',
    'from' => 'stock_opname o',
    'columns' => 'o.*, (SELECT COUNT(*) FROM detail_opname d WHERE d.id_opname = o.id_opname) AS item',
    'order' => 'o.id_opname DESC',
    'search' => ['o.catatan', 'o.status'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'list' => [
        ['key' => 'id_opname', 'label' => 'ID', 'width' => '8%', 'html' => fn($r) => '#' . (int) $r['id_opname']],
        ['key' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date'],
        ['key' => 'catatan', 'label' => 'Catatan'],
        ['key' => 'item', 'label' => 'Barang dihitung', 'type' => 'number', 'align' => 'right'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'chip'],
    ],
    'fields' => [
        ['name' => 'tanggal', 'label' => 'Tanggal', 'type' => 'date', 'required' => true, 'default' => date('Y-m-d')],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'no_blank' => true, 'default' => 'draft', 'required' => true,
         'options' => ['draft' => 'Draft', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai']],
        ['name' => 'catatan', 'label' => 'Catatan', 'type' => 'textarea', 'span' => 2],
    ],
    'hooks' => [
        'can_delete' => fn(array $row) => $row['status'] === 'selesai' ? 'Opname yang sudah selesai tidak bisa dihapus.' : null,
        'before_delete' => fn(array $row) => Database::run('DELETE FROM detail_opname WHERE id_opname = :o', ['o' => $row['id_opname']]),
    ],
    'row_actions' => fn($r) => '<a class="btn btn-sm btn-soft" href="' . e(url('pages/opname_detail.php?id=' . (int) $r['id_opname'])) . '">'
        . ($r['status'] === 'selesai' ? 'Lihat hasil' : 'Hitung') . '</a>',
]);
