<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc($content['title']['id']) ?> · HeyRoom</title>
<link rel="canonical" href="<?= esc(base_url($informationType==='refund'?'refund-policy':$informationType), 'attr') ?>">
<meta name="description" content="<?= esc($content['intro']['id'], 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('style.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('member.css'), 'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= $this->include('partials/header_member') ?>
<main class="wrap information-page" data-information-page="<?= esc($informationType, 'attr') ?>">
<?php foreach(['id','en'] as $language): ?>
<section data-page-lang="<?= $language ?>" lang="<?= $language ?>" <?= $language==='en'?'hidden':'' ?>>
<a class="information-back" href="<?= esc(base_url(), 'attr') ?>"><?= $language==='id'?'← Kembali ke beranda':'← Back to home' ?></a>
<p class="information-eyebrow">HEY!ROOM</p>
<h1><?= esc($content['title'][$language]) ?></h1>
<p class="information-intro"><?= esc($content['intro'][$language]) ?></p>
<?php if($informationType!=='contact'): ?>
<p class="information-updated"><?= $language==='id'?'Terakhir diperbarui':'Last updated' ?>: <?= esc($content['lastUpdated']) ?></p>
<div class="information-terms">
<?php foreach($content['sections'] as $section): ?>
<?php if($informationType==='faq'): ?><details class="information-faq"><summary><?= esc($section['title'][$language]) ?></summary><p><?= esc($section['body'][$language]) ?></p></details><?php else: ?><article><h2><?= esc($section['title'][$language]) ?></h2><p><?= esc($section['body'][$language]) ?></p></article><?php endif; ?>
<?php endforeach; ?>
</div>
<a class="information-support" href="<?= esc(base_url('contact'), 'attr') ?>"><?= $language==='id'?'Hubungi tim HeyRoom ↗':'Contact the HeyRoom team ↗' ?></a>
<?php else: ?>
<div class="information-contact">
<article><h2><?= $language==='id'?'Alamat':'Address' ?></h2><p><?= esc($content['address']) ?></p><p><?= $language==='id'?'Kode Pos':'Postal code' ?>: <?= esc($content['postalCode']) ?></p></article>
<article><h2><?= $language==='id'?'Hubungi tim kami':'Get in touch' ?></h2>
<dl><dt><?= $language==='id'?'Nomor HP':'Phone' ?></dt><dd><a href="tel:<?= esc(preg_replace('/[^+0-9]/','',$content['phone']), 'attr') ?>"><?= esc($content['phone']) ?></a></dd>
<dt>Email</dt><dd><a href="mailto:<?= esc($content['email'], 'attr') ?>"><?= esc($content['email']) ?></a></dd></dl>
<a class="information-support" href="https://wa.me/<?= esc(preg_replace('/[^0-9]/','',$content['whatsapp']), 'attr') ?>" target="_blank" rel="noopener noreferrer"><?= $language==='id'?'Hubungi melalui WhatsApp ↗':'Message us on WhatsApp ↗' ?></a>
</article>
</div>
<?php endif; ?>
</section>
<?php endforeach; ?>
</main>
<footer class="member-footer">© <?= date('Y') ?> Hey!Room</footer>
<?= $this->endSection() ?>

