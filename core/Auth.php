<?php
declare(strict_types=1);

/**
 * Autentikasi dan otorisasi berbasis role (admin / developer).
 */
final class Auth
{
    public static function user(): ?array
    {
        return $_SESSION['user'] ?? null;
    }

    public static function check(): bool
    {
        return isset($_SESSION['user']['id']);
    }

    public static function id(): int
    {
        return (int) ($_SESSION['user']['id'] ?? 0);
    }

    public static function role(): string
    {
        return (string) ($_SESSION['user']['role'] ?? '');
    }

    public static function hasRole(array $roles): bool
    {
        return in_array(self::role(), $roles, true);
    }

    public static function requireLogin(): void
    {
        if (!self::check()) {
            redirect('auth/login.php');
        }
    }

    /** Pastikan user login dan memiliki salah satu role. */
    public static function requireRole(array $roles): void
    {
        self::requireLogin();
        if (!self::hasRole($roles)) {
            http_response_code(403);
            render_header('Akses ditolak');
            echo '<div class="card empty"><h2>Akses ditolak</h2>'
               . '<p>Role Anda (' . e(self::role()) . ') tidak memiliki izin untuk membuka halaman ini.</p>'
               . '<a class="btn" href="' . e(url('pages/dashboard.php')) . '">Kembali ke dashboard</a></div>';
            render_footer();
            exit;
        }
    }

    /** Coba login. Mengembalikan pesan error atau null jika berhasil. */
    public static function attempt(string $username, string $password): ?string
    {
        $lock = $_SESSION['_login'] ?? ['n' => 0, 'until' => 0];
        if ($lock['until'] > time()) {
            return 'Terlalu banyak percobaan. Coba lagi dalam ' . ($lock['until'] - time()) . ' detik.';
        }

        $user = Database::one('SELECT id_user, nama, username, password, role FROM users WHERE username = :u', ['u' => $username]);
        $ok = $user && is_string($user['password']) && password_verify($password, $user['password']);

        if (!$ok) {
            $lock['n']++;
            if ($lock['n'] >= 5) {
                $lock = ['n' => 0, 'until' => time() + 60];
            }
            $_SESSION['_login'] = $lock;
            return 'Username atau password salah.';
        }

        session_regenerate_id(true);
        unset($_SESSION['_login']);
        $_SESSION['user'] = [
            'id'       => (int) $user['id_user'],
            'nama'     => (string) $user['nama'],
            'username' => (string) $user['username'],
            'role'     => (string) $user['role'],
        ];
        return null;
    }

    public static function logout(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }
}
