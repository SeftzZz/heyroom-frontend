# Hotel report → website booking → reservasi email/PDF/WhatsApp

Tiga PR harus dipasang berurutan: report, backend, frontend. Semua fitur integrasi default mati. Tidak ada perubahan data server atau pengiriman sungguhan saat tes CI. Setelah diaktifkan, hanya katalog Confirm Update and Live dari report Production yang menjadi sumber hotel website. Master Hotel & Tarif Production menjadi sumber tipe kamar aktif, periode reguler/spesial, RO/RBF, dan hari weekend. Data Development tidak disalin ke Production.

Hotel yang belum memiliki tipe kamar/periode aktif tetap tampil, tetapi tidak dapat dipesan. Allotment 0 juga tidak dapat dipesan. Master belum mempunyai stok terpisah per tipe kamar/PMS; batas website memakai allotment hotel dan booking aktif. Isi master Production dan allotment dengan kondisi sebenarnya; jangan mengarang kamar, tarif atau stok. Tarif dasar website sama dengan tarif kontrak report, bukan markup otomatis. Promo, pajak dan service fee checkout yang sudah ada tetap berlaku. RBF memakai tarif paket per kamar per malam, bukan tambahan biaya per tamu. Revenue report dari website adalah total booking yang dibayar; biaya provider yang tidak tersedia tidak dikarang/dikurangkan otomatis.

Foto hotel, foto kamar dan hero slider memakai aset visual demo frontend. Identitas hotel, kapasitas kamar dan harga tidak diambil dari demo. Record CMS hotel lama tetap disimpan untuk referensi booking historis; menu hotel/availability dan editnya diblokir saat integrasi aktif. Tidak ada penghapusan riwayat reservasi.

## 1. Pasang kode dari main setelah PR masing-masing di-merge

```bash
cd /www/wwwroot/reports.heycorp.id
git pull --ff-only origin main
cd /www/wwwroot/partnership.heyroom.id
git pull --ff-only origin main
cd /www/wwwroot/heyroom.id
git pull --ff-only origin main
```

Gunakan path backend sesuai instalasi sebenarnya. Backup konfigurasi dan data aktif seperti prosedur sebelumnya. Biarkan flag integrasi mati sampai ketiga kode terpasang dan master Production siap. Frontend dan backend harus tetap memiliki konfigurasi MemberSync yang sudah terhubung.

## 2. Satu kunci server-to-server, bukan token browser

Pada server bersama aaPanel:

```bash
install -d -o root -g www -m 750 /www/server/heycorp-private
(
set -e
umask 077
set -o noclobber
openssl rand -hex 32 > /www/server/heycorp-private/heyroom-report.key
)
chown www:www /www/server/heycorp-private/heyroom-report.key
chmod 600 /www/server/heycorp-private/heyroom-report.key
```

File baru tidak boleh menimpa kunci yang sudah digunakan. Jika sudah ada, gunakan kunci yang sama; jangan menjalankan regenerasi. Kunci harus di luar webroot, bukan symlink, tidak masuk Git, dan tidak ditempelkan ke chat/browser. Bila layanan berada di server terpisah, distribusikan kunci secara privat ke report dan backend dengan izin yang sama. Frontend tidak memerlukan kunci report ini.

`.env` report:

```dotenv
heyroomBridge.enabled = true
heyroomBridge.keyFile = /www/server/heycorp-private/heyroom-report.key
heyroomBridge.sender = booking@heyroom.id
```

`.env` backend (`partnership.heyroom.id`):

```dotenv
reportsApi.enabled = true
reportsApi.baseURL = https://reports.heycorp.id
reportsApi.keyFile = /www/server/heycorp-private/heyroom-report.key
```

`.env` frontend (`heyroom.id`):

```dotenv
reportsApi.enabled = true
```

Edit entri yang ada, jangan duplikasi. Jangan mengganti konfigurasi SQL Development/Production yang sudah berjalan. API report memaksa mode Production; tidak mengikuti sesi admin. HMAC mencakup action, timestamp, nonce dan body; quote ditandatangani dan disimpan sebagai snapshot booking. Browser tidak dapat mengirim event lunas ke MemberGateway. Callback frontend hanya meneruskan hasil verifikasi iPaymu production; sandbox tidak memicu report/email/WhatsApp.

## 3. Aktifkan OTA Hey!Room untuk semua hotel live

```bash
cd /www/wwwroot/reports.heycorp.id
/www/server/php/83/bin/php -d memory_limit=1024M spark heyroom:sync-live
```

Perintah mempertahankan ID OTA Hey!Room yang sudah ada, mengaktifkan kanalnya dan menandai kolom live Hey!Room untuk semua baris Confirm Update and Live yang tidak disembunyikan pada dokumen bulanan yang ada. Kolom OTA lain dan angka laporan lama dipertahankan. Menjalankan ulang tidak menggandakan OTA. Setelah integrasi aktif, perubahan/go-live berikutnya menandai kanal Hey!Room pada data yang disimpan.

