<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Config extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('utilities/Print_layout_model');
    }

    // route: simpan-tata-letak
    public function set()
    {
        if($this->session->userdata('level')!=='printer'){
            $this->session->set_flashdata(['status'=>false,'message'=>'Akses ditolak']);
            return $this->return_back();
        }
        $target_file = $this->input->post('target_file');
        if($target_file!=='print/sertifikat.php'){
            $this->session->set_flashdata(['status'=>false,'message'=>'Target file tidak valid']);
            return $this->return_back();
        }
        // token/revision check similar to dps
        $token = $this->input->post('certificate_layout_token');
        $session_token = $this->session->userdata('certificate_layout_token');
        $revision = $this->input->post('layout_revision');
        if(!is_string($token) || $token==='' || !is_string($session_token) || !hash_equals($session_token,$token) || !is_string($revision)){
            $this->session->set_flashdata(['status'=>false,'message'=>'Sesi tidak valid, muat ulang editor']);
            return $this->return_back();
        }
        $snapshot = $this->Print_layout_model->snapshot('certificate');
        $post = $this->input->post();
        $allowed_keys = array_merge(array_keys($snapshot['config']),['target_file','certificate_layout_token','layout_revision',$this->security->get_csrf_token_name()]);
        if(array_diff(array_keys($post),$allowed_keys)){
            $this->session->set_flashdata(['status'=>false,'message'=>'Field konfigurasi tidak valid']);
            return $this->return_back();
        }
        $result = $this->Print_layout_model->save('certificate', array_intersect_key($post,$snapshot['config']), $revision);
        $this->session->set_flashdata(['status'=>$result['status'],'message'=>$result['message']]);
        return $this->return_back();
    }
}
