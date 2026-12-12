<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow">
<title>Pembayaran · HeyRoom</title>
<link rel="stylesheet" href="<?= esc(base_url('style.css'),'attr') ?>"><link rel="stylesheet" href="<?= esc(base_url('member.css'),'attr') ?>">
<style>
.payment-card{max-width:760px;padding:36px 24px 64px;min-height:70vh}
.payment-card>section{background:var(--surface,#fff);border:1px solid var(--line,#dfe5ec);border-radius:24px;padding:36px;box-shadow:0 12px 40px rgba(6,41,87,.05)}
.payment-card .information-back{margin-bottom:28px;font-size:14px}
.payment-card .information-eyebrow{font-size:11px;margin:0 0 12px}
.payment-card h1{font-size:clamp(28px,4vw,38px);margin:0 0 28px}
.payment-card h2{font-size:22px;margin:0 0 10px}
.payment-card h2+p{font-size:14px;line-height:1.9;color:var(--muted,#64748b);overflow-wrap:anywhere}
.payment-total{font-size:clamp(30px,5vw,40px);margin:24px 0 12px;letter-spacing:-.03em}
.payment-sandbox{display:inline-block;padding:7px 12px;background:var(--soft,#f4f6f8);border-radius:8px;font-size:12px;color:var(--muted,#64748b);margin:0 0 24px}
.payment-status{padding:16px 18px;background:var(--soft,#f4f6f8);border:1px solid var(--line,#dfe5ec);border-radius:12px;line-height:1.7;font-size:14px}
.payment-action{display:flex;justify-content:center;align-items:center;box-sizing:border-box;width:100%;max-width:none;min-height:54px;text-align:center;margin:24px 0 0;border-radius:12px;font-size:15px;font-weight:700;text-decoration:none!important;cursor:pointer}
.payment-action:disabled{opacity:.55;cursor:not-allowed}
.payment-details{margin:28px 0 20px;padding-top:20px;border-top:1px solid var(--line,#dfe5ec);font-size:13px;overflow-wrap:anywhere;line-height:1.8}
.payment-details summary{cursor:pointer;font-weight:600}
.payment-help{font-size:13px;margin-bottom:0}.payment-help a{text-decoration:underline;text-underline-offset:3px}
.payment-consent{display:flex!important;align-items:flex-start;gap:10px;line-height:1.8;font-size:13px}
.payment-consent input{flex:0 0 auto;width:18px;height:18px;margin:3px 0;accent-color:var(--navy,#062957)}
.payment-consent a{text-decoration:underline}
.payment-card .information-payment{padding:12px 0 0}
body.dark .payment-card>section{background:#102b4b;border-color:#284460}
@media(max-width:600px){.payment-card{padding:24px 16px 40px}.payment-card>section{padding:24px 20px;border-radius:18px}.payment-card h1{margin-bottom:24px}.payment-card .information-back{margin-bottom:24px}}

/* Keep the payment layout independent of shared page and navigation sizing. */
main.payment-card{width:100%;max-width:808px;margin-inline:auto;padding:clamp(20px,4vw,48px) clamp(16px,4vw,24px) 64px;box-sizing:border-box;min-width:0}
.payment-card *, .payment-card *::before, .payment-card *::after{box-sizing:border-box}
.payment-card>section{width:100%;min-width:0;padding:clamp(20px,5vw,40px)}
.payment-card>section[hidden]{display:none!important}
.payment-card .information-back{display:inline-flex;align-items:center;min-height:44px;margin-bottom:20px;line-height:1.5}
.payment-card h1{font-size:clamp(25px,5vw,38px);line-height:1.2;overflow-wrap:anywhere;text-wrap:balance}
.payment-card h2{font-size:clamp(20px,4vw,26px);line-height:1.35;overflow-wrap:anywhere}
.payment-card h2+p{line-height:1.8;word-break:normal;overflow-wrap:anywhere}
.payment-card .payment-total{font-size:clamp(28px,6vw,40px);line-height:1.25;overflow-wrap:anywhere}
.payment-card .payment-status{margin:20px 0;line-height:1.7;overflow-wrap:anywhere}
.payment-card form{display:block;width:100%;min-width:0;margin:0}
.payment-card .payment-consent{width:100%;padding:8px 0;gap:12px;text-align:left}
.payment-card .payment-consent span{flex:1;min-width:0;overflow-wrap:anywhere}
.payment-card .payment-consent input{appearance:auto;display:block;position:static;flex:0 0 20px;width:20px;height:20px;min-height:20px;margin:2px 0 0}
.payment-card .payment-action{display:flex;width:100%;max-width:100%;min-height:54px;height:auto;padding:15px 18px;margin-top:20px;white-space:normal;line-height:1.5;overflow-wrap:anywhere;border:0}
.payment-card .payment-action:focus-visible,.payment-card summary:focus-visible,.payment-card a:focus-visible{outline:3px solid #4d91e8;outline-offset:4px}
.payment-card .payment-details{margin-top:28px}
.payment-card .payment-details summary{min-height:44px;padding:10px 0;line-height:1.5}
.payment-card .payment-details p{overflow-wrap:anywhere}
.payment-card .payment-help{line-height:1.8}
@media(max-width:480px){
 main.payment-card{padding:16px 12px 32px;min-height:0}
 .payment-card>section{padding:24px 18px;border-radius:18px}
 .payment-card h1{margin-bottom:24px}
 .payment-card .payment-status{padding:14px}
 .payment-card .payment-consent{font-size:13px;line-height:1.8}
 .payment-card .payment-action{font-size:14px}
 .payment-card .payment-details{margin-top:24px}
}
@media(prefers-reduced-motion:reduce){.payment-card *{scroll-behavior:auto;transition:none}}

.payment-booking{margin:24px 0;padding:20px;border:1px solid var(--line,#dfe5ec);border-radius:16px;background:var(--soft,#f4f6f8)}
.payment-card .payment-booking h3{font-size:16px;margin:0 0 16px}
.payment-booking dl{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:16px;margin:0}
.payment-booking dl>div{min-width:0}
.payment-booking dt{font-size:12px;color:var(--muted,#64748b);margin-bottom:4px}
.payment-booking dd{margin:0;font-size:14px;line-height:1.6;overflow-wrap:anywhere}
.payment-room-list{list-style:none;padding:0;margin:18px 0 0;border-top:1px solid var(--line,#dfe5ec)}
.payment-room-list li{padding:12px 0;border-bottom:1px solid var(--line,#dfe5ec);font-size:14px;line-height:1.7;overflow-wrap:anywhere}
.payment-room-list small{display:block;color:var(--muted,#64748b);font-size:13px}
.payment-costs{margin-top:20px;padding-top:16px;border-top:1px solid var(--line,#dfe5ec)}
.payment-costs>div{display:flex;justify-content:space-between;gap:16px;font-size:14px;line-height:1.7;margin:8px 0}
.payment-costs strong{text-align:right;overflow-wrap:anywhere}
body.dark .payment-booking{background:#143353;border-color:#284460}
@media(max-width:380px){.payment-booking{padding:16px}.payment-booking dl{grid-template-columns:minmax(0,1fr)}}
.payment-card .payment-details-visible{margin:0 0 24px;padding:16px 18px;border:1px solid var(--line,#dfe5ec);border-radius:12px;background:var(--soft,#f4f6f8)}
.payment-card .payment-details-visible h3{margin:0 0 10px;font-size:16px;line-height:1.5}
.payment-card .payment-details-visible p{margin:6px 0}
</style>
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= $this->include('partials/header_member') ?>
<?php
$isDoku=($providerLabel??null)==='DOKU';
$status=$record['status']??'unpaid';
$rejected=\App\Libraries\PaymentStore::retryableRejection($record);
$canStart=$record===null||$rejected;
$canResume=!empty($checkoutUrl);
$paymentMethods = $isDoku && $canResume && is_array($record['paymentMethods'] ?? null)
    ? $record['paymentMethods']
    : [];
$paymentMethodLabels = [
    'VIRTUAL_ACCOUNT_DOKU' => 'Virtual Account',
    'CREDIT_CARD' => 'Credit Card',
    'ONLINE_TO_OFFLINE_ALFA' => 'Alfa Group',
    'ONLINE_TO_OFFLINE_INDOMARET' => 'Indomaret',
    'EMONEY_DOKU' => 'e-Wallet',
    'PEER_TO_PEER_AKULAKU' => 'Akulaku',
];
$canRefresh=$record&&(($isDoku&&in_array($status,['pending','creating'],true))||($status==='pending'&&!$canResume));
?>
<main class="wrap information-page payment-card" data-information-page="payment">
<?php foreach(['id','en'] as $l): $en=$l==='en'; ?>
<section data-page-lang="<?= $l ?>" lang="<?= $l ?>" <?= $en?'hidden':'' ?>>
<a class="information-back" href="<?= esc(base_url('member#bookings'),'attr') ?>"><?= $en?'← My bookings':'← Pemesanan saya' ?></a>
<p class="information-eyebrow">HEY!ROOM · ONLINE PAYMENT</p>
<h1><?= $en?'Complete payment':'Selesaikan pembayaran' ?></h1>
<div class="payment-details payment-details-visible"><h3><?= $en?'Payment details':'Rincian pembayaran' ?></h3>
<p><?= $en?'Booking status':'Status pesanan' ?>: <?= esc($bookingStatus??$booking['status']??'') ?></p>
<?php if($record): ?><p><?= $en?'Payment reference':'Referensi pembayaran' ?>: <?= esc($record['reference']) ?></p><?php endif; ?>
<?php if(!empty($record['providerFailure']['reason'])): ?><p><?= $en?'Support code':'Kode bantuan' ?>: <?= esc($record['providerFailure']['reason']) ?></p><?php endif; ?>
</div>
<h2><?= esc($booking['hotelName']) ?></h2>
<p><?= esc($booking['checkin']) ?> → <?= esc($booking['checkout']) ?><br><?= $en?'Booking':'Pemesanan' ?>: <?= esc($booking['id']) ?></p>
<?php
$stayNights=null;
try{
    $arrival=new \DateTimeImmutable((string)$booking['checkin']);
    $departure=new \DateTimeImmutable((string)$booking['checkout']);
    if($departure>$arrival)$stayNights=$arrival->diff($departure)->days;
}catch(\Exception $e){}
$bookingRooms=is_array($booking['rooms']??null)?$booking['rooms']:[];
?>
<div class="payment-booking">
<h3><?= $en?'Booking details':'Detail pemesanan' ?></h3>
<dl>
<div><dt><?= $en?'Hotel / Property':'Hotel / Properti' ?></dt><dd><?= esc($booking['hotelName']) ?></dd></div>
<div><dt><?= $en?'Booking number':'Nomor pemesanan' ?></dt><dd><?= esc($booking['id']) ?></dd></div>
<div><dt>Check-in</dt><dd><?= esc($booking['checkin']) ?></dd></div>
<div><dt>Check-out</dt><dd><?= esc($booking['checkout']) ?></dd></div>
<?php if($stayNights!==null): ?><div><dt><?= $en?'Length of stay':'Lama menginap' ?></dt><dd><?= esc($stayNights) ?> <?= $en?'night(s)':'malam' ?></dd></div><?php endif; ?>
<?php if(array_key_exists('breakfast',$booking)): ?><div><dt><?= $en?'Breakfast':'Sarapan' ?></dt><dd><?= $booking['breakfast']?($en?'Included':'Termasuk'):($en?'Not included':'Tidak termasuk') ?></dd></div><?php endif; ?>
<?php foreach(['name'=>['Nama pemesan','Booked by'],'email'=>['Email pemesan','Booking email'],'phone'=>['Telepon pemesan','Booking phone']] as $field=>$labels): ?>
<?php if(!empty($booking['contact'][$field])): ?><div><dt><?= esc($labels[$en?1:0]) ?></dt><dd><?= esc($booking['contact'][$field]) ?></dd></div><?php endif; ?>
<?php endforeach; ?>
</dl>
<?php if($bookingRooms): ?><ul class="payment-room-list">
<?php foreach($bookingRooms as $room): if(!is_array($room))continue; ?>
<li><strong><?= esc($room['name']??($en?'Room':'Kamar')) ?></strong><small>
<?php if(isset($room['quantity'])): ?><?= esc($room['quantity']) ?> <?= $en?'room(s)':'kamar' ?><?php endif; ?>
<?php if(isset($room['guests'])): ?> · <?= esc($room['guests']) ?> <?= $en?'guest(s)':'tamu' ?><?php endif; ?>
</small></li>
<?php endforeach; ?></ul><?php endif; ?>
<div class="payment-costs">
<?php if(isset($booking['subtotal'])&&is_numeric($booking['subtotal'])): ?><div><span>Subtotal</span><strong>Rp <?= number_format((float)$booking['subtotal'],0,',','.') ?></strong></div><?php endif; ?>
<?php if(isset($booking['discount'])&&is_numeric($booking['discount'])&&$booking['discount']>0): ?><div><span><?= $en?'Discount':'Diskon' ?></span><strong>− Rp <?= number_format((float)$booking['discount'],0,',','.') ?></strong></div><?php endif; ?>
<div><span><?= $en?'Booking total':'Total pemesanan' ?></span><strong>Rp <?= number_format($booking['total'],0,',','.') ?></strong></div>
</div>
</div>
<p class="payment-total"><strong>Rp <?= number_format($booking['total'],0,',','.') ?></strong></p>
<?php if(($record['mode']??$mode)==='sandbox'): ?><p class="payment-sandbox"><?= $en?'Sandbox mode · No real payment.':'Mode sandbox · Tidak ada pembayaran nyata.' ?></p><?php endif; ?>
<?php
if($status==='paid')$notice=$en?'Payment verified successfully.':'Pembayaran berhasil diverifikasi.';
elseif($status==='refunded')$notice=$en?'Your refund has been verified.':'Pengembalian dana telah diverifikasi.';
elseif(!$enabled)$notice=$en?'Online payment is temporarily unavailable. Please contact support.':'Pembayaran online belum tersedia. Silakan hubungi bantuan.';
elseif(!$eligible)$notice=$en?'This booking cannot be paid online yet. Please contact the hotel team.':'Pesanan ini belum dapat dibayar online. Silakan hubungi tim hotel.';
elseif($status==='creating')$notice=$en?'Your previous payment request needs review. Contact support before retrying.':'Permintaan pembayaran sebelumnya perlu diperiksa. Hubungi bantuan sebelum mencoba ulang.';
elseif($rejected||($message&&$canStart))$notice=$en?'Payment has not started. If the problem continues, contact support with your booking reference.':'Pembayaran belum berhasil dimulai. Jika kendala berlanjut, hubungi bantuan dengan nomor pesanan Anda.';
elseif($canResume)$notice=$en?'Continue to choose a payment method and complete your payment.':'Lanjutkan untuk memilih metode dan menyelesaikan pembayaran.';
elseif($status==='pending')$notice=$en?'Waiting for payment verification. If funds were deducted, do not pay again.':'Menunggu verifikasi pembayaran. Jika saldo sudah terpotong, jangan membayar ulang.';
elseif(in_array($status,['failed','cancelled','expired'],true))$notice=$en?'Please contact support to continue this payment.':'Silakan hubungi bantuan untuk melanjutkan pembayaran ini.';
else $notice=$en?'Review your booking, accept the terms below, then continue to online payment.':'Periksa pesanan, setujui ketentuan di bawah, lalu lanjutkan ke pembayaran online.';
?>
<p class="payment-status" role="status"><?= esc($notice) ?></p>
<?php if($canResume): ?>
<?php if($paymentMethods): ?>
<div class="payment-booking">
<h3><?= $en?'Available payment methods':'Metode pembayaran tersedia' ?></h3>
<ul class="payment-room-list">
<?php foreach($paymentMethods as $method): ?>
<li><?= esc($paymentMethodLabels[$method] ?? ucwords(strtolower(str_replace('_',' ',$method)))) ?></li>
<?php endforeach; ?>
</ul>
</div>
<?php endif; ?>
<a class="nav-cta payment-action" href="<?= esc($checkoutUrl,'attr') ?>">Online Payment ↗</a>
<?php elseif($canStart): ?>
<form class="information-payment" method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/start'),'attr') ?>">
<input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>">
<label class="payment-consent"><input type="checkbox" name="consent" value="yes" required><span> <?= $en?'I accept the':'Saya menyetujui' ?> <a href="<?= esc(base_url('terms'),'attr') ?>">Terms &amp; Conditions</a>, <a href="<?= esc(base_url('refund-policy'),'attr') ?>">Refund Policy</a> <?= $en?'and property booking terms.':'serta ketentuan properti.' ?></span></label>
<button class="nav-cta payment-action" type="submit" <?= !$enabled||!$eligible?'disabled aria-disabled="true"':'' ?>>Online Payment ↗</button>
</form>
<?php elseif($canRefresh): ?>
<form method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/refresh'),'attr') ?>">
<input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>">
<button class="nav-cta payment-action" type="submit"><?= $en?'Check payment status':'Periksa status pembayaran' ?></button>
</form>
<?php endif; ?>
<?php if($isDoku&&$canResume&&$canRefresh): ?><form method="post" action="<?= esc(base_url('payment/'.$booking['id'].'/refresh'),'attr') ?>"><input type="hidden" name="payment_csrf" value="<?= esc($paymentCsrf,'attr') ?>"><button class="button payment-check" type="submit"><?= $en?'Check payment status':'Periksa status pembayaran' ?></button></form><?php endif; ?>
<p class="payment-help"><?= $en?'Need help?':'Butuh bantuan?' ?> <a href="<?= esc(base_url('contact'),'attr') ?>"><?= $en?'Contact HeyRoom':'Hubungi HeyRoom' ?></a></p>
</section><?php endforeach; ?>
</main><footer class="member-footer">© <?= date('Y') ?> HeyRoom</footer>
<?= $this->endSection() ?>

