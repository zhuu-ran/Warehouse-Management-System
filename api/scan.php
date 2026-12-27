<?php
/**
 * Endpoint untuk alat scanner RFID.
 *
 * POST /api/scan.php
 * Header : X-API-Key: <scan_api_key di config/app.php>
 * Body   : kode_tag, id_scanner, arah (masuk|keluar, opsional)  -- form-data atau JSON
 */
require __DIR__ . '/../core/bootstrap.php';

if (!is_post()) {
    json_response(['ok' => false, 'message' => 'Gunakan metode POST.'], 405);
}

$key = (string) ($_SERVER['HTTP_X_API_KEY'] ?? '');
if ($key === '' || !hash_equals((string) cfg('scan_api_key'), $key)) {
    json_response(['ok' => false, 'message' => 'API key tidak valid.'], 401);
}

$input = $_POST;
if (!$input && str_contains((string) ($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) {
    $input = json_decode((string) file_get_contents('php://input'), true) ?: [];
}

$result = record_scan((string) ($input['kode_tag'] ?? ''), (int) ($input['id_scanner'] ?? 0), (string) ($input['arah'] ?? ''));
json_response($result, $result['ok'] ? 201 : 422);
