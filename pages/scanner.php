<?php
require __DIR__ . '/../core/bootstrap.php';

Crud::run([
    'title' => 'Scanner', 'noun' => 'Scanner', 'subtitle' => 'Perangkat pembaca RFID',
    'table' => 'scanner', 'pk' => 'id_scanner',
    'from' => 'scanner s',
    'columns' => 's.*, (SELECT MAX(l.waktu) FROM log_scan l WHERE l.id_scanner = s.id_scanner) AS terakhir',
    'order' => 's.id_scanner DESC',
    'search' => ['s.nama_scanner', 's.lokasi'],
    'perm' => ['read' => ['admin', 'developer'], 'write' => ['developer']],
    'list' => [
        ['key' => 'id_scanner', 'label' => 'ID', 'width' => '8%', 'html' => fn($r) => '#' . (int) $r['id_scanner']],
        ['key' => 'nama_scanner', 'label' => 'Nama scanner'],
        ['key' => 'lokasi', 'label' => 'Lokasi'],
        ['key' => 'terakhir', 'label' => 'Scan terakhir', 'html' => fn($r) => e(time_ago($r['terakhir']))],
    ],
    'fields' => [
        ['name' => 'nama_scanner', 'label' => 'Nama scanner', 'required' => true, 'max' => 100],
        ['name' => 'lokasi', 'label' => 'Lokasi', 'max' => 150],
    ],
    'hooks' => [
        'can_delete' => function (array $row): ?string {
            return Database::value('SELECT 1 FROM log_scan WHERE id_scanner = :s LIMIT 1', ['s' => $row['id_scanner']])
                ? 'Scanner sudah punya riwayat scan sehingga tidak bisa dihapus.' : null;
        },
    ],
]);
