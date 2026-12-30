<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Resources_model extends CI_Model
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('resources/Peserta_tanding_model','Peserta_tanding_model');
        $this->load->model('resources/Peserta_seni_model','Peserta_seni_model');
        $this->load->model('resources/Perolehan_medali_tanding_model','Perolehan_medali_tanding_model');
        $this->load->model('resources/Perolehan_medali_seni_model','Perolehan_medali_seni_model');
        $this->load->model('resources/Kelompok_peserta_seni_model','Kelompok_peserta_seni_model');
    }
}
