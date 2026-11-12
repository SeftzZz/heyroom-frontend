<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Pembayaran · HeyRoom</title><link rel="stylesheet" href="<?= esc(base_url('style.css'),'attr') ?>"><link rel="stylesheet" href="<?= esc(base_url('member.css'),'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= $this->include('partials/header_member') ?>
<main class="wrap information-page" data-information-page="payment">
<?php foreach(['id','en'] as $l): $en=$l==='en'; ?>
<section data-page-lang="<?= $l ?>" lang="<?= $l ?>" <?= $en?'hidden':'' ?>>
<a class="information-back" href="<?= esc(base_url('member#bookings'),'attr') ?>"><?= $en?'← My bookings':'← Pemesanan saya' ?></a>
<p class="information-eyebrow">HEY!ROOM · IPAYMU</p><h1><?= $en?'Booking payment':'Pembayaran pemesanan' ?></h1>
<p><?= esc($booking['hotelName']) ?> · <?= esc($booking['id']) ?><br><?= esc($booking['checkin']) ?> → <?= esc($booking['checkout']) ?></p>
<h2>Rp <?= number_format($booking['total'],0,',','.') ?></h2>
<?php if($message): ?><p role="status"><?= esc($message) ?></p><?php endif; ?>
<?php if(($record['mode']??$mode)==='sandbox'): ?><p><strong><?= $en?'Sandbox: test payments only; pending bookings may open checkout. No real payment or hotel confirmation.':'Sandbox: pesanan pending dapat membuka checkout untuk pengujian. Bukan pembayaran nyata atau konfirmasi hotel.' ?></strong></p><?php endif; ?>
<?php if($record): $statuses=['creating'=>['Permintaan pembayaran sedang diperiksa. Hubungi support sebelum mencoba ulang.','The payment request needs review. Contact support before retrying.'],'pending'=>['Menunggu pembayaran atau verifikasi iPaymu.','Waiting for payment or iPaymu verification.'],'paid'=>['Pembayaran berhasil diverifikasi.','Payment verified successfully.'],'refunded'=>['Pengembalian dana terverifikasi.','Refund verified.'],'cancelled'=>['Pembayaran dibatalkan. Hubungi support untuk melanjutkan.','Payment cancelled. Contact support to continue.'],'failed'=>['Pembayaran gagal. Hubungi support untuk pemeriksaan.','Payment failed. Contact support for review.'],'expired'=>['Pembayaran kedaluwarsa. Hubungi support sebelum membuat transaksi baru.','Payment expired. Contact support before creating another transaction.']]; ?>
<p role="status"><strong><?= esc(($statuses[$record['status']]??['Status belum diketahui','Unknown status'])[$en?1:0]) ?></strong></p>
<p><?= $en?'Payment reference':'Referensi pembayaran' ?>: <?= esc($record['reference']) ?></p>
<form method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/refresh'),'attr') ?>"><input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>"><button class="nav-cta" type="submit"><?= $en?'Check status':'Periksa status' ?></button></form>
<?php endif; ?>
<p><?= $en?'Booking status':'Status pesanan' ?>: <strong><?= esc($bookingStatus??$booking['status']??'') ?></strong></p>
<form method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/check-auth'),'attr') ?>">
<input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>">
<p><button class="nav-cta" type="submit"><?= $en?'Test iPaymu web authentication':'Tes Koneksi iPaymu dari Web' ?></button></p>
<p><?= $en?'Checks API authentication only. No payment is created.':'Hanya memeriksa autentikasi API. Tidak membuat pembayaran.' ?></p>
</form>
<?php if(!empty($record['providerFailure'])): ?><p><?= $en?'Checkout API diagnostics':'Diagnosis API checkout' ?>: HTTP <?= esc((int)$record['providerFailure']['httpStatus']) ?> / API <?= esc((int)$record['providerFailure']['apiStatus']) ?> / <?= esc($record['providerFailure']['reason']) ?></p><?php endif; ?>
<?php if(!$enabled): ?><p><?= $en?'Online payment is not yet available. Contact support for assistance.':'Pembayaran online belum tersedia. Hubungi support untuk bantuan.' ?></p><p><?= $en?'Configuration code':'Kode konfigurasi' ?>: <?= esc($configurationIssue??'ipaymu-not-configured') ?>. <?= $en?'Check enabled, mode, VA and API Key on the server; sandbox requires its own credentials.':'Periksa enabled, mode, VA dan API Key di server; sandbox memakai kredensial sandbox.' ?></p>
<?php elseif(!$eligible): ?><p><?= $en?'Payment requires a confirmed booking with no existing payment. Contact the hotel team for confirmation or reconciliation.':'Pembayaran memerlukan pesanan terkonfirmasi tanpa pembayaran sebelumnya. Hubungi tim hotel untuk konfirmasi atau pemeriksaan pembayaran.' ?></p>
<?php endif; ?>
<?php if(!$record||$record['status']==='pending'||\App\Libraries\PaymentStore::retryableRejection($record)): ?>
<?php if(\App\Libraries\PaymentStore::retryableRejection($record)): ?><p><?= $en?'iPaymu rejected authentication. After correcting the configuration, you may retry; the rejected attempt is retained.':'iPaymu menolak autentikasi. Setelah konfigurasi diperbaiki, Anda dapat mencoba lagi; percobaan yang ditolak tetap disimpan.' ?></p><?php endif; ?>
<?php if(!empty($checkoutUrl)): ?>
<p><a class="nav-cta" href="<?= esc($checkoutUrl,'attr') ?>"><?= $en?'Continue to iPaymu Payment':'Lanjut ke Pembayaran iPaymu' ?> ↗</a></p>
<?php else: ?>
<form class="information-payment" method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/start'),'attr') ?>">
<input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>">
<label><input type="checkbox" name="consent" value="yes" required> <?= $en?'I have read and accept the':'Saya telah membaca dan menyetujui' ?> <a href="<?= esc(base_url('terms'),'attr') ?>">Terms &amp; Conditions</a>, <a href="<?= esc(base_url('refund-policy'),'attr') ?>">Refund Policy</a> <?= $en?'and property booking terms.':'serta ketentuan properti pada pesanan.' ?></label>
<p><button class="nav-cta" type="submit" <?= !$enabled||!$eligible?'disabled aria-disabled="true"':'' ?>><?= $en?'Continue to iPaymu Payment':'Lanjut ke Pembayaran iPaymu' ?> ↗</button></p>
</form>
<?php endif; ?>
<?php endif; ?>
<p><?= $en?'Payment does not change stay dates or property conditions. Do not pay again if funds were deducted.':'Pembayaran tidak mengubah tanggal menginap atau ketentuan properti. Jangan membayar ulang jika dana telah terpotong.' ?></p>
<a class="information-support" href="<?= esc(base_url('contact'),'attr') ?>"><?= $en?'Contact support':'Hubungi bantuan' ?> ↗</a>
</section><?php endforeach; ?>
</main><footer class="member-footer">© <?= date('Y') ?> HeyRoom</footer>
<?= $this->endSection() ?>



