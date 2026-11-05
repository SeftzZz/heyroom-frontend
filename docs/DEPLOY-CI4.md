# Deployment HeyRoom CI4

Deploy ke direktori terpisah agar website lama tetap tersedia untuk rollback.
PHP CLI dan PHP FPM harus 8.2+; aktifkan intl dan mbstring.
Pada aaPanel pasang PHP dan ekstensi, lalu pilih versi PHP pada website.
Periksa php -v, php -m, dan composer --version.

## Checkout dan instalasi

    git clone --branch main git@github.com:SeftzZz/heyroom-frontend.git /www/wwwroot/heyroom-ci4
    cd /www/wwwroot/heyroom-ci4
    composer install --no-dev --prefer-dist --optimize-autoloader
    cp env .env

Atur CI_ENVIRONMENT=production dan app.baseURL='https://heyroom.id/' dalam .env.

    chown -R www:www writable
    chmod -R u+rwX,g+rwX writable
    php spark routes
    php tests/verify-migration.php

Sesuaikan www:www dengan user PHP FPM. Jangan gunakan chmod 777.

## Konfigurasi server

aaPanel: Site Directory /www/wwwroot/heyroom-ci4; Running Directory /public.
Pertahankan domain, SSL, dan konfigurasi PHP FPM panel. Nginx:

    root /www/wwwroot/heyroom-ci4/public;
    index index.php;
    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

SCRIPT_FILENAME PHP FPM harus merujuk public/index.php. Apache dapat memakai
public/.htaccess bawaan. Jangan arahkan document root ke root proyek.

## Pemeriksaan

Buka /, /booking.html?hotel=hotel-2, /login.html, /register.html, /member.html,
dan /partners.html. Cek /data/hotels.json dan logo. Uji pencarian tanggal,
multi kamar, sarapan, promo, login yang mempertahankan draft, reset tanggal,
dan pengajuan demo. /app, /env, /.env dan /vendor tidak boleh membuka file.
Pembayaran online belum aktif. Data akun/permintaan mengikuti backend setelah koneksi privat dipasang.
Rollback dengan mengembalikan direktori website ke konfigurasi static sebelumnya.
Tidak ada migrasi database atau penghapusan website lama.

## Mengaktifkan akun lintas perangkat

Pull backend dahulu, lalu frontend. Backend harus menjalankan versi dengan
MemberApi, dan konten publik awal harus sudah diterbitkan. Setelah kedua .env
tersedia, jalankan dari direktori frontend:

    php spark members:connect /www/wwwroot/partnership.heyroom.id
    chown www:www .env /www/wwwroot/partnership.heyroom.id/.env
    chown -R www:www writable /www/wwwroot/partnership.heyroom.id/writable

Jangan tampilkan isi .env. Daftar akun baru melalui /register untuk menguji;
akun demo browser sebelumnya tidak otomatis menjadi akun server. Periksa data
di modul Member, Pemesanan, dan Pengajuan properti dashboard. Status/poin yang
diedit di dashboard terbaca saat refresh akun atau dalam 60 detik.
Jaga backup writable/cms dan member-auth.json, serta sesi/kunci environment.
