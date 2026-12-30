<?php
defined('BASEPATH') OR exit('No direct script access allowed');
$route['default_controller'] = 'auth';
$route['sptjm/pengaturan'] = 'sptjm/settings';
$route['sptjm/preview']['get'] = 'sptjm/preview';
foreach (['profil', 'suffix', 'bulk', 'reset'] as $action) {
    $route['sptjm/' . $action] = 'sptjm/' . $action;
}
$route['sptjm/hapus/(kop|background|ttd|cap)'] = 'sptjm/hapus/$1';
foreach (['surat', 'cetak', 'nomor', 'status'] as $action) {
    $route['sptjm/' . $action . '/(tanding|seni)/(:num)'] = 'sptjm/' . $action . '/$1/$2';
}
$route['sptjm/peserta-tanding'] = 'sptjm/daftar/tanding';
$route['sptjm/peserta-seni'] = 'sptjm/daftar/seni';
$route['sertifikat-pemenang-tanding'] = 'perolehan_medali_tanding/index';
$route['sertifikat-pemenang-seni'] = 'perolehan_medali_seni/index';
$route['perolehan-medali-tanding'] = 'perolehan_medali_tanding/index';
$route['perolehan-medali-tanding/create'] = 'perolehan_medali_tanding/create';
$route['perolehan-medali-tanding/delete/(:num)'] = 'perolehan_medali_tanding/delete/$1';
$route['perolehan-medali-seni'] = 'perolehan_medali_seni/index';
$route['perolehan-medali-seni/create'] = 'perolehan_medali_seni/create';
$route['perolehan-medali-seni/delete/(:num)'] = 'perolehan_medali_seni/delete/$1';
$route['404_override'] = 'base/not_found';
$route['translate_uri_dashes'] = TRUE;
$route['login'] = 'auth/index';
$route['login/process'] = 'auth/login';
$route['logout'] = 'auth/logout';
$route['dashboard'] = 'printer/dashboard';
$route['sertifikat/peserta-tanding'] = 'printer/sertifikat_peserta_tanding';
$route['sertifikat/peserta-seni'] = 'printer/sertifikat_peserta_seni';
$route['sertifikat/ubah-status'] = 'printer/ubah_status_sertifikat';
$route['peserta-tanding/sertifikat/(:num)'] = 'peserta_tanding/sertifikat/$1';
$route['peserta-tanding/sertifikat/(:num)/(:any)'] = 'peserta_tanding/sertifikat/$1/$2';
$route['peserta-seni/sertifikat/(:num)'] = 'peserta_seni/sertifikat/$1';
$route['peserta-seni/sertifikat/(:num)/(:any)'] = 'peserta_seni/sertifikat/$1/$2';
$route['pengaturan-tata-letak'] = 'printer/pengaturan_tata_letak_sertifikat';
$route['preview-sertifikat'] = 'printer/preview_sertifikat';
$route['preview-sertifikat-editor'] = 'printer/preview_sertifikat_editor';
$route['simpan-tata-letak'] = 'config/set';
$route['upload-sertifikat'] = 'printer/upload_sertifikat';
$route['update-domain-hosting'] = 'printer/update_domain_hosting';
$route['update-hide-background'] = 'printer/update_hide_background';
$route['update-nomor-sertifikat-suffix'] = 'printer/update_nomor_sertifikat_suffix';
$route['generate-nomor-sertifikat'] = 'printer/generate_nomor_sertifikat_ajax';
$route['statistik-nomor-sertifikat'] = 'printer/get_statistik_nomor_sertifikat_ajax';
$route['generate-semua-nomor-sertifikat'] = 'printer/generate_semua_nomor_sertifikat';
$route['reset-nomor-sertifikat'] = 'printer/reset_nomor_sertifikat';
$route['generate-sertifikat'] = 'printer/generate_sertifikat';
$route['generate-sertifikat/proses'] = 'printer/create_certificate_job';
$route['generate-sertifikat/status/(:any)'] = 'printer/certificate_job_status/$1';
$route['generate-sertifikat/riwayat'] = 'printer/certificate_batches';
$route['generate-sertifikat/download/(:any)/(:any)'] = 'printer/download_certificate/$1/$2';
$route['generate-sertifikat/download/(:any)'] = 'printer/download_certificate/$1/zip';
$route['hasil-kejuaraan/bagan-tanding/(:num)'] = 'base/not_found';
$route['hasil-kejuaraan/bagan-seni/(:num)'] = 'base/not_found';
$route['hasil-kejuaraan/bagan-seni-pool/(:num)'] = 'base/not_found';
