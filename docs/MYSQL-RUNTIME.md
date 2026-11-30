# Aktivasi MySQL/MariaDB runtime Hey!Room

Kode default tetap JSON. Panduan ini memindahkan backend partnership dan catatan pembayaran frontend ke MySQL dengan verifikasi sumber, tanpa mengganti dashboard report atau membuat pembayaran/pengiriman. Perubahan kode tidak mengimpor atau mengaktifkan database dengan sendirinya.

## Arsitektur

| Aplikasi | Database baru yang disarankan | Isi |
|---|---|---|
| partnership.heyroom.id | `heyroom_backend_production` | Seluruh modul CMS (draft, publikasi, histori), member, booking, pembayaran backend/outbox, promo/kupon, admin, hash sandi, token member, nonce/rate limit dan metadata media |
| heyroom.id | `heyroom_frontend_production` | Semua catatan iPaymu, reference/session/transaction ID, notify hash, riwayat percobaan, status ambigu, bukti recovery dan penanda pengiriman report |

Gunakan user khusus masing-masing database. User frontend tidak diberi akses ke database backend atau kredensial member/admin. Database `heyroom`, `heyroom_staging` dan database report yang lama tidak diubah. Target runtime wajib database baru/kosong dan namanya berakhiran `_production`; importer menolak target berisi skema lain.

Seperti adapter report, ini adapter kompatibilitas: `storage_documents` mempertahankan seluruh struktur asli dan checksum, `runtime_values` memuat pohon nilai bertipe, dan tabel bisnis `runtime_members`, `runtime_bookings`, `runtime_promos`, `runtime_payment_attempts`, dll diperbarui dalam transaksi yang sama. Satu dokumen current per key; tidak membuat snapshot/generasi baru setiap simpan. Tabel bisnis adalah proyeksi untuk pemeriksaan/kueri, **jangan diedit langsung**. Gunakan form/API aplikasi agar dokumen, publikasi, audit dan proyeksi tetap cocok. Kolom nominal proyeksi dibulatkan untuk tampilan SQL; perhitungan aplikasi memakai nilai asli dalam dokumen, bukan kolom proyeksi.

Foto tetap di `writable/cms/media/`, metadata foto berpindah ke SQL. Session PHP, cache, lock dan log teknis tetap filesystem. Data awal/template `app/Data/` tetap bagian kode. Hotel/tarif yang dikelola dari report tetap mengikuti API report; database report tidak disalin atau diganti. Kredensial iPaymu, HMAC dan URL integrasi tidak berubah. Tidak ada failover otomatis ke JSON ketika SQL gagal.

## 1. Ambil kode dan periksa dependensi

Gabungkan PR backend dan frontend, lalu:

```bash
cd /www/wwwroot/partnership.heyroom.id
git fetch origin
git merge --no-edit origin/main

cd /www/wwwroot/heyroom.id
git fetch origin
git merge --no-edit origin/main

/www/server/php/83/bin/php --ri pdo_mysql
```

Pastikan ekstensi yang sama tersedia pada PHP-FPM 8.3. Kode masih memakai JSON pada tahap ini. Lakukan perpindahan di waktu trafik rendah; setelah pindah, jangan mengedit JSON lama atau memakai importer staging sebagai sumber runtime.

## 2. Database dan koneksi privat

Di aaPanel buat dua database kosong pada tabel di atas, dengan user masing-masing. Jangan memakai root atau user report untuk aplikasi. User target memerlukan hak pembuatan skema saat inisialisasi dan SELECT/INSERT/UPDATE/DELETE saat runtime.

```bash
install -d -o root -g www -m 750 /www/server/heycorp-private
cd /www/wwwroot/partnership.heyroom.id

python3 tools/configure-runtime-mysql.py --scope backend \
  --output /www/server/heycorp-private/heyroom-backend-sql.json
python3 tools/configure-runtime-mysql.py --scope frontend \
  --output /www/server/heycorp-private/heyroom-frontend-sql.json

chown www:www /www/server/heycorp-private/heyroom-backend-sql.json \
  /www/server/heycorp-private/heyroom-frontend-sql.json
chmod 600 /www/server/heycorp-private/heyroom-backend-sql.json \
  /www/server/heycorp-private/heyroom-frontend-sql.json
```

