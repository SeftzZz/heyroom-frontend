<!doctype html>
<html lang="id"><head>
<script>window.HeyBaseUrl=<?= json_encode(base_url(), JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;window.HeyContent=<?= json_encode($cms ?? [], JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE) ?>;</script>
<script defer src="<?= esc(base_url('report-rates.js?v=report-20261129'), 'attr') ?>"></script>
<script defer src="<?= esc(base_url('content.js?v=hide-destinations-20261130'), 'attr') ?>"></script>
<?= $this->renderSection('head') ?>
<?php
$analyticsId=trim((string)($cms['site-settings']['analytics']['googleAnalyticsId']??''));
?>
<?php if(preg_match('/^G-[A-Z0-9]+$/D',$analyticsId)): ?>
<script async src="https://www.googletagmanager.com/gtag/js?id=<?= esc($analyticsId,'attr') ?>"></script>
<script>
window.dataLayer=window.dataLayer||[];
function gtag(){dataLayer.push(arguments);}
gtag('js',new Date());
(function(){
    // Strip query strings and booking references from Analytics page metadata.
    const path=location.pathname.replace(/\/payment\/[^/]+/g,'/payment/booking');
    let referrer='';
    try{if(document.referrer)referrer=new URL(document.referrer).origin+'/';}catch(e){}
    gtag('config',<?= json_encode($analyticsId,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>,{
        page_location:location.origin+path,
        page_referrer:referrer
    });
})();
</script>
<?php endif; ?>

<link rel="stylesheet" href="<?= esc(base_url('information.css?v=ipaymu-20261110'), 'attr') ?>">
</head><body>
<?= $this->renderSection('content') ?>
</body></html>




