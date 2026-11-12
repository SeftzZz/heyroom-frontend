<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Pembayaran · HeyRoom</title>
<link rel="stylesheet" href="<?= esc(base_url('style.css'),'attr') ?>"><link rel="stylesheet" href="<?= esc(base_url('member.css'),'attr') ?>">
<style>.payment-card{max-width:760px}.payment-total{font-size:32px;margin:24px 0}.payment-status{padding:16px;border:1px solid var(--line,#dfe5ec);border-radius:12px;line-height:1.7}.payment-action{display:block;width:100%;max-width:480px;text-align:center;margin:20px 0;border-radius:8px}.payment-details{margin:28px 0;font-size:14px;overflow-wrap:anywhere}.payment-details summary{cursor:pointer}.payment-help{font-size:14px}.payment-consent{display:block;line-height:1.8;max-width:680px}.payment-consent a{text-decoration:underline}</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= $this->include('partials/header_member') ?>
<?php
$status=$record['status']??'unpaid';
$rejected=\App\Libraries\PaymentStore::retryableRejection($record);
$canStart=$record===null||$rejected;
$canResume=!empty($checkoutUrl);
$canRefresh=$record&&$status==='pending'&&!$canResume;
?>
<main class="wrap information-page payment-card" data-information-page="payment">
<?php foreach(['id','en'] as $l): $en=$l==='en'; ?>
<section data-page-lang="<?= $l ?>" lang="<?= $l ?>" <?= $en?'hidden':'' ?>>
<a class="information-back" href="<?= esc(base_url('member#bookings'),'attr') ?>"><?= $en?'← My bookings':'← Pemesanan saya' ?></a>
<p class="information-eyebrow">HEY!ROOM · IPAYMU</p>
<h1><?= $en?'Complete payment':'Selesaikan pembayaran' ?></h1>
<h2><?= esc($booking['hotelName']) ?></h2>
<p><?= esc($booking['checkin']) ?> → <?= esc($booking['checkout']) ?><br><?= $en?'Booking':'Pemesanan' ?>: <?= esc($booking['id']) ?></p>
<p class="payment-total"><strong>Rp <?= number_format($booking['total'],0,',','.') ?></strong></p>
<?php if(($record['mode']??$mode)==='sandbox'): ?><p><?= $en?'Sandbox mode · No real payment.':'Mode sandbox · Tidak ada pembayaran nyata.' ?></p><?php endif; ?>
<?php
if($status==='paid')$notice=$en?'Payment verified successfully.':'Pembayaran berhasil diverifikasi.';
elseif($status==='refunded')$notice=$en?'Your refund has been verified.':'Pengembalian dana telah diverifikasi.';
elseif(!$enabled)$notice=$en?'Online payment is temporarily unavailable. Please contact support.':'Pembayaran online belum tersedia. Silakan hubungi bantuan.';
elseif(!$eligible)$notice=$en?'This booking cannot be paid online yet. Please contact the hotel team.':'Pesanan ini belum dapat dibayar online. Silakan hubungi tim hotel.';
elseif($status==='creating')$notice=$en?'Your previous payment request needs review. Contact support before retrying.':'Permintaan pembayaran sebelumnya perlu diperiksa. Hubungi bantuan sebelum mencoba ulang.';
elseif($rejected||($message&&$canStart))$notice=$en?'Payment has not started. If the problem continues, contact support with your booking reference.':'Pembayaran belum berhasil dimulai. Jika kendala berlanjut, hubungi bantuan dengan nomor pesanan Anda.';
elseif($canResume)$notice=$en?'Continue to iPaymu to choose a payment method and complete payment.':'Lanjutkan ke iPaymu untuk memilih metode dan menyelesaikan pembayaran.';
elseif($status==='pending')$notice=$en?'Waiting for payment verification. If funds were deducted, do not pay again.':'Menunggu verifikasi pembayaran. Jika saldo sudah terpotong, jangan membayar ulang.';
elseif(in_array($status,['failed','cancelled','expired'],true))$notice=$en?'Please contact support to continue this payment.':'Silakan hubungi bantuan untuk melanjutkan pembayaran ini.';
else $notice=$en?'Review your booking, accept the terms below, then continue to iPaymu.':'Periksa pesanan, setujui ketentuan di bawah, lalu lanjutkan ke iPaymu.';
?>
<p class="payment-status" role="status"><?= esc($notice) ?></p>
<?php if($canResume): ?>
<a class="nav-cta payment-action" href="<?= esc($checkoutUrl,'attr') ?>"><?= $en?'Pay with iPaymu':'Bayar dengan iPaymu' ?> ↗</a>
<?php elseif($canStart): ?>
<form class="information-payment" method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/start'),'attr') ?>">
<input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>">
<label class="payment-consent"><input type="checkbox" name="consent" value="yes" required> <?= $en?'I accept the':'Saya menyetujui' ?> <a href="<?= esc(base_url('terms'),'attr') ?>">Terms &amp; Conditions</a>, <a href="<?= esc(base_url('refund-policy'),'attr') ?>">Refund Policy</a> <?= $en?'and property booking terms.':'serta ketentuan properti.' ?></label>
<button class="nav-cta payment-action" type="submit" <?= !$enabled||!$eligible?'disabled aria-disabled="true"':'' ?>><?= $en?'Pay with iPaymu':'Bayar dengan iPaymu' ?> ↗</button>
</form>
<?php elseif($canRefresh): ?>
<form method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/refresh'),'attr') ?>">
<input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>">
<button class="nav-cta payment-action" type="submit"><?= $en?'Check payment status':'Periksa status pembayaran' ?></button>
</form>
<?php endif; ?>
<details class="payment-details"><summary><?= $en?'Payment details':'Rincian pembayaran' ?></summary>
<p><?= $en?'Booking status':'Status pesanan' ?>: <?= esc($bookingStatus??$booking['status']??'') ?></p>
<?php if($record): ?><p><?= $en?'Payment reference':'Referensi pembayaran' ?>: <?= esc($record['reference']) ?></p><?php endif; ?>
<?php if(!empty($record['providerFailure']['reason'])): ?><p><?= $en?'Support code':'Kode bantuan' ?>: <?= esc($record['providerFailure']['reason']) ?></p><?php endif; ?>
</details>
<p class="payment-help"><?= $en?'Need help?':'Butuh bantuan?' ?> <a href="<?= esc(base_url('contact'),'attr') ?>"><?= $en?'Contact HeyRoom':'Hubungi HeyRoom' ?></a></p>
</section><?php endforeach; ?>
</main><footer class="member-footer">© <?= date('Y') ?> HeyRoom</footer>
<?= $this->endSection() ?>