Isi host/port, database baru, user khusus dan password melalui prompt. File memakai purpose `heyroom-runtime` dan scope yang cocok; koneksi staging ditolak. Tool tidak menimpa file yang sudah ada, tidak mengimpor, dan tidak mengubah `.env`.

## 3. Hentikan writer website dan buat backup

Pause hanya cron website **`ipaymu:sync-report`** di frontend dan **`reports:sync-bookings`** di backend. Cron report email/WhatsApp dan mirror SQL report tetap seperti semula. Tunggu proses website yang masih berjalan selesai:

```bash
ps -eo pid,etime,args | grep -E '[s]park (ipaymu:sync-report|reports:sync-bookings)'
```

Edit entri `.env` yang ada, jangan duplikasi. Pada **kedua website**:

```ini
heyroom.storage = json
heyroom.storageMaintenance = true
```

Pada `.env` backend tambahkan:

```ini
heyroom.storageConnectionFile = /www/server/heycorp-private/heyroom-backend-sql.json
```

Pada `.env` frontend tambahkan:

```ini
heyroom.storageConnectionFile = /www/server/heycorp-private/heyroom-frontend-sql.json
```

Pastikan PHP-FPM sudah memuat kode dan `.env` baru. Kedua pemeriksaan berikut harus menghasilkan **503** sebelum melanjutkan backup/impor:

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://partnership.heyroom.id/
curl -s -o /dev/null -w '%{http_code}\n' https://heyroom.id/
```

Jika masih 200/302, jangan lanjutkan impor: periksa `.env`, cache/OPcache dan pemuatan konfigurasi PHP-FPM terlebih dahulu. Jangan mematikan paksa request pembayaran yang masih berjalan.

Maintenance merespons HTTP 503 termasuk callback pembayaran, bukan mengakui pembayaran yang belum disimpan. Checkout yang sudah terbuka di provider dapat tetap dibayar; setelah aktivasi, periksa status lewat callback/refresh pada booking yang sama. Jangan membuat pembayaran pengganti untuk status ambigu. Pengiriman ulang callback mengikuti provider; jangan menganggap callback pasti dikirim ulang.

Gate filesystem menunggu request/worker dengan kode baru selesai sebelum mengambil snapshot eksklusif (maksimal 60 detik). Jangan hapus lock untuk melewati writer yang masih berjalan. Jangan deploy kode lain atau jalankan editor selama cutover.

Backup saat maintenance:

```bash
(
set -e
umask 077
backup_dir=$(mktemp -d /root/heyroom-before-mysql.XXXXXX)

tar -C /www/wwwroot/partnership.heyroom.id \
  --exclude='writable/cache' --exclude='writable/debugbar' \
  -czf "$backup_dir/backend.tar.gz" .env app/Data writable
tar -C /www/wwwroot/heyroom.id \
  --exclude='writable/cache' --exclude='writable/debugbar' \
  -czf "$backup_dir/frontend.tar.gz" .env app/Data writable

tar -tzf "$backup_dir/backend.tar.gz" >/dev/null
tar -tzf "$backup_dir/frontend.tar.gz" >/dev/null
echo "Backup: $backup_dir"
)
```

## 4. Pratinjau, impor, dan bandingkan

```bash
cd /www/wwwroot/partnership.heyroom.id
/www/server/php/83/bin/php -d memory_limit=1024M spark storage:mysql \
  --frontend /www/wwwroot/heyroom.id
```

Pratinjau tidak membuka koneksi SQL. Salin fingerprint **aktual** yang tercetak, lalu jalankan:

```bash
/www/server/php/83/bin/php -d memory_limit=1024M spark storage:mysql \
  --frontend /www/wwwroot/heyroom.id \
  --backend-connection /www/server/heycorp-private/heyroom-backend-sql.json \
  --frontend-connection /www/server/heycorp-private/heyroom-frontend-sql.json \
  --expect FINGERPRINT_AKTUAL --apply

