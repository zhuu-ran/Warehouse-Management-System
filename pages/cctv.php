<?php
require __DIR__ . '/../core/bootstrap.php';

/** Simpan rak yang dipantau kamera ini. */
function cctv_sync_rak(string $id, array $data, string $mode): void
{
    Database::run('DELETE FROM rak_cctv WHERE id_cctv = :c', ['c' => $id]);
    foreach (array_unique((array) ($_POST['rak'] ?? [])) as $rid) {
        Database::run('INSERT INTO rak_cctv (id_rak, id_cctv) VALUES (:r, :c)', ['r' => (int) $rid, 'c' => $id]);
    }
}

Crud::run([
    'title' => 'CCTV', 'noun' => 'Kamera', 'subtitle' => 'Kamera pemantau area gudang dan rak yang dipantau',
    'table' => 'cctv', 'pk' => 'id_cctv',
    'from' => 'cctv c',
    'columns' => "c.*, (SELECT GROUP_CONCAT(r.nama_rak ORDER BY r.nama_rak SEPARATOR ', ') FROM rak_cctv x JOIN rak r ON r.id_rak = x.id_rak WHERE x.id_cctv = c.id_cctv) AS rak_list",
    'order' => 'c.id_cctv DESC',
    'search' => ['c.nama_kamera', 'c.lokasi'],
    'perm' => ['read' => ['admin', 'developer'], 'write' => ['developer']],
    'list' => [
        ['key' => 'id_cctv', 'label' => 'ID', 'width' => '8%', 'html' => fn($r) => '#' . (int) $r['id_cctv']],
        ['key' => 'nama_kamera', 'label' => 'Kamera'],
        ['key' => 'lokasi', 'label' => 'Lokasi'],
        ['key' => 'rak_list', 'label' => 'Rak dipantau'],
        ['key' => 'status', 'label' => 'Status', 'type' => 'chip'],
    ],
    'fields' => [
        ['name' => 'nama_kamera', 'label' => 'Nama kamera', 'required' => true, 'max' => 100],
        ['name' => 'lokasi', 'label' => 'Lokasi', 'max' => 150],
        ['name' => 'status', 'label' => 'Status', 'type' => 'select', 'no_blank' => true, 'required' => true, 'default' => 'ON', 'options' => ['ON' => 'ON', 'OFF' => 'OFF']],
    ],
    'hooks' => [
        'after_save' => 'cctv_sync_rak',
        'before_delete' => fn(array $row) => Database::run('DELETE FROM rak_cctv WHERE id_cctv = :c', ['c' => $row['id_cctv']]),
    ],
    'form_extra' => function (?array $row, array $old): string {
        $id = $row ? (int) $row['id_cctv'] : 0;
        $raks = Database::all('SELECT id_rak, nama_rak FROM rak ORDER BY nama_rak');
        $selected = isset($_POST['rak']) ? array_map('intval', (array) $_POST['rak'])
            : array_map('intval', array_column(Database::all('SELECT id_rak FROM rak_cctv WHERE id_cctv = :c', ['c' => $id]), 'id_rak'));
        $h = '<fieldset class="check-grid"><legend>Rak yang dipantau</legend>';
        if (!$raks) {
            $h .= '<p class="muted">Belum ada rak.</p>';
        }
        foreach ($raks as $r) {
            $h .= '<label class="check-box"><input type="checkbox" name="rak[]" value="' . (int) $r['id_rak'] . '"'
                . (in_array((int) $r['id_rak'], $selected, true) ? ' checked' : '') . '><span>' . e($r['nama_rak']) . '</span></label>';
        }
        return $h . '</fieldset>';
    },
]);
