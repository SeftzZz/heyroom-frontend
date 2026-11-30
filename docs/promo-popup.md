# Promo popup, slider dan background

Perubahan berada di repository backend dan frontend. Tidak ada migrasi database atau perubahan cron. Promosi tetap memakai draft, revisi dan publikasi CMS yang sudah berjalan; aturan nominal/persentase dan validasi kupon booking tidak berubah.

## Aktivasi

Gabungkan kedua PR lalu ambil perubahan pada server (gunakan merge bila branch server memiliki commit lokal):

```bash
cd /www/wwwroot/partnership.heyroom.id
git fetch origin
git merge --no-edit origin/main

cd /www/wwwroot/heyroom.id
git fetch origin
git merge --no-edit origin/main
```

Pada dashboard partnership, buka **Promo dan kupon**:

1. Tambah data atau buka promo yang ingin diedit. Isi kode, isi dua bahasa, syarat diskon, masa berlaku dan status aktif seperti biasa.
2. Centang **Tampilkan sebagai popup** jika promo akan tampil pada modal beranda. Promo lama default tidak dicentang.
3. Pada **Background promo**, unggah JPG/PNG/WebP maksimal 5 MB (dimensi maksimal 12000 × 12000), atau isi URL HTTP(S). Pratinjau muncul setelah unggah berhasil. Gambar diletakkan di pustaka media; form tidak berpindah halaman. Tombol hapus background hanya menghapus referensi pada draft, bukan file media.
4. Simpan draft, lalu **Publikasikan draft**. Tunggu cache konten frontend sekitar 15 detik dan refresh halaman. Unggah saja belum mengubah website.

Gambar dipakai pada kartu promo beranda dan popup dengan ukuran kartu yang sama, dipotong dengan `cover` dan diberi overlay agar teks tetap terbaca. Background opsional; warna lama tetap digunakan jika tidak ada gambar. Foto sebaiknya berorientasi landscape, sekitar 2.5:1; teks jangan ditanam pada tepi gambar karena pemotongan menyesuaikan layar.

Popup tampil otomatis satu kali per sesi tab browser untuk daftar promo yang sama. Hanya promo aktif dengan masa berlaku saat ini dan flag popup yang dicentang yang ditampilkan. Beberapa promo menjadi slider dengan gesture geser, tombol arah dan indikator. Tidak ada autoplay. Pengunjung dapat menutup dengan tombol ×, Escape atau klik di luar panel, serta membuka ulang lewat **Lihat popup promo** pada bagian promo. Jika section promo dinonaktifkan dari pengaturan halaman, popup otomatis tidak dibuka.

Bahasa mengikuti ID/EN. Tombol kode menyalin kupon; belum menerapkan diskon atau membuat booking. Syarat hotel, minimum transaksi/malam, batas diskon dan validasi booking tetap ditentukan alur booking yang lama. Popup hanya di beranda.

Field `showInPopup` (boolean) dan `backgroundImage` (string URL) opsional, sehingga data promo lama tetap valid. Unggahan gagal tidak mengganti background lama; file yang diunggah tanpa menyimpan draft tetap berada di pustaka media dan dapat dibersihkan dari sana sesuai pemeriksaan referensi yang sudah ada.

## Verifikasi

Backend:

```bash
/www/server/php/83/bin/php tests/promo-presentation.php
/www/server/php/83/bin/php tests/promo-upload.php
```

Frontend:

```bash
/www/server/php/83/bin/php tests/published-content.php
```

Uji DOM memerlukan Node dan jsdom, tidak memerlukan backend/production API:

```bash
npm install --prefix /tmp/heyroom-promo-tests jsdom --no-audit --no-fund
NODE_PATH=/tmp/heyroom-promo-tests/node_modules node tests/promo-editor.cjs # backend
NODE_PATH=/tmp/heyroom-promo-tests/node_modules node tests/promo-popup.cjs # frontend
```

Lakukan pemeriksaan visual di desktop dan mobile: tambah/edit/unggah/hapus background, simpan-publikasi, pergantian bahasa, swipe, tutup/buka ulang, serta promo lama tanpa popup. Suite DOM memeriksa perilaku dan lebar berdasarkan kartu; tidak menggantikan pemeriksaan visual browser.
