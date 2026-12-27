<?php
declare(strict_types=1);

/**
 * Pembungkus PDO sederhana (singleton) dengan prepared statement.
 */
final class Database
{
    private static ?PDO $pdo = null;

    public static function pdo(): PDO
    {
        if (self::$pdo !== null) {
            return self::$pdo;
        }

        $c = require APP_ROOT . '/config/database.php';
        $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $c['host'], $c['port'], $c['name'], $c['charset']);

        try {
            self::$pdo = new PDO($dsn, $c['user'], $c['pass'], [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
            // Samakan zona waktu sesi MySQL dengan PHP agar NOW() dan waktu di aplikasi konsisten.
            self::$pdo->exec("SET time_zone = '" . date('P') . "'");
        } catch (PDOException $ex) {
            http_response_code(500);
            $detail = cfg('debug') ? '<p><code>' . e($ex->getMessage()) . '</code></p>' : '';
            exit('<!doctype html><meta charset="utf-8"><title>Database error</title>'
               . '<body style="font-family:system-ui;padding:40px;max-width:560px;margin:auto;color:#3E2C23">'
               . '<h2>Tidak bisa terhubung ke database</h2>'
               . '<p>Periksa pengaturan di <code>config/database.php</code> dan pastikan MySQL/MariaDB sudah berjalan.</p>'
               . $detail . '</body>');
        }
        return self::$pdo;
    }

    public static function run(string $sql, array $params = []): PDOStatement
    {
        $stmt = self::pdo()->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }

    /** Semua baris. */
    public static function all(string $sql, array $params = []): array
    {
        return self::run($sql, $params)->fetchAll();
    }

    /** Satu baris atau null. */
    public static function one(string $sql, array $params = []): ?array
    {
        $row = self::run($sql, $params)->fetch();
        return $row === false ? null : $row;
    }

    /** Nilai kolom pertama baris pertama. */
    public static function value(string $sql, array $params = [], mixed $default = null): mixed
    {
        $v = self::run($sql, $params)->fetchColumn();
        return $v === false ? $default : $v;
    }

    /** Daftar pasangan value => label untuk dropdown (kolom `v` dan `l`). */
    public static function pairs(string $sql, array $params = []): array
    {
        $out = [];
        foreach (self::all($sql, $params) as $r) {
            $out[(string) $r['v']] = (string) $r['l'];
        }
        return $out;
    }

    public static function lastId(): string
    {
        return self::pdo()->lastInsertId();
    }
}
