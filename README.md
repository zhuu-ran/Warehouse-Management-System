# WMS — Sistem Gudang (Warehouse Management System)

Website manajemen gudang dengan **PHP native (tanpa framework)**, **MySQL/MariaDB**, dan **JavaScript biasa** untuk animasi.
Database memakai `wms_database` yang sudah ada. Tampilan: glass terang dengan aksen coklat.

## Kebutuhan
- PHP **8.1+** dengan ekstensi `pdo_mysql`
- MySQL / MariaDB (database `wms_database`)
- XAMPP / Laragon / Apache + mod_rewrite tidak wajib

## Pemasangan
1. Salin folder `sistem-gudang` ke `htdocs` (XAMPP) atau `www` (Laragon).
2. Buat database kosong (di hosting: lewat cPanel → MySQL Databases), lalu impor `database/wms_database.sql` lewat phpMyAdmin. Berkas ini sudah berisi struktur terbaru dan akun awal. (Database lama yang sudah berisi data? Cukup jalankan `database/migrasi_01_alur_pesanan.sql`.)
3. Cek koneksi di `config/database.php` (default: host `127.0.0.1`, user `root`, password kosong).
4. **Ganti `scan_api_key`** di `config/app.php`.
5. Buka `http://localhost/sistem-gudang/` lalu masuk.

Jika URL tidak terdeteksi otomatis (misalnya memakai virtual host), isi `base_url` di `config/app.php`.

## URL bersih
Alamat tampil tanpa folder dan ekstensi: `/login`, `/dashboard`, `/rak?a=create`, dst. (bukan `/auth/login.php` atau `/pages/rak.php`).
- Diatur oleh `.htaccess` di folder utama (Apache atau LiteSpeed, perlu mod_rewrite). Pastikan file `.htaccess` ikut terupload; di FileZilla aktifkan *Server → Force showing hidden files*.
- Alamat lama berekstensi `.php` (GET) otomatis dialihkan ke alamat bersih. Endpoint scanner `/api/scan` dan `/api/scan.php` sama-sama bisa dipakai.
- Jika server tidak mendukung rewrite, set `'pretty_urls' => false` di `config/app.php` agar tautan memakai alamat `.php` biasa.

## Struktur folder
```
sistem-gudang/
├── index.php                 Pintu masuk (arahkan ke login / dashboard)
├── config/
│   ├── app.php               Nama aplikasi, timezone, kunci API scanner
│   ├── database.php          Koneksi database
│   └── menu.php              Susunan menu sidebar + hak akses per role
├── core/                     Kelas inti (tidak bisa diakses langsung dari browser)
│   ├── bootstrap.php         Konfigurasi, session, autoload sederhana
│   ├── helpers.php           e(), url(), csrf, flash, chip, record_scan, dsb.
│   ├── Database.php          PDO + prepared statement
│   ├── Auth.php              Login, logout, cek role
│   ├── Crud.php              Mesin CRUD berbasis konfigurasi
│   ├── Flow.php              Aturan alur Barang → Order → Picking → Packing
│   └── SystemCheck.php       Pemeriksaan kesehatan sistem (developer)
├── includes/                 Potongan layout (header, sidebar, footer, ikon)
├── auth/                     login.php, register.php, logout.php
├── pages/                    Satu file per menu
├── api/
│   ├── scan.php              Endpoint scanner RFID (POST + X-API-Key)
│   └── latest_scans.php      Data log scan terbaru untuk dashboard (JSON)
├── assets/
│   ├── css/style.css
│   └── js/                   app.js, dashboard.js, gudang3d.js, integrasi.js
└── database/
    ├── wms_database.sql          Database lengkap terbaru (tanpa data dummy, hanya akun awal)
    └── migrasi_01_alur_pesanan.sql  Hanya untuk database lama: menambah kolom orders.id_packing
```

## Role dan hak akses
| Menu | Admin | Developer |
|---|:--:|:--:|
| Dashboard (berbeda untuk tiap role) | ✔ | ✔ |
| Gudang 3D, Orders, Picking, Packing | ✔ | – |
| Barang, Rak, Tingkat rak, Stock, Stock opname | ✔ | – |
| RFID tag, Log scan | ✔ (kelola) | ✔ (kelola) |
| Scanner, CCTV | lihat saja | kelola |
| Sistem & database, Integrasi RFID & scanner, Integrasi CCTV | – | ✔ |
| Users | – | ✔ |

