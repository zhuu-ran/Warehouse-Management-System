<?php
/**
 * Pengaturan umum aplikasi.
 */
return [
    'name'         => 'GUDSMART',
    'tagline'      => 'Kelola dengan Cerdas, Gudang Bekualitas',
    'timezone'     => 'Asia/Jakarta',

    // Kosongkan agar URL dasar terdeteksi otomatis.
    // Isi manual jika perlu, contoh: '/sistem-gudang' atau 'https://domain.com'
    'base_url'     => '',

    // URL bersih (/login, /rak, ...) tanpa folder dan ekstensi .php.
    // Butuh .htaccess aktif (Apache / LiteSpeed). Set false jika server tidak mendukung rewrite (mis. `php -S`).
    'pretty_urls'  => true,

    // Tampilkan detail error PHP (hanya untuk pengembangan).
    'debug'        => false,

    'session_name' => 'wms_session',

    // Kunci rahasia untuk alat scanner RFID yang mengirim data ke api/scan.php.
    // WAJIB diganti sebelum dipakai sungguhan.
    'scan_api_key' => 'ganti-dengan-kunci-rahasia',
];
