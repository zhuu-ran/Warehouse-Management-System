<?php
require __DIR__ . '/../core/bootstrap.php';
Auth::requireRole(['admin']);
Slots::reconcileAll();

$hasSlots = Slots::ready();

Crud::run([
    'title' => 'Rak', 'noun' => 'Rak', 'subtitle' => 'Daftar rak penyimpanan. Tiap rak otomatis punya 4 sekat dan 20 posisi box',
    'table' => 'rak', 'pk' => 'id_rak',
    'from' => 'rak r',
    'columns' => 'r.*,
        (SELECT COUNT(*) FROM tingkat_rak t WHERE t.id_rak = r.id_rak) AS tingkatan,
        (SELECT b.nama_box FROM barang b WHERE b.id_rak = r.id_rak ORDER BY b.id_barang LIMIT 1) AS isi_rak,'
        . ($hasSlots
            ? '(SELECT COUNT(*) FROM rak_slot s WHERE s.id_rak = r.id_rak AND s.id_barang IS NOT NULL) AS terisi,
               (SELECT COUNT(*) FROM rak_slot s WHERE s.id_rak = r.id_rak) AS total_slot'
            : '0 AS terisi, 0 AS total_slot'),
    'order' => 'r.nama_rak ASC',
    'search' => ['r.nama_rak', 'r.klasifikasi'],
    'perm' => ['read' => ['admin'], 'write' => ['admin']],
    'list' => [
        ['key' => 'id_rak', 'label' => 'ID', 'width' => '7%', 'html' => fn($r) => '#' . (int) $r['id_rak']],
        ['key' => 'nama_rak', 'label' => 'Nama rak'],
        ['key' => 'klasifikasi', 'label' => 'Klasifikasi'],
        ['key' => 'tingkatan', 'label' => 'Tingkatan rak', 'type' => 'number', 'align' => 'right'],
        ['key' => 'isi_rak', 'label' => 'Isi rak', 'html' => fn($r) => $r['isi_rak'] ? e($r['isi_rak']) : '<span class="chip chip-wait">Kosong</span>'],
        ['key' => 'terisi', 'label' => 'Terisi', 'align' => 'right', 'html' => fn($r) => (int) $r['total_slot'] > 0 ? (int) $r['terisi'] . ' / ' . (int) $r['total_slot'] . ' box' : '<span class="muted">-</span>'],
    ],
    'fields' => [
        ['name' => 'nama_rak', 'label' => 'Nama rak', 'required' => true, 'max' => 50],
        ['name' => 'klasifikasi', 'label' => 'Klasifikasi', 'max' => 100, 'help' => 'Contoh: mudah pecah, elektronik, bahan kimia. Sekat dan posisi dibuat otomatis.'],
    ],
    'hooks' => [
        'after_save' => function (string $id, array $data, string $mode): void {
            if ($mode === 'create') {
                Slots::build((int) $id);
            }
        },
        'can_delete' => function (array $row): ?string {
            return Database::value('SELECT 1 FROM barang WHERE id_rak = :r LIMIT 1', ['r' => $row['id_rak']])
                ? 'Rak masih dipakai barang. Pindahkan barangnya dulu.' : null;
        },
        'before_delete' => function (array $row): void {
            if (Slots::ready()) {
                Database::run('DELETE FROM rak_slot WHERE id_rak = :r', ['r' => $row['id_rak']]);
            }
            Database::run('DELETE FROM rak_cctv WHERE id_rak = :r', ['r' => $row['id_rak']]);
            Database::run('DELETE FROM tingkat_rak WHERE id_rak = :r', ['r' => $row['id_rak']]);
        },
    ],
]);
