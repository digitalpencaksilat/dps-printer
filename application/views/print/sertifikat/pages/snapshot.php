<?php $this->load->view('print/sertifikat/styles/sertifikat') ?>
<div class="sertifikat" style="background-image:url('data:image/png;base64,<?= base64_encode(file_get_contents(FCPATH.'uploads/sertifikat/sertifikat.png')) ?>')">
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
        if(url){
            new QRCode(document.getElementById("qrcode-container"),{text:url,width:500,height:500,colorDark:"#000",colorLight:"#fff",correctLevel:QRCode.CorrectLevel.H});
        }
    })();
</script>