Daftarkan email penerima hotel di Email Services serta nomor penerima di WhatsApp Services pada report Production. Kebijakan sinkron Overview harus aktif sesuai pengaturan yang memang dipakai Production. Jangan memanggil configure ulang kebijakan bila tidak ingin mengecualikan booking lama. Job tanpa penerima valid akan tertahan untuk dilengkapi, bukan dikirim ke alamat/nomor demo.

## 4. Antrean pembayaran dan booking lunas

Alurnya:

1. Backend meminta quote report untuk tipe kamar, jumlah, tanggal dan paket. Harga/kapasitas dari browser diabaikan. Jika total berubah, booking ditolak dengan `price-changed` sebelum pembayaran; muat ulang dan tinjau harga baru.
2. Pending booking report menahan allotment maksimal 24 jam; confirmed/checked-in tetap mengurangi stok. Tanggal dan total seluruh tipe kamar diperiksa dalam lock backend. Booking lama mempertahankan perilakunya. Kasus pembayaran terlambat yang sudah melewati hold dan berbenturan stok ditandai `inventory-reconciliation-required`, bukan otomatis dikirim ke hotel.
3. iPaymu diverifikasi server frontend. Status lunas diteruskan melalui MemberSync privat ke backend, disimpan sebagai satu payment reference, lalu booking dikonfirmasi dan outbox dibuat. Kegagalan report tidak menghilangkan pembayaran.
4. Backend mengirim booking lunas dan quote tersimpan ke report. Quote menentukan biaya hotel yang dibekukan saat booking, sehingga perubahan tarif kemudian tidak menulis ulang biaya booking tersebut. Report tidak mengirim pesan dari request API; hanya membuat satu job reservasi Hey!Room.
5. Cron Email Services melakukan validasi, sinkron Overview dan mengirim template reservasi yang sudah ada. Cron WhatsApp Services memakai eligibility sent + synced dan template PDF weekday/weekend terbaru. Biaya beberapa tipe kamar disimpan per kamar/per malam, tanpa revenue ganda. Antrean dan receipt memastikan pengulangan request tidak mengirim ulang job yang selesai.

Tambahkan dua jadwal aaPanel **Shell Script**, masing-masing tiap menit. Jangan duplikasi jadwal bila sudah ada. Beri memory limit sesuai pengujian server.

Frontend, retry event pembayaran yang belum diakui backend:

```bash
cd /www/wwwroot/heyroom.id || exit 1
/www/server/php/83/bin/php -d memory_limit=512M spark ipaymu:sync-report
```

Backend, drain outbox booking lunas ke report:

```bash
cd /www/wwwroot/partnership.heyroom.id || exit 1
/www/server/php/83/bin/php -d memory_limit=512M spark reports:sync-bookings
```

Cron report `email:watch`, `whatsapp:watch` dan SQL mirror tetap seperti sekarang. Dua perintah baru tidak membuat checkout iPaymu dan tidak mengirim email/WhatsApp langsung. Setelah job masuk report, cron reservasi yang sudah aktif dapat mengirim pesan sungguhan sesuai penerima Production.

## 5. Verifikasi sebelum pemakaian rutin

- Cek daftar hotel website: hanya hotel live report; tipe kamar dan RO/RBF sesuai master Production, bukan tipe Superior/Deluxe/Suite buatan CMS.
- Pilih tanggal yang mencakup weekday/weekend, RO saja dan RBF, serta lebih dari satu tipe kamar. Pastikan estimasi, total booking server dan halaman pembayaran sama. Tipe/periode nonaktif dan paket RBF yang tidak tersedia harus ditolak.
- Tes sandbox tidak boleh menghasilkan job report. Tes pengiriman Production hanya memakai booking/penerima yang memang diotorisasi admin; CI tidak melakukan pembayaran sungguhan.
- Pada pembayaran production yang sah, cek payment reference tunggal di backend, outbox accepted, job OTA Hey!Room di report, Overview, email dan PDF WhatsApp. Ulangi retry cron untuk memastikan tidak ada job/email ganda.
- Simulasikan report tidak tersedia: payment tetap tersimpan dan outbox pending. Setelah pulih, retry memprosesnya. Jangan membayar ulang.

Booking historis tanpa signed report quote tidak diputar ulang massal; pembayaran terverifikasi tetap dicatat, tetapi pemetaan/biaya untuk sinkron historis perlu rekonsiliasi admin. Refund, pembatalan dan koreksi transaksi yang sudah dikirim tetap memerlukan prosedur rekonsiliasi yang sudah ada; tidak ada penghapusan/reversal ledger otomatis atau pengiriman ulang otomatis untuk status ambigu. Simpan backup dan pantau log saat aktivasi.


