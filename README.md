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

Ini migrasi framework dan rendering halaman. Akun, pemesanan, loyalti dan
pengajuan tetap simulasi JSON/browser. Data browser tidak dimigrasikan ke database.
Google demo bukan autentikasi Google. Midtrans belum aktif. Tidak ada reservasi
nyata. Kredensial pada fixture adalah akun uji publik. Jangan menaruh data
produksi di app/Data karena endpoint demo dapat dibaca publik.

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
Akun, pemesanan, poin, pembayaran dan pengajuan browser tetap simulasi lokal;
koneksi ini tidak mengirim data tersebut ke dashboard.

Pengujian aturan: `node tests/content-rules.cjs`. Pengujian kedua aplikasi:
`HEYROOM_BACKEND_PATH=/path/heyroom-backend python3 tests/content-sync.py`.
