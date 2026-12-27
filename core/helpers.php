<?php
declare(strict_types=1);

/** Ambil nilai konfigurasi aplikasi. */
function cfg(string $key, mixed $default = null): mixed
{
    return $GLOBALS['config'][$key] ?? $default;
}

/** Escape output HTML. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** URL dasar aplikasi (tanpa slash di akhir). */
function base_url(): string
{
    static $base = null;
    if ($base !== null) {
        return $base;
    }
    $configured = (string) cfg('base_url', '');
    if ($configured !== '') {
        return $base = rtrim($configured, '/');
    }
    $docRoot = str_replace('\\', '/', (string) realpath($_SERVER['DOCUMENT_ROOT'] ?? ''));
    $appRoot = str_replace('\\', '/', APP_ROOT);
    $base = ($docRoot !== '' && stripos($appRoot, $docRoot) === 0) ? substr($appRoot, strlen($docRoot)) : '';
    return $base = rtrim($base, '/');
}

/**
 * Bangun URL. Jika `pretty_urls` aktif, path internal diubah menjadi URL bersih:
 *   pages/rak.php?a=create  ->  /rak?a=create
 *   auth/login.php          ->  /login
 */
function url(string $path = ''): string
{
    $path = ltrim($path, '/');
    if (cfg('pretty_urls', true)) {
        $path = preg_replace('#^auth/(login|register|logout)\.php#', '$1', $path);
        $path = preg_replace('#^pages/([A-Za-z0-9_]+)\.php#', '$1', $path);
    }
    return base_url() . '/' . $path;
}

/** URL halaman yang sedang dibuka (bentuk bersih, tanpa query). */
function self_url(): string
{
    $script = str_replace('\\', '/', (string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $prefix = base_url() . '/';
    $rel = str_starts_with($script, $prefix) ? substr($script, strlen($prefix)) : basename($script);
    return url($rel);
}

function asset(string $path): string
{
    $file = APP_ROOT . '/assets/' . ltrim($path, '/');
    $v = is_file($file) ? filemtime($file) : 1;
    return url('assets/' . ltrim($path, '/')) . '?v=' . $v;
}

function redirect(string $path): never
{
    $target = preg_match('#^https?://#', $path) ? $path : url($path);
    header('Location: ' . $target);
    exit;
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

/* ---------- CSRF ---------- */

function csrf_token(): string
{
    if (empty($_SESSION['_csrf'])) {
        $_SESSION['_csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['_csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">';
}

function csrf_verify(): void
{
    $token = $_POST['_csrf'] ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (!is_string($token) || !hash_equals($_SESSION['_csrf'] ?? '', $token)) {
        http_response_code(419);
        exit('Sesi formulir sudah kedaluwarsa. Muat ulang halaman lalu coba lagi.');
    }
}

/* ---------- Flash message ---------- */

function flash(string $type, string $message): void
{
    $_SESSION['_flash'][] = ['type' => $type, 'msg' => $message];
}

function flash_pull(): array
{
    $items = $_SESSION['_flash'] ?? [];
    unset($_SESSION['_flash']);
    return $items;
}

/* ---------- Format ---------- */

function fmt_dt(?string $value): string
{
    if ($value === null || $value === '' || str_starts_with($value, '0000')) {
        return '-';
    }
    $t = strtotime($value);
    return $t ? date('d/m/Y H:i', $t) : '-';
}

function fmt_date(?string $value): string
{
    if ($value === null || $value === '' || str_starts_with($value, '0000')) {
        return '-';
    }
    $t = strtotime($value);
    return $t ? date('d/m/Y', $t) : '-';
}

function fmt_num(mixed $value): string
{
    return number_format((float) $value, 0, ',', '.');
}

/** Waktu relatif singkat, contoh: "3 menit lalu". */
function time_ago(?string $value): string
{
    if (!$value) {
        return 'belum pernah';
    }
    $diff = time() - (int) strtotime($value);
    if ($diff < 60)    return 'baru saja';
    if ($diff < 3600)  return floor($diff / 60) . ' menit lalu';
    if ($diff < 86400) return floor($diff / 3600) . ' jam lalu';
    return floor($diff / 86400) . ' hari lalu';
}

/** Label status berwarna (HTML aman). */
function chip(?string $status): string
{
    $s = strtolower(trim((string) $status));
    if ($s === '') {
        return '<span class="chip chip-wait">-</span>';
    }
    $map = [
        'ok'   => ['selesai', 'on', 'aktif', 'masuk', 'admin', 'baik'],
        'run'  => ['proses', 'berjalan', 'developer', 'peringatan'],
        'wait' => ['menunggu', 'draft', 'idle'],
        'bad'  => ['off', 'mati', 'error', 'gagal'],
        'info' => ['keluar'],
    ];
    $class = 'wait';
    foreach ($map as $c => $words) {
        if (in_array($s, $words, true)) {
            $class = $c;
            break;
        }
    }
    return '<span class="chip chip-' . $class . '">' . e($status) . '</span>';
}

function json_response(array $data, int $status = 200): never
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/* ---------- Layout ---------- */

/**
 * Cetak bagian atas halaman (head, sidebar, topbar).
 * @param array $opts subtitle, active (nama file menu aktif), scripts (js tambahan)
 */
function render_header(string $title, array $opts = []): void
{
    $pageTitle    = $title;
    $pageSubtitle = $opts['subtitle'] ?? '';
    $activeFile   = $opts['active'] ?? basename($_SERVER['SCRIPT_NAME'] ?? '');
    $GLOBALS['_page_scripts'] = $opts['scripts'] ?? [];
    require APP_ROOT . '/includes/header.php';
}

function render_footer(): void
{
    require APP_ROOT . '/includes/footer.php';
}

/** Ikon SVG inline dari includes/icons.php. */
function icon(string $name, int $size = 18): string
{
    static $icons = null;
    $icons ??= require APP_ROOT . '/includes/icons.php';
    $body = $icons[$name] ?? $icons['grid'];
    return '<svg class="icon" width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" '
         . 'stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
         . $body . '</svg>';
}

/* ---------- RFID ---------- */

/** Simpan satu hasil pembacaan scanner ke log_scan. */
function record_scan(string $kodeTag, int $idScanner, string $arah): array
{
    $kodeTag = trim($kodeTag);
    $arah = in_array($arah, ['masuk', 'keluar'], true) ? $arah : null;

    if ($kodeTag === '' || $idScanner <= 0) {
        return ['ok' => false, 'message' => 'kode_tag dan id_scanner wajib diisi.'];
    }
    if (!Database::value('SELECT 1 FROM rfid_tag WHERE kode_tag = :k', ['k' => $kodeTag])) {
        return ['ok' => false, 'message' => 'Tag RFID belum terdaftar.'];
    }
    if (!Database::value('SELECT 1 FROM scanner WHERE id_scanner = :s', ['s' => $idScanner])) {
        return ['ok' => false, 'message' => 'Scanner tidak ditemukan.'];
    }

    Database::run(
        'INSERT INTO log_scan (kode_tag, id_scanner, arah, waktu) VALUES (:k, :s, :a, NOW())',
        ['k' => $kodeTag, 's' => $idScanner, 'a' => $arah]
    );
    return ['ok' => true, 'message' => 'Scan tercatat.', 'id_log' => (int) Database::lastId()];
}
