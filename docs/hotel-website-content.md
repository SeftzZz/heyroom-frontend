# Konten hotel dan kamar dari Partnership

Report tetap menentukan daftar Confirm Update and Live, nama hotel/tipe kamar, kode, kapasitas, stok, periode, harga RO/RBF dan weekday/weekend. Partnership mengelola konten website untuk hotel dan kamar tersebut.

## Penggunaan

1. Buka **Konten hotel dan kamar** (`/admin/content/hotels`) dan pilih hotel.
2. Atur foto utama, galeri hotel/kamar, fasilitas Indonesia/Inggris, deskripsi, alamat, kota, provinsi/negara bagian, dan koordinat. Kamar juga dapat diberi deskripsi tempat tidur dan luas. Foto dapat diunggah langsung atau menggunakan URL. JPG/PNG/WebP maksimal 5 MB per foto; galeri maksimal 24 foto.
3. Klik **Simpan draft**. Draft belum tampil ke pengunjung.
4. Klik **Publikasikan konten**. Frontend mengambil konten terbit melalui API Partnership. Muat ulang halaman frontend setelah cache konten berakhir (sesuai konfigurasi, biasanya 15 detik).
5. Riwayat menyimpan lima draft terakhir per hotel. Pemulihan menghasilkan draft; publikasi tetap memerlukan klik terpisah.

Harga, stok, kapasitas, dan nama kamar tidak tersedia sebagai input. Pengiriman payload komersial ke endpoint konten juga ditolak. Hotel tanpa kamar aktif dapat diatur foto/lokasinya, tetapi tetap tidak dapat dipesan tanpa tarif/kamar valid dari report.

## Penyimpanan dan penerapan

Merge PR backend dan frontend, lalu ambil `origin/main` di kedua aplikasi. Tidak perlu impor ulang, perubahan `.env`, skema SQL, atau cron baru. Adapter MySQL aktif menyimpan konten pada dokumen `backend.cms / hotels`, bagian `websiteContent`, dengan kunci ID hotel dan kamar report. Metadata draft/publikasi juga masuk proyeksi `runtime_cms_records` (`website-draft`, `website-live`) dan `runtime_values` pada transaksi yang sama. Instalasi JSON menggunakan dokumen hotels yang sama melalui adapter existing.

Data hotel lama, booking, harga dan catatan pembayaran tidak ditulis ulang. Jangan mengedit tabel proyeksi langsung atau mengimpor JSON lama setelah SQL sudah aktif. Foto tetap berada di direktori media existing. Media yang digunakan draft/publikasi/riwayat tidak dapat dihapus dari pustaka.

Frontend mempertahankan foto terbit dari Partnership. Foto demo digunakan hanya ketika hotel/kamar belum mempunyai foto utama maupun galeri. Nama/deskripsi/fasilitas diperlakukan sebagai teks. Galeri hotel, fasilitas dan lokasi tampil pada halaman booking; galeri kamar dapat dibuka dari kartu kamar.

## Verifikasi

```sh
php tests/hotel-website-content.php
php tests/promo-upload.php
php tests/runtime-report-booking.php
# Opsional: npm install --no-save jsdom
node tests/hotel-content-editor.cjs
```

Sesudah deploy, simpan dan publikasikan satu hotel, periksa foto/lokasi pada website dan pastikan tarif dari report tetap sama. Uji lokal memakai PDO SQLite untuk transaksi repository; pemeriksaan visual dan konfigurasi MySQL server dilakukan setelah deploy tanpa inisialisasi ulang database.
