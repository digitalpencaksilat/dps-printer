<?php $this->load->view('print/sertifikat/styles/sertifikat') ?>
<h3 class="text-center mt-3 mb-2">Preview Sertifikat</h3>
<div class="sertifikat sheet" style="background-image:url('<?= base_url('uploads/sertifikat/sertifikat.png') ?>'); margin:0 auto;">
    <div class="row nomor"><div class="col-md-12"><h1>0001/<?= html_escape($this->get_setting('nomor_sertifikat_suffix') ?? 'CONTOH') ?></h1></div></div>
    <div class="row nama"><div class="col-md-12"><h1>NAMA PESERTA CONTOH</h1></div></div>
    <div class="row kategori"><div class="col-md-12"><h2>JUARA I TANDING PUTRA USIA DINI Kelas A</h2></div></div>
    <div class="row kontingen"><div class="col-md-12"><h3>KONTINGEN CONTOH</h3></div></div>
    <div class="row sekolah"><div class="col-md-12"><h3>SEKOLAH CONTOH</h3></div></div>
    <div class="row qrcode"><div class="col-md-12"><div id="qrc" style="width:130px;height:130px;background:#eee;border:1px dashed #999;display:flex;align-items:center;justify-content:center;font-size:10px;">QR CODE</div></div></div>
</div>
<div class="text-center mt-4"><button onclick="window.print()" class="btn btn-danger rounded-pill px-4">Cetak Preview</button> <a href="<?= site_url('dashboard') ?>" class="btn btn-outline-secondary rounded-pill">Kembali</a></div>
