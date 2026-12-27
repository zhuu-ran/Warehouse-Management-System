<?php
require __DIR__ . '/../core/bootstrap.php';

if (Auth::check()) {
    redirect('pages/dashboard.php');
}

$error = '';
$username = '';

if (is_post()) {
    csrf_verify();
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    if ($username === '' || $password === '') {
        $error = 'Username dan password wajib diisi.';
    } else {
        $error = Auth::attempt($username, $password) ?? '';
        if ($error === '') {
            redirect('pages/dashboard.php');
        }
    }
}

$authTitle = 'Masuk';
require APP_ROOT . '/includes/auth_header.php';
?>
<h2>Masuk</h2>
<p class="auth-sub">Gunakan akun admin atau developer.</p>

<?php foreach (flash_pull() as $f): ?>
    <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
<?php endforeach; ?>
<?php if ($error !== ''): ?><div class="form-error" role="alert"><?= e($error) ?></div><?php endif; ?>

<form method="post" class="auth-form" novalidate>
    <?= csrf_field() ?>
    <div class="field">
        <label for="username">Username</label>
        <input id="username" name="username" type="text" value="<?= e($username) ?>" autocomplete="username" autofocus required>
    </div>
    <div class="field">
        <label for="password">Password</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Masuk</button>
</form>
<p class="auth-foot">Belum punya akun? <a href="<?= e(url('auth/register.php')) ?>">Buat akun</a></p>
<?php require APP_ROOT . '/includes/auth_footer.php';
