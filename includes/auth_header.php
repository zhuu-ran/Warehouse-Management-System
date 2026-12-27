<?php /** @var string $authTitle */ ?>
<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($authTitle) ?> · <?= e(cfg('name')) ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">
</head>
<body class="auth-body">
<div class="blob blob-a" aria-hidden="true"></div>
<div class="blob blob-b" aria-hidden="true"></div>
<div class="blob blob-c" aria-hidden="true"></div>
<div class="auth-wrap">
    <section class="auth-intro">
        <a class="brand brand-light" href="<?= e(url('')) ?>">
            <img class="brand-mark" src="<?= e(asset('img/logo-gudsmart.png')) ?>" alt="Logo GUDSMART" style="width:96px;height:96px;object-fit:contain;background:none;box-shadow:none;filter:drop-shadow(0 0 1px #FF8A3D) drop-shadow(0 0 4px rgba(247, 131, 55, 0.45));">
            <span class="brand-text"><strong><?= e(cfg('name')) ?></strong><small><?= e(cfg('tagline')) ?></small></span>
        </a>
        <div class="auth-logos">
            <img src="<?= e(asset('img/logo-ulbi.png')) ?>" alt="Logo ULBI">
            <span></span>
            <img src="<?= e(asset('img/logo-prodi.png')) ?>" alt="Logo Prodi Manajemen Logistik">
        </div>
        <style>
            .auth-logos { position: absolute; top: 184px; left: 64px; display: flex; align-items: center; gap: 18px; padding: 10px 22px; border-radius: 14px; background: #fff; }
            .auth-logos img { display: block; height: 64px; width: auto; }
            .auth-logos span { width: 1px; height: 48px; background: #d5dbe6; }
            /* Siluet oranye mengelilingi kotak login */
            .auth-card {
                border: 2px solid rgba(255, 138, 61, .75);
                box-shadow: 0 0 10px rgba(255, 138, 61, .65), 0 0 32px rgba(232, 101, 15, .45), 0 16px 48px rgba(0, 0, 0, .4);
            }
            /* Judul dan kalimat di halaman login diperbesar (layar lebar) */
            @media (min-width: 901px) {
                .auth-intro .brand-text strong { font-size: 32px; }
                .auth-intro .brand-text small { font-size: 16px; }
                .auth-intro h1 { font-size: 60px; max-width: 700px; }
                .auth-intro p  { font-size: 22px; max-width: 660px; }
                /* Kartu Masuk */
                .auth-card { width: min(540px, 100%); padding: 52px; border-radius: 30px; }
                .auth-card h2 { font-size: 40px; }
                .auth-card .auth-sub { font-size: 18px; margin-bottom: 30px; }
                .auth-card .auth-form { gap: 22px; }
                .auth-card label { font-size: 16px; }
                .auth-card input { height: 58px; font-size: 18px; border-radius: 14px; }
                .auth-card .btn { height: 60px; font-size: 19px; border-radius: 14px; }
                .auth-card .auth-foot { font-size: 17px; margin-top: 26px; }
            }
            @media (max-width: 900px) {
                .auth-logos { position: static; align-self: flex-start; }
                .auth-logos img { height: 30px; }
                .auth-logos span { height: 24px; }
            }
        </style>
        <div>
            <h1>Kelola gudang lebih rapi dan terpantau.</h1>
            <p>Pesanan, stok, RFID, dan CCTV dalam satu dashboard.</p>
        </div>
        <small>Warehouse Management System</small>
        <!-- Alur kerja gudang di bagian tengah -->
        <ol class="alur" aria-label="Alur kerja gudang">
            <li><span><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3v11M7 9l5 5 5-5M4 20h16"/></svg></span>Penerimaan</li>
            <li><span><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4v16M20 4v16M4 9h16M4 15h16"/></svg></span>Penyimpanan</li>
            <li><span><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l8 4.500v9L12 21l-8-4.500v-9zM4 7.500l8 4.500 8-4.500M12 12v9"/></svg></span>Picking &amp; Packing</li>
            <li><span><svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="#fff" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M2 6h12v10H2zM14 10h4l4 4v2h-8M6 18.500a1.500 1.500 0 1 0 .01 0M18 18.500a1.500 1.500 0 1 0 .01 0"/></svg></span>Pengiriman</li>
        </ol>
        <style>
            .alur { display: none; }
            @media (min-width: 1600px) and (min-height: 600px) {
                .alur { display: flex; flex-direction: column; gap: 56px; position: fixed; top: 50%; transform: translateY(-50%);
                        left: calc((700px + 75vw - 270px) / 2 - 100px); margin: 0; padding: 0; list-style: none; }
                .alur li { display: flex; align-items: center; gap: 16px; position: relative; font-size: 16px; font-weight: 600; white-space: nowrap; }
                .alur span { display: grid; place-items: center; width: 64px; height: 64px; border-radius: 50%; position: relative; z-index: 1;
                             background: #142C5C; border: 2px solid #E8650F; animation: alur-nyala 4s ease-in-out infinite; }
                .alur li:nth-child(2) span { animation-delay: 1s; }
                .alur li:nth-child(3) span { animation-delay: 2s; }
                .alur li:nth-child(4) span { animation-delay: 3s; }
                .alur::before { content: ""; position: absolute; left: 31px; top: 32px; bottom: 32px; border-left: 2px dashed #E8650F; }
                .alur::after { content: ""; position: absolute; left: 26px; top: 26px; width: 12px; height: 12px; border-radius: 50%;
                               background: #FFB070; box-shadow: 0 0 14px 4px rgba(255, 138, 61, .7); animation: alur-jalan 4s linear infinite; }
            }
            @keyframes alur-jalan { from { top: 26px; } to { top: calc(100% - 38px); } }
            @keyframes alur-nyala { 0%, 25%, 100% { box-shadow: 0 0 0 rgba(255, 138, 61, 0); } 8% { box-shadow: 0 0 22px rgba(255, 138, 61, .9); } }
        </style>
    </section>
    <section class="auth-panel">
        <div class="auth-card">