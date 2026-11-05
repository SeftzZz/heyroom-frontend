<!doctype html>
<html lang="id"><head>
<script>window.HeyContent=<?= json_encode($cms ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>;</script>
<script defer src="<?= esc(base_url('content.js?v=cms-20261105'), 'attr') ?>"></script>
<?= $this->renderSection('head') ?>
</head><body>
<?= $this->renderSection('content') ?>
</body></html>
