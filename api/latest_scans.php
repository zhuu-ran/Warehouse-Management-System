<?php
/** Data log scan terbaru (JSON) untuk pembaruan otomatis di dashboard. Butuh login. */
require __DIR__ . '/../core/bootstrap.php';

if (!Auth::check()) {
    json_response(['ok' => false], 401);
}

$rows = Database::all(
    'SELECT l.id_log, l.kode_tag, l.arah, l.waktu, s.nama_scanner
       FROM log_scan l JOIN scanner s ON s.id_scanner = l.id_scanner
      ORDER BY l.waktu DESC, l.id_log DESC LIMIT 6'
);

json_response([
    'ok'   => true,
    'rows' => array_map(fn($r) => [
        'id'      => (int) $r['id_log'],
        'tag'     => $r['kode_tag'],
        'scanner' => $r['nama_scanner'],
        'arah'    => $r['arah'],
        'waktu'   => date('H:i:s', (int) strtotime((string) $r['waktu'])),
        'ago'     => time_ago($r['waktu']),
    ], $rows),
    'today' => (int) Database::value('SELECT COUNT(*) FROM log_scan WHERE DATE(waktu) = CURDATE()', [], 0),
]);
