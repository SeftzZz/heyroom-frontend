# Verifikasi iPaymu: biaya dan escrow

Nilai booking berbeda dari jumlah dibayar pembeli bila iPaymu menambahkan biaya. Contoh respons API terverifikasi: SubTotal 120000, Amount 122160, Fee 3000, Status 7, PaidStatus paid. Fee tidak selalu sama dengan selisih Amount dan SubTotal; sistem tidak menebak rumus biaya.

Verifier memeriksa TransactionId, SessionId dan ReferenceId terhadap checkout tersimpan. SubTotal yang tersedia wajib cocok persis dengan nilai booking; Amount harus valid dan tidak kurang dari SubTotal. Hanya respons lama tanpa field SubTotal yang boleh menggunakan Amount dengan kecocokan persis. SubTotal kosong atau salah tidak boleh diganti menggunakan Amount.

Status escrow (7) hanya diperlakukan sebagai pembayaran diterima dari pembeli bila API transaksi juga mengembalikan PaidStatus paid. Ini bukan pernyataan dana sudah cair/settled. Record amount tetap nilai booking. providerStatus, providerPaidStatus, providerSubTotal, providerAmount dan providerFee menyimpan informasi provider secara terpisah pada dokumen SQL existing. Tidak ada perubahan skema atau impor ulang.

Callback tetap wajib lolos token dan signature, kemudian transaksi dibaca ulang melalui API iPaymu; nominal/status dari callback tidak dipercaya sebagai bukti pembayaran. Notifikasi berulang tidak membuat checkout baru. Status paid/refunded tidak diturunkan oleh notifikasi lama.

## Validasi sebelum deploy

```bash
php -l app/Libraries/Ipaymu.php
php tests/ipaymu-verification.php
php tests/ipaymu-controller.php --sql
```

Tes menggunakan fixture lokal; jangan arahkan RUNTIME_TEST_FRONTEND_DSN ke database aplikasi. Setelah merge/pull, kirim ulang notifikasi simulator untuk transaksi sandbox yang sama, lalu refresh halaman pembayaran. Jangan menghapus checkout atau membuat pembayaran baru. Sandbox tetap tidak dikirim sebagai pembayaran production ke Partnership/report; pagar mode existing tetap berlaku.

Referensi status: https://docs.ipaymu.com/id/docs/transaction/check-transaction
