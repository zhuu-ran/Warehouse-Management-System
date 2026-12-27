<?php
/** @var string $pageTitle @var string $pageSubtitle @var string $activeFile */
$user = Auth::user();
?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> · <?= e(cfg('name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
    <script>
        // Terapkan keadaan sidebar sebelum render agar tidak berkedip.
        try { if (localStorage.getItem('wms.mini') === '1' && window.innerWidth > 900) document.documentElement.classList.add('mini'); } catch (e) {}
    </script>
</head>
<body>
<div class="blob blob-a" aria-hidden="true"></div>
<div class="blob blob-b" aria-hidden="true"></div>
<div class="blob blob-c" aria-hidden="true"></div>

<div class="app">
    <?php require APP_ROOT . '/includes/sidebar.php'; ?>
    <div class="scrim" data-sidebar-close></div>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn only-mobile" type="button" data-sidebar-open aria-label="Buka menu"><?= icon('menu', 20) ?></button>
            <button class="icon-btn only-desktop" type="button" data-sidebar-mini aria-label="Ciutkan sidebar" title="Ciutkan sidebar"><?= icon('sidebar', 20) ?></button>
            <div class="topbar-title">
                <h1><?= e($pageTitle) ?></h1>
                <?php if ($pageSubtitle !== ''): ?><p><?= e($pageSubtitle) ?></p><?php endif; ?>
            </div>
            <div class="topbar-user">
                            <div class="topbar-logos" style="display:flex;align-items:center;gap:10px;padding:5px 12px;border-radius:12px;background:#fff;">
                    <img src="<?= e(asset('img/logo-ulbi.png')) ?>" alt="Logo ULBI" style="height:34px;width:auto;display:block;">
                    <span style="width:1px;height:26px;background:#d5dbe6;"></span>
                    <img src="<?= e(asset('img/logo-prodi.png')) ?>" alt="Logo Prodi Manajemen Logistik" style="height:34px;width:auto;display:block;">
                </div>
                <div class="user-chip">
                    <span class="avatar"><?= e(strtoupper(mb_substr((string) ($user['nama'] ?? '?'), 0, 1))) ?></span>
                    <span class="user-meta"><strong><?= e($user['nama'] ?? '') ?></strong><small><?= e(ucfirst((string) ($user['role'] ?? ''))) ?></small></span>
                </div>
                <a class="icon-btn" href="<?= e(url('auth/logout.php')) ?>" aria-label="Keluar" title="Keluar"><?= icon('logout', 20) ?></a>
            </div>
        </header>

        <main class="content page">
            <?php foreach (flash_pull() as $f): ?>
                <div class="toast toast-<?= e($f['type']) ?>" role="status"><?= e($f['msg']) ?></div>
            <?php endforeach; ?>
