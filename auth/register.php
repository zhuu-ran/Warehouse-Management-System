<?php
require __DIR__ . '/../core/bootstrap.php';

if (Auth::check()) {
    redirect('pages/dashboard.php');
}

$errors = [];
$old = ['nama' => '', 'username' => ''];

if (is_post()) {
    csrf_verify();
    $old['nama'] = trim((string) ($_POST['nama'] ?? ''));
    $old['username'] = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirm = (string) ($_POST['confirm'] ?? '');

    if ($old['nama'] === '' || mb_strlen($old['nama']) > 100) {
        $errors['nama'] = 'Nama wajib diisi (maksimal 100 karakter).';
    }
    if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $old['username'])) {
        $errors['username'] = 'Username 3–50 karakter: huruf, angka, titik, garis bawah, atau strip.';
    } elseif (Database::value('SELECT 1 FROM users WHERE username = :u', ['u' => $old['username']])) {
        $errors['username'] = 'Username sudah dipakai.';
    }
    if (strlen($password) < 6) {
        $errors['password'] = 'Password minimal 6 karakter.';
    } elseif ($password !== $confirm) {
        $errors['confirm'] = 'Konfirmasi password tidak sama.';
    }

    if (!$errors) {
        // Akun baru selalu menjadi admin. Akun developer dibuat developer lewat menu Users.
        Database::run(
            "INSERT INTO users (nama, username, password, role) VALUES (:n, :u, :p, 'admin')",
            ['n' => $old['nama'], 'u' => $old['username'], 'p' => password_hash($password, PASSWORD_DEFAULT)]
        );
        flash('success', 'Akun berhasil dibuat. Silakan masuk.');
        redirect('auth/login.php');
    }
}

$authTitle = 'Buat akun';
require APP_ROOT . '/includes/auth_header.php';

$field = function (string $name, string $label, string $type = 'text') use ($errors, $old): void {
    echo '<div class="field' . (isset($errors[$name]) ? ' has-error' : '') . '">'
       . '<label for="' . $name . '">' . e($label) . '</label>'
       . '<input id="' . $name . '" name="' . $name . '" type="' . $type . '" required'
       . ($type === 'password' ? ' autocomplete="new-password"' : ' value="' . e($old[$name] ?? '') . '"') . '>'
       . (isset($errors[$name]) ? '<small class="err">' . e($errors[$name]) . '</small>' : '')
       . '</div>';
};
?>
<h2>Buat akun</h2>
<p class="auth-sub">Akun baru otomatis berperan sebagai admin.</p>

<form method="post" class="auth-form" novalidate>
    <?= csrf_field() ?>
    <?php $field('nama', 'Nama lengkap'); $field('username', 'Username'); $field('password', 'Password', 'password'); $field('confirm', 'Ulangi password', 'password'); ?>
    <button class="btn btn-primary btn-block" type="submit">Buat akun</button>
</form>
<p class="auth-foot">Sudah punya akun? <a href="<?= e(url('auth/login.php')) ?>">Masuk</a></p>
<?php require APP_ROOT . '/includes/auth_footer.php';
