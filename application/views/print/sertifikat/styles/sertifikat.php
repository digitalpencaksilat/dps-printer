<?php
$ci=get_instance();
$ci->load->model('utilities/Print_layout_model');
try{ $ci->Print_layout_model->apply_certificate(); }catch(Throwable $e){}
$hide = ($ci->get_setting('hide_sertifikat_background')==='1');
?>
<style>
    body{ margin:0mm; }
    .sertifikat{
        background-size:100% 100%; background-repeat:no-repeat; background-position:center center;
        position:relative; page-break-inside:avoid; width:297mm; height:210mm;
        <?php if($hide): ?>background-image:none !important;<?php endif; ?>
    }
    .sertifikat.hide-background{ background-image:none !important; }
    h1,h2,h3{ font-weight: <?= $this->config->item('font_weight','print/sertifikat') ?>; }
    .nomor,.nama,.kategori,.kontingen,.sekolah,.qrcode{ position:absolute; left:0; right:0; }
    .nomor{ inset: <?= $this->config->item('nomor_position','print/sertifikat') ?>; }
    .nomor h1{ margin:0; font-size: <?= $this->config->item('nomor_font_size','print/sertifikat') ?>; font-family: <?= $this->config->item('font_family','print/sertifikat') ?>; text-align: <?= $this->config->item('nomor_text_align','print/sertifikat') ?>; display: <?= $this->config->item('nomor_display','print/sertifikat') ?>; }
    .nama{ inset: <?= $this->config->item('nama_position','print/sertifikat') ?>; }
    .nama h1{ margin:0; font-size: <?= $this->config->item('nama_font_size','print/sertifikat') ?>; font-family: <?= $this->config->item('font_family','print/sertifikat') ?>; text-align: <?= $this->config->item('nama_text_align','print/sertifikat') ?>; display: <?= $this->config->item('nama_display','print/sertifikat') ?>; }
    .kategori{ inset: <?= $this->config->item('kategori_position','print/sertifikat') ?>; }
    .kategori h2{ font-family: <?= $this->config->item('font_family','print/sertifikat') ?>; font-size: <?= $this->config->item('kategori_font_size','print/sertifikat') ?>; text-align: <?= $this->config->item('kategori_text_align','print/sertifikat') ?>; display: <?= $this->config->item('kategori_display','print/sertifikat') ?>; margin:0; }
    .kontingen{ inset: <?= $this->config->item('kontingen_position','print/sertifikat') ?>; }
    .kontingen h3{ font-family: <?= $this->config->item('font_family','print/sertifikat') ?>; font-size: <?= $this->config->item('kontingen_font_size','print/sertifikat') ?>; text-align: <?= $this->config->item('kontingen_text_align','print/sertifikat') ?>; display: <?= $this->config->item('kontingen_display','print/sertifikat') ?>; margin:0; }
    .sekolah{ inset: <?= $this->config->item('sekolah_position','print/sertifikat') ?>; }
    .sekolah h3{ font-family: <?= $this->config->item('font_family','print/sertifikat') ?>; font-size: <?= $this->config->item('sekolah_font_size','print/sertifikat') ?>; text-align: <?= $this->config->item('sekolah_text_align','print/sertifikat') ?>; display: <?= $this->config->item('sekolah_display','print/sertifikat') ?>; margin:0; }
    .qrcode{ inset: <?= $this->config->item('qrcode_position','print/sertifikat') ?>; display: <?= $this->config->item('qrcode_display','print/sertifikat') ?>; width: <?= $this->config->item('qrcode_font_size','print/sertifikat') ?>; text-align: <?= $this->config->item('qrcode_text_align','print/sertifikat') ?>; }
    .qrcode img{ width:100%; height:auto; }
    <?php $els=['nomor','nama','kategori','kontingen','sekolah','qrcode']; foreach($els as $el): $align=$this->config->item($el.'_text_align','print/sertifikat'); $pos=$this->config->item($el.'_position','print/sertifikat'); if($align=='center' && strpos($pos,'auto')!==false): ?>.<?= $el ?>{ transform:translateX(-50%); white-space:nowrap; }<?php endif; endforeach; ?>
    @media print{ @page{ margin:0; } button{ display:none !important; } html,body{ height:99.999999%; margin:0; overflow:hidden; } }
</style>
