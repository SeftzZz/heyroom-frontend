# HeyRoom frontend

Frontend contoh untuk pencarian hotel di Indonesia, dibuat dengan HTML, CSS, JavaScript, dan data JSON tanpa proses build.

## Menjalankan

Jalankan server HTTP dari direktori proyek, misalnya:

```bash
python3 -m http.server 8000
```

Buka http://localhost:8000. Jangan membuka `index.html` langsung sebagai `file://` karena data JSON dimuat menggunakan `fetch`.

Hotel contoh tersedia di `data/hotels.json` dan promo di `data/promos.json`. Foto menggunakan URL Unsplash dan membutuhkan koneksi internet. Lokasi saat ini membutuhkan izin browser serta HTTPS atau localhost; hasil diurutkan berdasarkan jarak ke koordinat contoh. Salin kupon juga membutuhkan HTTPS atau localhost pada browser yang mendukung Clipboard API.

Ini adalah prototipe frontend: harga, hotel dan promo adalah contoh; pencarian tanggal/tamu belum memeriksa ketersediaan, dan belum ada transaksi atau pemesanan nyata.
