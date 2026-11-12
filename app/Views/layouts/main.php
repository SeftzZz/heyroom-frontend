<!doctype html>
<html lang="id"><head>
<script>window.HeyBaseUrl=<?= json_encode(base_url(), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;window.HeyContent=<?= json_encode($cms ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>;</script>
<script defer src="<?= esc(base_url('content.js?v=payment-layout-20261112'), 'attr') ?>"></script>
<?= $this->renderSection('head') ?>
<link rel="stylesheet" href="<?= esc(base_url('information.css?v=ipaymu-20261110'), 'attr') ?>">
</head><body>
<?= $this->renderSection('content') ?>
</body></html>


