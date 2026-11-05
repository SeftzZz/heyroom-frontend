<?= $this->extend('layouts/main') ?>
<?= $this->section('head') ?>
<meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= esc(ucfirst($legalType)) ?> · HeyRoom</title>
<link rel="stylesheet" href="<?= esc(base_url('style.css'), 'attr') ?>">
<link rel="stylesheet" href="<?= esc(base_url('member.css'), 'attr') ?>">
<?= $this->endSection() ?>
<?= $this->section('content') ?>
<?= $this->include('partials/header_member') ?>
<main class="wrap section"><h1><?= esc(['privacy'=>'Kebijakan privasi','terms'=>'Syarat dan ketentuan','cancellation'=>'Kebijakan pembatalan'][$legalType]) ?></h1><article data-cms-legal="<?= esc($legalType, 'attr') ?>" style="max-width:900px;line-height:1.8"></article></main>
<?= $this->endSection() ?>
