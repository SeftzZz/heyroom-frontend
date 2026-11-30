# Logo properti dan hotel report

Saat integrasi report aktif, menu Logo properti menampilkan pilihan semua hotel Confirm Update and Live, sama dengan Konten hotel dan kamar. Relasi hotel memakai reportHotelId; ID website dan nama diisi otomatis. Admin dapat mengatur URL/unggahan logo, urutan numerik (kecil lebih awal), dan status tampil. Pindah pilihan hotel mempertahankan perubahan editor. Simpan draft kemudian **Publikasikan semua draft logo** agar perubahan tampil di frontend.

Hotel yang belum mempunyai logo khusus tetap ditampilkan dengan logo demo sementara. Logo demo tidak membuat hotel nyata berstatus data contoh; frontend memberi keterangan logo sementara. Logo gagal dimuat mencoba logo demo lalu nama hotel. Daftar publik hanya berisi hotel live saat ini, termasuk yang belum pernah disimpan di modul logo. Menonaktifkan logo menyembunyikan properti dari bagian jaringan logo, tanpa menonaktifkan hotel atau booking.

Draft tidak bocor ke API publik. Logo dan urutan terbit tetap berlaku sampai publikasi berikutnya. Data nonlive/relasi lama disimpan, tetapi tidak tampil di jaringan publik. Simpan ulang memperbarui baris dengan ID report yang sama, tanpa menambah duplikat. Perubahan nama/ID website tetap mengikuti ID report.

Penyimpanan tetap dokumen hotel-partners melalui adapter SQL/JSON existing dan riwayat modul existing. Tidak perlu tabel baru, impor ulang, perubahan backend, cron, atau tarif. Deploy perubahan backend dan frontend bersama. Cache konten frontend diganti versinya agar daftar lama tidak tertahan.

Verifikasi lokal:

```sh
php tests/report-hotel-partners.php
php tests/hotel-website-content.php
# frontend
php tests/published-content.php
# opsional dengan jsdom terpasang
node tests/partner-logos-editor.cjs # backend
node tests/partner-logos.cjs # frontend
```

Sesudah deploy, pilih satu hotel, unggah logo, simpan draft dan pastikan frontend belum berubah; publikasikan lalu refresh frontend. Pastikan logo kosong memakai demo dan urutan serta status tampil sesuai pengaturan. Harga/stok tetap berasal dari report.
