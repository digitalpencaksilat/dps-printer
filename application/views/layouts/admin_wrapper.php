<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$eventName = $this->config->item('event_name','pendaftaran/profil_kejuaraan');
if(!$eventName){
    $row = $this->db->get_where('site_builder_settings',['setting'=>'event_name'])->row();
    $eventName = $row ? $row->value : 'DPS Printer';
}
$eventLogo = null;
$this->config->load('pendaftaran/gambar_dan_juknis', TRUE, TRUE);
$logoCfg = $this->config->item('event_logo','pendaftaran/gambar_dan_juknis');
if(is_array($logoCfg) && isset($logoCfg['upload_path'],$logoCfg['file_name'])){
    $path = FCPATH . str_replace('./','',$logoCfg['upload_path']).$logoCfg['file_name'];
    if(is_file($path)){
        $eventLogo = base_url(str_replace('./','',$logoCfg['upload_path']).$logoCfg['file_name']);
    }
}
$main = isset($main_view) ? $this->load->view($main_view, isset($data)?$data:get_defined_vars(), TRUE) : '';
$extra = '';
if(isset($main_view) && strpos($main_view,'printer/')!==false){
    // allow inner views to set extra_js via output buffering? We'll load inner extra placeholder
}
$this->load->view('layouts/admin', [
    'title'=>$title ?? 'Printer Panel',
    'eventName'=>$eventName,
    'eventLogo'=>$eventLogo,
    'activeMenu'=>$activeMenu ?? ([
        'perolehan_medali/tanding' => 'perolehan_tanding',
        'perolehan_medali/seni' => 'perolehan_seni',
        'printer/cetak_tanding' => 'cetak_tanding',
        'printer/cetak_seni' => 'cetak_seni',
        'printer/pengaturan_tata_letak' => 'tata_letak',
        'printer/generate_sertifikat' => 'generate_sertifikat',
        'sptjm/daftar' => ($jenis ?? 'tanding') === 'tanding' ? 'sptjm_tanding' : 'sptjm_seni',
        'sptjm/settings' => 'sptjm_settings',
    ][$main_view ?? ''] ?? 'dashboard'),
    'content'=>$main,
    'extra_js'=>$extra_js ?? ''
]);