/www/server/php/83/bin/php -d memory_limit=1024M spark storage:mysql \
  --frontend /www/wwwroot/heyroom.id \
  --backend-connection /www/server/heycorp-private/heyroom-backend-sql.json \
  --frontend-connection /www/server/heycorp-private/heyroom-frontend-sql.json \
  --compare-source
```

Akun dan hash password dipertahankan, termasuk token member aktif agar session login tidak sengaja terputus. Ini berbeda dengan importer staging lama yang sengaja membuang session. Publikasi draft, status booking/payment dan riwayat percobaan tidak diubah oleh impor.

`owner-mismatch`, `amount-mismatch`, production orphan atau orphan paid/refunded menghentikan impor. Jangan menghapus record untuk meloloskan pemeriksaan. Opsi `--archive-orphan-sandbox` hanya untuk sandbox tanpa booking yang belum paid/refunded; bila memang sesuai hasil rekonsiliasi, gunakan opsi yang sama pada pratinjau, apply dan compare. Arsip mempertahankan record lengkap dan tidak menjadi kandidat retry.

Kedua target tidak merupakan satu transaksi lintas database. Jika satu target gagal, tidak ada perubahan sumber/konfigurasi dan aktivasi dihentikan. Target yang berhasil tetap disimpan; apply ulang pada **fingerprint yang sama** bersifat idempoten. Fingerprint berbeda/isi bertentangan ditolak. Jangan kosongkan database aktif untuk mengatasi konflik.

## 5. Alihkan dan periksa, masih dalam maintenance

Hanya setelah hasil `source-matched`, ubah pada **kedua `.env`**:

```ini
heyroom.storage = mysql
heyroom.storageMaintenance = true
```

Lakukan pemeriksaan sebagai user web untuk memastikan izin koneksi PHP-FPM:

```bash
cd /www/wwwroot/partnership.heyroom.id
runuser -u www -- /www/server/php/83/bin/php -d memory_limit=1024M spark storage:check
runuser -u www -- /www/server/php/83/bin/php -d memory_limit=1024M spark reports:sync-bookings --check-storage

cd /www/wwwroot/heyroom.id
runuser -u www -- /www/server/php/83/bin/php -d memory_limit=1024M spark storage:check
runuser -u www -- /www/server/php/83/bin/php -d memory_limit=1024M spark ipaymu:sync-report --check-storage
```

Keduanya harus menunjukkan `backend: mysql`, scope yang benar dan `provider_calls: 0`. Pemeriksaan memverifikasi checksum/proyeksi; mutex SQL teknis boleh disentuh, data bisnis tidak diubah. Tidak membuat checkout atau mengirim pesan.

Nonaktifkan maintenance backend terlebih dahulu, lalu frontend:

```ini
heyroom.storageMaintenance = false
```

Resume dua cron website yang tadi di-pause; perintah cron tetap sama, repository mengikuti konfigurasi baru. Tidak perlu cron penyalinan JSON ke MySQL. Setelah cutover JSON menjadi cadangan beku; SQL sumber aktif untuk aplikasi.

## 6. Verifikasi pascaaktivasi

Uji login admin/member yang sama, simpan/edit draft promo dan upload background, publish dan lihat frontend, profile member, booking, histori pembayaran, serta antrean report. Uji pembayaran sandbox hanya melalui konfigurasi sandbox yang memang sudah terpisah; jangan membuat checkout production sebagai tes otomatis. Untuk transaksi production yang sudah terjadi saat maintenance, gunakan refresh/status pada booking yang sama dan rekonsiliasi provider.

Verifikasi SQL setelah penyimpanan baru (bukan compare dengan JSON lama):

```bash
cd /www/wwwroot/partnership.heyroom.id
/www/server/php/83/bin/php -d memory_limit=1024M spark storage:mysql \
  --backend-connection /www/server/heycorp-private/heyroom-backend-sql.json \
  --frontend-connection /www/server/heycorp-private/heyroom-frontend-sql.json \
  --verify
