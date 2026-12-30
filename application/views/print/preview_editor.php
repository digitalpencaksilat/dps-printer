<?php $this->load->view('print/sertifikat/styles/sertifikat') ?>
<div class="sertifikat" id="sertifikat-canvas" style="background-image:url('<?= base_url('uploads/sertifikat/sertifikat.png') ?>')">
    <div class="row nomor editable-element" data-element="nomor"><span class="element-label">Nomor</span><div class="col-md-12"><h1 id="preview-nomor">0001/CONTOH</h1></div></div>
    <div class="row nama editable-element" data-element="nama"><span class="element-label">Nama</span><div class="col-md-12"><h1 id="preview-nama">NAMA PESERTA</h1></div></div>
    <div class="row kategori editable-element" data-element="kategori"><span class="element-label">Kategori</span><div class="col-md-12"><h2 id="preview-kategori">JUARA I TANDING</h2></div></div>
    <div class="row kontingen editable-element" data-element="kontingen"><span class="element-label">Kontingen</span><div class="col-md-12"><h3 id="preview-kontingen">KONTINGEN</h3></div></div>
    <div class="row sekolah editable-element" data-element="sekolah"><span class="element-label">Sekolah</span><div class="col-md-12"><h3 id="preview-sekolah">SEKOLAH</h3></div></div>
    <div class="row qrcode editable-element" data-element="qrcode"><span class="element-label">QR Code</span><div class="col-md-12"><div id="qrcode-container"></div></div></div>
</div>
<script>
    // dummy QR
    var el=document.getElementById('qrcode-container');
    if(el && window.QRCode){
        new QRCode(el,{text:"https://example.com",width:120,height:120,correctLevel:QRCode.CorrectLevel.H});
    }
</script>
<style>
    html, body { overflow: hidden; }
    .sertifikat { background-image: url('<?= base_url('uploads/sertifikat/sertifikat.png') ?>') !important; }
    .element-label { display:none; }
    #qrcode-container canvas, #qrcode-container img { width:100%; height:auto; }
    .layout-handle { position:absolute; z-index:2; touch-action:none; user-select:none; cursor:move; padding:0; border:1px dashed #c60000; background:transparent; }
    .layout-handle[aria-pressed="true"], .layout-handle:hover { z-index:3; border-style:solid; background:rgba(198,0,0,.08); }
    .layout-handle[data-locked] { cursor:not-allowed; }
</style>
