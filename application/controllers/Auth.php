<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('User_admin_model');
        $this->load->library('user_agent');
    }

    public function index()
    {
        // if already logged printer, goto dashboard
        if($this->session->userdata('level')==='printer'){
            redirect('dashboard');
        }
        // load event name/logo from settings if available
        $eventName = $this->db->get_where('site_builder_settings',['setting'=>'event_name'])->row();
        $eventLogo = null;
        // try gambar_dan_juknis config
        $this->config->load('pendaftaran/gambar_dan_juknis', TRUE, TRUE);
        $logoCfg = $this->config->item('event_logo','pendaftaran/gambar_dan_juknis');
        if(is_array($logoCfg) && isset($logoCfg['upload_path'],$logoCfg['file_name'])){
            $logoPath = FCPATH . str_replace('./','',$logoCfg['upload_path']).$logoCfg['file_name'];
            if(is_file($logoPath)){
                $eventLogo = base_url(str_replace('./','',$logoCfg['upload_path']).$logoCfg['file_name']);
            }
        }

        $data = [
            'eventName' => $eventName ? $eventName->value : $this->config->item('event_name','pendaftaran/profil_kejuaraan'),
            'eventLogo' => $eventLogo
        ];
        $this->load->view('auth/login', $data);
    }

    public function login()
    {
        if($this->input->method(TRUE)!=='POST'){
            redirect('login');
        }
        $level = $this->User_admin_model->login();
        if($level===FALSE){
            $this->session->set_flashdata(['status'=>false,'message'=>'Username atau password salah']);
            redirect('login');
        }
        if($level!=='printer'){
            // only printer allowed in this standalone
            $this->session->sess_destroy();
            $this->session->set_flashdata(['status'=>false,'message'=>'Akses ditolak: aplikasi ini hanya untuk akun Printer']);
            redirect('login');
        }
        redirect('dashboard');
    }

    public function logout()
    {
        $this->session->sess_destroy();
        redirect('login');
    }
}
