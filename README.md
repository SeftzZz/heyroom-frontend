# HeyRoom CodeIgniter 4

Migrasi ke CodeIgniter 4 App Starter 4.7.6. Desain, pencarian lokasi, date range,
slider JSON, multi kamar, sarapan Rp50.000 per tamu, promo, tema, bahasa,
member, loyalti, dan pengajuan properti dipertahankan.

## Menjalankan

PHP 8.2+ dengan intl dan mbstring; Composer 2.0.14+.

    composer install
    cp env .env
    # Untuk lokal ubah CI_ENVIRONMENT=development dan app.baseURL=http://localhost:8080/
    php spark serve

## Struktur

- app/Controllers/Home.php: enam halaman melalui routing CI4.
- app/Views/layouts, partials, pages: layout bersama, header, dan halaman.
- app/Controllers/DemoData.php: endpoint JSON dengan whitelist.
- app/Data: fixture JSON di luar document root.
- public: front controller, aset, JavaScript, CSS, logo.
- writable: log, session, cache framework.

Route: /, /booking, /login, /register, /member, /partners.
URL lama .html dialihkan 301 ke URL bersih dan mempertahankan query tanggal,
hotel, serta returnTo login. Semua tautan internal memakai URL bersih.
Tujuan setelah login menerima URL lama dan baru, lalu menormalkannya.

## Ruang lingkup

Aplikasi CI4 menggunakan konten terpublikasi dari dashboard dan API member privat.
Setelah koneksi server diaktifkan, akun, profil, permintaan pemesanan dan pengajuan
tersimpan di backend, bukan localStorage. Riwayat/status, pembayaran manual dan
saldo loyalti mengikuti modul dashboard. Pembayaran online dan login Google belum
aktif. Permintaan baru menunggu konfirmasi hotel, bukan reservasi otomatis.
Data demo lama di browser tidak diimpor otomatis dan tidak dijadikan akun server.

## Deploy dan validasi

Lihat docs/DEPLOY-CI4.md. Hosting static ChatGPT Sites tidak menjalankan PHP.
Gunakan server PHP heyroom.id dengan document root public.

    php spark routes
    php tests/verify-migration.php

Sumber starter: https://github.com/codeigniter4/appstarter/tree/v4.7.6
Lisensi starter: LICENSE-CI4; lisensi HeyRoom: LICENSE.

Pemeriksaan HTTP terintegrasi (Python 3, memulai server PHP sementara):

    python3 tests/smoke.py

Menguji route bersih dan alias, render halaman, aset, endpoint JSON serta
penolakan jalur internal. Pengujian ini tidak menjalankan interaksi browser.

## Koneksi konten dashboard

Frontend mengambil konten publik terpublikasi dari
https://partnership.heyroom.id/api/v1/site melalui server CI4. Pengaturan opsional
di .env: `publishedcontent.baseURL = 'https://partnership.heyroom.id/'`
dan `publishedcontent.cacheSeconds = 15`. Nama prefix environment harus lowercase.

Hotel/kamar aktif, harga, stok, promo, slider, destinasi, jaringan hotel,
teks dua bahasa, kemitraan, navigasi/footer, brand, halaman legal dan aturan
sarapan/pajak/biaya memakai konten dashboard. Simpan draft lalu Publikasikan
di dashboard; perubahan terlihat setelah cache maksimal 15 detik.
Jika API gagal, salinan terakhir dipakai hingga 30 hari; sebelum ada salinan,
fixture lokal menjadi cadangan. Header X-HeyRoom-Content menunjukkan
live, cache, stale atau fallback. Perubahan stok bukan reservasi stok otomatis.

Saat deploy backend pertama kali jalankan `php spark cms:publish-initial`,
lalu pulihkan kepemilikan writable ke user PHP FPM. Perintah ini melewati
modul yang sudah mempunyai versi terpublikasi.
Data privat memakai jalur member terautentikasi yang dijelaskan di bawah;
endpoint konten publik tidak pernah memuat akun atau transaksi.

Pengujian aturan: `node tests/content-rules.cjs`. Pengujian kedua aplikasi:
`HEYROOM_BACKEND_PATH=/path/heyroom-backend python3 tests/content-sync.py`.

## Sinkronisasi akun dan operasional

Setelah pull kedua repo, jalankan satu kali di server yang menampung kedua aplikasi:

    cd /www/wwwroot/heyroom.id
    php spark members:connect /www/wwwroot/partnership.heyroom.id
    chown www:www .env /www/wwwroot/partnership.heyroom.id/.env
    chown -R www:www writable /www/wwwroot/partnership.heyroom.id/writable

Perintah membuat shared key pada kedua .env tanpa mencetaknya, mempertahankan
key yang sudah tersedia dan membuat backup .env. Jangan commit .env atau backup.
Bila server terpisah, isi `membersync.sharedKey` dengan key acak minimal 64 karakter
yang sama pada kedua .env melalui kanal aman. URL backend mengikuti
`publishedcontent.baseURL`, wajib HTTPS pada production.

Browser mengakses /member-api pada domain frontend. Session cookie host-only
HttpOnly menyimpan sesi; bearer member hanya tersimpan di sesi PHP. CSRF dan Origin
diperiksa pada gateway. Backend memvalidasi HMAC, timestamp, nonce sekali pakai
dan kepemilikan member. Kata sandi di-hash oleh server, terpisah dari profil CMS.
Tidak ada fallback login lokal atau API publik untuk dataset demo member.

Pendaftaran membuat member di dashboard. Login bekerja lintas perangkat. Profil,
pemesanan, pengajuan, catatan pembayaran milik sendiri dan loyalti disegarkan
saat membuka halaman serta setiap 60 detik saat akun aktif. Perubahan status
member menjadi inactive segera membatalkan akses pada request berikutnya.

Pemesanan memakai harga/promosi/aturan terpublikasi dan stok yang dicek backend.
Total dari browser diabaikan. Status awal pending, tidak menahan stok; konfirmasi
manual hotel mengurangi stok yang tersedia. Tim wajib memeriksa stok sebelum
konfirmasi karena dashboard editor bukan mesin alokasi stok otomatis. Permintaan
dengan requestKey yang sama tidak digandakan. Pengajuan selalu berstatus submitted
dan memerlukan persetujuan pemilik/perwakilan. Saldo poin/malam dan pembayaran
manual dikelola tim; status booking tidak otomatis memberi poin atau menagih uang.

Validasi dua aplikasi: `python3 tests/member-sync.py` (HEYROOM_BACKEND_PATH bila
checkout backend berbeda). Menguji autentikasi, CSRF/HMAC/replay, kepemilikan,
harga server, stok, idempotensi, pembaruan dashboard, logout dan penonaktifan.
