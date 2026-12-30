<?php $this->load->view('print/sertifikat/styles/sertifikat') ?>
<div class="sertifikat sheet padding-0mm" style="background-image:url('<?= base_url('uploads/sertifikat/sertifikat.png') ?>')">
    <div class="row nomor"><div class="col-md-12"><h1 id="nomor"><?= html_escape($nomor) ?></h1></div></div>
    <div class="row nama"><div class="col-md-12"><h1 id="nama"><?= html_escape($nama) ?></h1></div></div>
    <div class="row kategori"><div class="col-md-12"><h2 id="kategori"><?= html_escape($kategori) ?></h2></div></div>
    <div class="row kontingen"><div class="col-md-12"><h3 id="kontingen"><?= html_escape($kontingen) ?></h3></div></div>
    <div class="row sekolah"><div class="col-md-12"><h3 id="sekolah"><?= html_escape($sekolah) ?></h3></div></div>
    <div class="row qrcode"><div class="col-md-12"><div id="qrcode-container"></div></div></div>
</div>
<script>
    const certificateQrUrl = <?= json_encode($qrcode_url ?? '', JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?>;
    if(certificateQrUrl){
        new QRCode(document.getElementById("qrcode-container"),{text:certificateQrUrl,width:500,height:500,colorDark:"#000",colorLight:"#fff",correctLevel:QRCode.CorrectLevel.H});
    }
    setTimeout(()=>{ window.print(); },500);
    window.addEventListener('afterprint',()=>{ window.close(); });
</script>
