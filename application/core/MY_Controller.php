<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->CI =& get_instance();
        // load only needed pendaftaran configs
        $this->config->load('pendaftaran/profil_kejuaraan', TRUE);
        $this->config->load('pendaftaran/gambar_dan_juknis', TRUE);
        // bahasa
        if ($this->session->userdata('default_language') == NULL) {
            $lang_file = APPPATH . "language".DIRECTORY_SEPARATOR . $this->config->item('default_language', 'pendaftaran/bahasa') . "/system_lang.php";
            if (!file_exists($lang_file)) {
                // fallback: if no lang folder in this standalone, skip
                if (is_dir(APPPATH.'language/english')) {
                    $this->lang->load('system', 'english');
                }
            } else {
                $this->lang->load('system', $this->config->item('default_language', 'pendaftaran/bahasa'));
            }
        } else {
            $this->lang->load('system', $this->session->userdata('default_language'));
        }
    }

    public function not_found()
    {
        $this->output->set_status_header(404);
        if ($this->input->is_ajax_request()) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status'=>false,'message'=>'Not found']));
            return;
        }
        $data['title'] = '404 - Not Found';
        $this->load->view('errors/html/error_404', ['heading'=>'404','message'=>'Halaman tidak ditemukan']);
    }

    public function access_denied()
    {
        redirect('login');
    }

    public function return_view($data)
    {
        // semua role printer masuk ke satu template
        $this->load->view('layouts/admin_wrapper', $data);
    }

    public function return_back()
    {
        $this->load->library('user_agent');
        $url = $this->agent->referrer();
        if (!$url) $url = site_url('dashboard');
        redirect($url);
    }

    public function send_output($data)
    {
        if ($this->input->is_ajax_request()) {
            $this->output->set_content_type('application/json')->set_output(json_encode($data));
        }
    }

    public function get_setting($key, $config_file = 'pendaftaran/profil_kejuaraan')
    {
        if ($config_file === 'pendaftaran/gambar_dan_juknis') {
            $fallback = $this->config->item($key, $config_file);
            if (is_array($fallback) && isset($fallback['file_name']) && isset($fallback['upload_path'])) {
                return base_url(str_replace('./','',$fallback['upload_path']).$fallback['file_name']);
            }
            return $fallback;
        }
        $setting = $this->db->get_where('site_builder_settings', ['setting'=>$key])->row();
        if ($setting && ($setting->value !== NULL && $setting->value !== '')) {
            if ($setting->is_array == 1) {
                $val = json_decode($setting->value, true);
                if (isset($val['data'])) return $val['data'];
                return $val;
            }
            return $setting->value;
        }
        $fallback = $this->config->item($key, $config_file);
        if (is_array($fallback) && isset($fallback['file_name']) && isset($fallback['upload_path'])) {
            return base_url(str_replace('./','',$fallback['upload_path']).$fallback['file_name']);
        }
        return $fallback;
    }
}
