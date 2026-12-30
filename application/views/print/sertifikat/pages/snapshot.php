<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<title><?= html_escape($title) ?></title>
<style><?= file_get_contents(FCPATH.'assets/vendor/css/bootstrap.min.css') ?></style>
<style>
    *{-webkit-print-color-adjust:exact !important; color-adjust:exact !important;}
    @page{ size: A4 landscape; margin:0; }
    body{ margin:0; }
</style>
<?php $this->load->view('print/sertifikat/styles/sertifikat') ?>
</head>
<body>
<div class="sertifikat" style="background-image:url('<?= html_escape($background) ?>')">
    <div class="row nomor"><div class="col-md-12"><h1><?= html_escape($nomor) ?></h1></div></div>
    <div class="row nama"><div class="col-md-12"><h1><?= html_escape($nama) ?></h1></div></div>
    <div class="row kategori"><div class="col-md-12"><h2><?= html_escape($kategori) ?></h2></div></div>
    <div class="row kontingen"><div class="col-md-12"><h3><?= html_escape($kontingen) ?></h3></div></div>
    <div class="row sekolah"><div class="col-md-12"><h3><?= html_escape($sekolah) ?></h3></div></div>
    <div class="row qrcode"><div class="col-md-12"><div id="qrcode-container"></div></div></div>
</div>
<script><?= $qr_script ?? '' ?></script>
<script>
    (function(){
        var url=<?= json_encode($qrcode_url ?? '', JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT) ?>;
        function ready(){ window.__printBatchReady=true; }
        if(!url){ ready(); return; }
        try{
            var box=document.getElementById("qrcode-container");
            new QRCode(box,{text:url,width:500,height:500,colorDark:"#000",colorLight:"#fff",correctLevel:QRCode.CorrectLevel.H});
            // Gambar QR diisi belakangan oleh pustaka, jadi tunggu sampai benar-benar termuat.
            (function wait(){
                var img=box.querySelector('img');
                if(img && img.getAttribute('src') && img.complete && img.naturalWidth){ ready(); return; }
                setTimeout(wait,50);
            })();
        }catch(e){ window.__printBatchError=String(e); }
    })();
</script>
</body>
</html>
