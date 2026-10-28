# hey!Room frontend

Website hotel booking dan kemitraan hotel hey!Room, menggunakan HTML, CSS, JavaScript, dan JSON tanpa proses build.

## Menjalankan

```bash
python3 -m http.server 8000
```

Buka http://localhost:8000. Gunakan server HTTP agar data JSON dapat dimuat.

## Fitur

- Pencarian destinasi Select2, lokasi perangkat, dan kalender rentang tanggal.
- Halaman pemesanan dengan ringkasan harga, kode promo, serta opsi sarapan Rp50.000 per tamu per pemesanan.
- Bahasa Indonesia/Inggris, tema terang/gelap, navbar sticky, dan menu responsif.
- Konten Hotel Operator, Virtual Hotel Operator, Recovery Hotel, dan model kemitraan.
- Logo transparan di assets/heyroom-logo.png.

## Data

- data/hotels.json: hotel dan harga contoh.
- data/promos.json: kode, jenis/nilai diskon, status aktif, dan minimum malam.

Booking dan pembayaran masih simulasi. Backend reservasi dan Midtrans belum diimplementasikan. Validasi harga/promo di sisi server diperlukan sebelum transaksi nyata.

Foto, font, Select2, jQuery, dan Flatpickr menggunakan layanan eksternal. Geolokasi dan clipboard membutuhkan izin browser serta HTTPS atau localhost.