- Akun baru dari halaman **Buat akun** otomatis menjadi **admin**. Akun developer hanya dibuat oleh developer lewat menu Users.
- Role diambil dari kolom `users.role`, bukan dipilih saat login.

## Cara kerja fitur penting
- **Sidebar buka-tutup:** tiap grup menu bisa dilipat (animasi halus). Keadaan diingat di browser dan grup yang berisi halaman aktif selalu terbuka. Tombol di topbar mengubah sidebar menjadi mode ikon.
- **Alur pesanan tersambung (Barang → Order → Picking → Packing), tanpa input manual:**
  1. **Order:** admin memilih barang dari menu Barang (boleh beberapa baris) dan jumlahnya dicek terhadap stok. Setelah order disimpan, **picking dibuat otomatis**.
  2. Tiap order punya kolom **Tahap** (Dipesan → Picking → Packing → Selesai) dan satu tombol utama untuk tahap berjalan: *Mulai picking*, *Selesai picking*, *Mulai packing*, *Selesai packing*. Tombol yang sama ada di halaman detail order.
  3. Saat picking **selesai**, stok barang berkurang otomatis (tercatat sebagai transaksi *keluar* di menu Stock) dan **packing dibuat otomatis**. Jika ada stok yang kurang, seluruh proses dibatalkan dan pesan kekurangan ditampilkan.
  4. Saat packing selesai, order berstatus **Selesai**.
  - Menu **Picking** dan **Packing** hanya berisi daftar kerja (tanpa tombol Tambah/Ubah/Hapus). *Daftar ambil* dan *Isi paket* menampilkan barang dan rak asalnya.
  - Setelah picking dimulai, order tidak bisa dihapus; setelah picking selesai, item order dikunci supaya sama dengan stok yang tercatat. Order yang masih tahap *Dipesan* boleh dihapus (picking otomatisnya ikut terhapus).
  - Data lama tanpa picking/packing tetap bisa jalan lewat tombol tahap yang sama.
- **Stock (transaksi):** barang keluar terisi otomatis dari picking. Input manual hanya untuk **retur** (barang kembali ke stok) pada order yang barangnya sudah keluar. Riwayat tidak bisa diubah atau dihapus.
- **Stock opname:** isi jumlah fisik per barang → *Simpan hasil hitung* atau *Selesaikan & sesuaikan stok* (stok barang diganti dengan jumlah fisik, opname dikunci).
- **Gudang 3D:** visualisasi rak dari data `rak`, `tingkat_rak`, dan `barang` (seret untuk memutar, klik rak untuk detail). Tingkat terisi dihitung dari total stok dibanding total `kapasitas_box`.
- **Dashboard:** angka naik dengan animasi dan log scan diperbarui otomatis tiap 5 detik.

## API scanner RFID
```
POST /sistem-gudang/api/scan.php
Header: X-API-Key: <scan_api_key>
Body  : kode_tag, id_scanner, arah (masuk|keluar, opsional)
```
Contoh:
```
curl -X POST "http://localhost/sistem-gudang/api/scan.php" \
  -H "X-API-Key: kunci-anda" \
  -d "kode_tag=TAG-001" -d "id_scanner=1" -d "arah=masuk"
```
Tag harus sudah terdaftar di menu RFID tag, dan scanner di menu Scanner. Halaman *Integrasi RFID & scanner* (developer) punya tombol uji kirim.

## Keamanan yang sudah diterapkan
Prepared statement di semua query, token CSRF di semua form POST, `password_hash` / `password_verify`, session ID diganti saat login, pembatasan percobaan login (5 kali gagal → tunggu 60 detik), escape output HTML, cookie session `HttpOnly` + `SameSite`, folder `config/ core/ includes/ database/` diblokir lewat `.htaccess`.

## Catatan
- Menu Rak hanya punya satu kolom *Tingkatan rak* (jumlah tingkat dihitung dari menu Tingkat rak); kolom `rak.jumlah_tingkat` di database tidak dipakai lagi.
- Kolom `barang.id_detail` dan `barang.bertransaksi` ada di database tetapi tidak dipakai di form karena maknanya tidak ada di ERD.
- Tabel `stock` tidak punya kolom barang, jadi stok barang diperbarui lewat item order (lihat di atas).
- Kolom `barang.id_packing` masih ada di database (data lama) tetapi tidak dipakai lagi; packing sekarang terhubung lewat order.