```

Contoh kueri phpMyAdmin:

```sql
-- heyroom_backend_production
SELECT booking_id, name, check_in, check_out, amount, status FROM runtime_bookings;
SELECT code, name, amount, is_active FROM runtime_promos;
SELECT name, email, status FROM runtime_members;
SELECT section_name, document_key, record_key FROM runtime_cms_records;

-- heyroom_frontend_production
SELECT booking_id, reference_no, status, amount, section_name FROM runtime_payment_attempts;
```

Histori percobaan pembayaran tetap beberapa baris per booking; ini memang riwayat, bukan checkout baru. `section_name=archive` tidak dipakai retry. Hash password/token tetap data privat; jangan mengekspor tangkapan layar tabel kredensial.

## Pemulihan

Sebelum ada penyimpanan SQL baru, kembali ke JSON hanya setelah maintenance dan pemeriksaan sumber yang sama masih cocok. **Setelah ada perubahan SQL, jangan langsung mengganti driver menjadi JSON lama.** Bekukan kedua website/pause worker lagi, lalu ekspor ke folder BARU di luar webroot:

```bash
cd /www/wwwroot/partnership.heyroom.id
/www/server/php/83/bin/php -d memory_limit=1024M spark storage:mysql \
  --frontend /www/wwwroot/heyroom.id \
  --backend-connection /www/server/heycorp-private/heyroom-backend-sql.json \
  --frontend-connection /www/server/heycorp-private/heyroom-frontend-sql.json \
  --export-json /root/heyroom-current-sql-export-YYYYMMDD-HHMMSS
```

Ekspor berisi CMS/auth/admin/metadata/foto/payment terkini dan manifest SHA256. Folder `archives` memisahkan arsip sandbox agar tidak menjadi checkout aktif. Tool tidak menimpa JSON live, tidak mengganti driver, dan tidak mengirim request provider. Rekonsiliasi/cocokkan ekspor dan izin file terlebih dahulu sebelum memulihkan JSON secara terkoordinasi. Backup SQL dan filesystem tetap diperlukan setelah migrasi.

## Pengujian pengembang dan batas validasi

```bash
# Backend: PDO SQLite kontrak kedua aplikasi
php tests/runtime-mysql.php /path/to/heyroom-frontend
php tests/runtime-guards.php
php tests/runtime-gates.php
php tests/runtime-report-booking.php
php tests/sql-adapters.php /path/to/heyroom-frontend
php tests/promo-upload.php

# Frontend: callback, idempotensi, kepemilikan dan status ambigu pada SQL
php tests/ipaymu-controller.php --sql
php tests/runtime-guards.php
```

Workflow **MySQL runtime verification (manual)** tersedia di masing-masing repo untuk MySQL 8 dan MariaDB 10.11 dengan PHP 8.3 dan database test kosong. Tidak otomatis dijalankan setiap push/PR. Untuk MySQL lokal, suite hanya menerima nama database `heyroom_test_*` yang kosong melalui `RUNTIME_TEST_BACKEND_DSN`, `RUNTIME_TEST_FRONTEND_DSN`, `RUNTIME_TEST_USER` dan `RUNTIME_TEST_PASSWORD`. Backend suite boleh tanpa argumen frontend untuk CI terpisah. Jangan menggunakan kredensial atau database produksi untuk suite ini.

Validasi lokal fitur memakai PHP WASM 8.5/PDO SQLite dan provider transport palsu. MySQL/MariaDB server serta latensi nyata belum diuji di workspace ini; workflow manual/pemeriksaan server dan verifikasi sumber adalah bagian wajib sebelum cutover. Suite tidak mengirim pembayaran, email, WhatsApp atau request report nyata. Runtime menulis hanya dokumen/proyeksi yang berubah; ukur latensi khususnya modul dengan histori besar sebelum pemakaian rutin.
