<?php
declare(strict_types=1);

/**
 * Titik awal aplikasi: konfigurasi, session, dan kelas inti.
 * Setiap halaman cukup memanggil: require __DIR__ . '/../core/bootstrap.php';
 */

define('APP_ROOT', dirname(__DIR__));

$GLOBALS['config'] = require APP_ROOT . '/config/app.php';

date_default_timezone_set($GLOBALS['config']['timezone']);

if (!empty($GLOBALS['config']['debug'])) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_DEPRECATED);
}

require APP_ROOT . '/core/helpers.php';
require APP_ROOT . '/core/Database.php';
require APP_ROOT . '/core/Auth.php';
require APP_ROOT . '/core/Slots.php';
require APP_ROOT . '/core/Flow.php';
require APP_ROOT . '/core/Crud.php';
require APP_ROOT . '/core/SystemCheck.php';

if (session_status() === PHP_SESSION_NONE) {
    session_name($GLOBALS['config']['session_name']);
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
