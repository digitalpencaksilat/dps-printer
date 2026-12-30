<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Printer extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        if($this->session->userdata('level')!=='printer'){
            // allow only AJAX batch endpoints to return JSON 403
            $uri = uri_string();
            if(strpos($uri,'generate-sertifikat/proses')!==false || strpos($uri,'generate-sertifikat/status')!==false || strpos($uri,'generate-sertifikat/riwayat')!==false || strpos($uri,'generate-sertifikat/download')!==false){
                $this->output->set_status_header(403)->set_content_type('application/json')->set_output(json_encode(['ok'=>false,'message'=>'Akses ditolak']))->_display();
                exit;
            }
            // for other methods, redirect happens via _remap
        }
        $this->load->model('Printer_model');
        $this->load->library('user_agent');
        $this->load->model('utilities/Print_layout_model');
        // apply layout to CI config for print views
        try{
            $this->Print_layout_model->apply_certificate();
        }catch(Throwable $e){
            log_message('error','apply_certificate failed: '.$e->getMessage());
        }
    }

    public function _remap($method,$params=array())
    {
        if($this->session->userdata('level')=='printer'){
            if($method!=='' && $method[0]!=='_' && method_exists($this,$method) && (new ReflectionMethod($this,$method))->isPublic()){
                return call_user_func_array(array($this,$method),$params);
            }else{
                return $this->not_found();
            }
        }else{
            if(in_array(strtolower($method), ['create_certificate_job','certificate_job_status','download_certificate','certificate_batches'],true)){
                return $this->batch_json(['ok'=>false,'message'=>'Akses ditolak.'],403);
            }
            return $this->access_denied();
        }
    }

    public function index(){ redirect('dashboard'); }

    public function dashboard()
    {
        $data['title'] = 'Dashboard Printer';
        // statistik cetak
        $this->db->select('COUNT(*) as total, SUM(CASE WHEN status_sertifikat="sudah_dicetak" THEN 1 ELSE 0 END) as sudah');
        $tanding_stat = $this->db->get('peserta_tanding')->row();
        $this->db->select('COUNT(*) as total, SUM(CASE WHEN status_sertifikat="sudah_dicetak" THEN 1 ELSE 0 END) as sudah');
        $seni_stat = $this->db->get('peserta_seni')->row();

        $data['statistik'] = [
            'sudah_tanding' => (int)($tanding_stat->sudah ?? 0),
            'total_tanding' => (int)($tanding_stat->total ?? 0),
            'sudah_seni' => (int)($seni_stat->sudah ?? 0),
            'total_seni' => (int)($seni_stat->total ?? 0),
        ];

        // background
        $bgPath = FCPATH.'uploads/sertifikat/sertifikat.png';
        $data['hasBackground'] = is_file($bgPath);
        $data['backgroundUrl'] = $data['hasBackground'] ? base_url('uploads/sertifikat/sertifikat.png').'?v='.filemtime($bgPath) : '';

        // domain hosting
        $data['domainHosting'] = $this->get_setting('domain_hosting');

        // hide background
        $hide = $this->get_setting('hide_sertifikat_background');
        $data['hideBg'] = ($hide==='1' || $hide===1 || $hide==='true' || $hide===true) ? true : false;

        // suffix nomor
        $suffix = $this->get_setting('nomor_sertifikat_suffix');
        $data['suffix'] = is_string($suffix) ? $suffix : '';

        // statistik nomor
        $data['statNomor'] = $this->Printer_model->get_statistik_nomor_sertifikat();

        $data['sptjm_numbering'] = null;
        try {
            $this->load->model('Sptjm_model', 'sptjm_dashboard');
            if ($this->sptjm_dashboard->ready()) {
                $data['sptjm_numbering'] = [
                    'suffix' => $this->sptjm_dashboard->profile()['suffix'],
                    'stats' => $this->sptjm_dashboard->stats(),
                    'reset_enabled' => $this->sptjm_dashboard->reset_passcode() !== '',
                ];
            }
        } catch (Throwable $e) {
            log_message('error', 'Dashboard SPTJM: ' . $e->getMessage());
        }

        $data['main_view'] = 'printer/dashboard';
        return $this->return_view($data);
    }

    public function sertifikat_peserta_tanding()
    {
        $data['title'] = 'Sertifikat Peserta Tanding';
        $data['data_peserta_tanding'] = $this->Printer_model->get_peserta_non_medali_tanding();
        $data['main_view'] = 'printer/cetak_tanding';
        return $this->return_view($data);
    }

    public function sertifikat_peserta_seni()
    {
        $data['title'] = 'Sertifikat Peserta Seni';
        $data['data_peserta_seni'] = $this->Printer_model->get_peserta_non_medali_seni();
        $data['main_view'] = 'printer/cetak_seni';
        return $this->return_view($data);
    }

    public function ubah_status_sertifikat()
    {
        if($this->input->method(TRUE)!=='POST'){
            return $this->not_found();
        }
        $jenis = $this->input->post('jenis_peserta',TRUE);
        $id = (int)$this->input->post('id_peserta');
        $status = $this->input->post('status',TRUE);
        $kembali = $this->input->post('halaman_kembali',TRUE);
        $allow = [
            'peserta-tanding'=>'sertifikat/peserta-tanding',
            'peserta-seni'=>'sertifikat/peserta-seni',
            'juara-tanding'=>'perolehan-medali-tanding',
            'juara-seni'=>'perolehan-medali-seni',
        ];
        $ok = $id>0 && $this->Printer_model->ubah_status_sertifikat($jenis,$id,$status);
        $this->session->set_flashdata(['status'=>$ok,'message'=>$ok?'Status sertifikat berhasil diperbarui.':'Status sertifikat gagal diperbarui.']);
        redirect($allow[$kembali] ?? 'dashboard');
    }

    // ---- settings ---
    // ---- generate batch sertifikat ---
    public function generate_sertifikat()
    {
        if($this->input->method(true)!=='GET') return $this->not_found();
        $this->batch_page('Certificate_jobs', 'generate_sertifikat', [
            'title' => 'Generate Batch Sertifikat',
            'description' => 'Pilih peserta lalu generate sertifikat sekaligus dalam PDF dan ZIP.',
            'noun' => 'sertifikat',
            'base' => 'generate-sertifikat',
        ]);
    }

    public function create_certificate_job()
    {
        return $this->batch_create('Certificate_jobs');
    }

    public function certificate_job_status($id=null)
    {
        return $this->batch_status('Certificate_jobs', $id);
    }

    public function certificate_batches()
    {
        return $this->batch_history('Certificate_jobs');
    }

    public function download_certificate($id=null,$artifact=null)
    {
        return $this->batch_download('Certificate_jobs', $id, $artifact);
    }

    public function delete_certificate_batch($id=null)
    {
        return $this->batch_delete('Certificate_jobs', $id);
    }

    // Editor layout
    public function pengaturan_tata_letak_sertifikat()
    {
        $this->load->library('Config_form_library');
        $snapshot=$this->Print_layout_model->snapshot('certificate');
        $this->config->set_item('print/sertifikat',$snapshot['config']);
        $token=$this->session->userdata('certificate_layout_token');
        if(!is_string($token)||$token===''){
            $token=bin2hex(random_bytes(32));
            $this->session->set_userdata('certificate_layout_token',$token);
        }
        $data['certificate_layout_token']=$token;
        $data['layout_revision']=$snapshot['revision'];
        $data['title']='Tata Letak Sertifikat';
        $data['main_view']='printer/pengaturan_tata_letak';
        return $this->return_view($data);
    }

    public function preview_sertifikat()
    {
        $data['paper_size']='A4 landscape';
        $data['main_view']='print/preview';
        $this->load->view('print/template',$data);
    }

    public function preview_sertifikat_editor()
    {
        $data['paper_size']='A4 landscape';
        $data['main_view']='print/preview_editor';
        $this->load->view('print/template',$data);
    }

    public function upload_sertifikat()
    {
        if ($this->input->method(TRUE) !== 'POST') {
            show_error('Gunakan POST untuk mengunggah sertifikat.', 405);
        }

        $directory = FCPATH . 'uploads' . DIRECTORY_SEPARATOR . 'sertifikat';
        if (!is_dir($directory)) {
            @mkdir($directory, 0755, true);
        }
        clearstatcache(true, $directory);
        if (!is_dir($directory) || !is_writable($directory)) {
            $this->session->set_flashdata([
                'status' => false,
                'message' => 'Folder uploads/sertifikat tidak dapat ditulis oleh Apache. Beri akun Apache akses tulis ke folder tersebut (lihat README).',
            ]);
            redirect('dashboard');
        }

        $config['upload_path']=$directory;
        $config['allowed_types']='png';
        $config['max_size']='3000';
        $config['file_name']='sertifikat';
        $config['overwrite']=true;
        $this->load->library('upload',$config);
        if(!$this->upload->do_upload('sertifikat')){
            $this->session->set_flashdata(['status'=>false,'message'=>trim($this->upload->display_errors('', ''))]);
        }else{
            $this->session->set_flashdata(['status'=>true,'message'=>'Upload berhasil']);
        }
        redirect('dashboard');
    }

    // Simple settings
    public function update_domain_hosting()
    {
        $domain=$this->input->post('domain_hosting');
        $this->db->where('setting','domain_hosting');
        $exists = $this->db->count_all_results('site_builder_settings');
        if($exists>0){
            $this->db->where('setting','domain_hosting')->update('site_builder_settings',['value'=>$domain]);
        }else{
            $this->db->insert('site_builder_settings',['setting'=>'domain_hosting','value'=>$domain,'is_array'=>0]);
        }
        $this->session->set_flashdata(['status'=>true,'message'=>'Domain hosting disimpan']);
        redirect('dashboard');
    }

    public function update_hide_background()
    {
        $hide=$this->input->post('hide_sertifikat_background');
        $this->db->where('setting','hide_sertifikat_background');
        $exists=$this->db->count_all_results('site_builder_settings');
        if($exists>0){
            $this->db->where('setting','hide_sertifikat_background')->update('site_builder_settings',['value'=>$hide]);
        }else{
            $this->db->insert('site_builder_settings',['setting'=>'hide_sertifikat_background','value'=>$hide,'is_array'=>0]);
        }
        $this->session->set_flashdata(['status'=>true,'message'=>'Pengaturan background disimpan']);
        redirect('dashboard');
    }

    public function update_nomor_sertifikat_suffix()
    {
        $suffix=trim($this->input->post('nomor_sertifikat_suffix'));
        $this->db->where('setting','nomor_sertifikat_suffix');
        $exists=$this->db->count_all_results('site_builder_settings');
        if($exists>0){
            $this->db->where('setting','nomor_sertifikat_suffix')->update('site_builder_settings',['value'=>$suffix]);
        }else{
            $this->db->insert('site_builder_settings',['setting'=>'nomor_sertifikat_suffix','value'=>$suffix,'is_array'=>0]);
        }
        $this->session->set_flashdata(['status'=>true,'message'=>'Suffix nomor disimpan']);
        redirect('dashboard');
    }

    public function generate_nomor_sertifikat_ajax()
    {
        $jenis=$this->input->post('jenis');
        $id=(int)$this->input->post('id');
        if(!in_array($jenis,['tanding','seni'])||$id<=0){
            return $this->output->set_content_type('application/json')->set_output(json_encode(['status'=>false,'message'=>'Parameter tidak valid']));
        }
        $nomor = ($jenis==='tanding') ? $this->Printer_model->generate_nomor_sertifikat_tanding_single($id) : $this->Printer_model->generate_nomor_sertifikat_seni_single($id);
        $this->output->set_content_type('application/json')->set_output(json_encode(['status'=>true,'nomor'=>$nomor]));
    }

    public function generate_semua_nomor_sertifikat()
    {
        $result=$this->Printer_model->generate_bulk_nomor_sertifikat();
        $this->session->set_flashdata(['status'=>true,'message'=>"Berhasil generate {$result['generated']} nomor."]);
        redirect('dashboard');
    }

    public function reset_nomor_sertifikat()
    {
        $this->config->load('scoring/security', TRUE);
        $valid=$this->config->item('pass_code','scoring/security');
        $in=$this->input->post('pass_code');
        if($in!==$valid){
            $this->session->set_flashdata(['status'=>false,'message'=>'Passcode salah!']);
            redirect('dashboard');
            return;
        }
        $this->Printer_model->reset_semua_nomor_sertifikat();
        $this->session->set_flashdata(['status'=>true,'message'=>'Semua nomor direset.']);
        redirect('dashboard');
    }

    public function get_statistik_nomor_sertifikat_ajax()
    {
        $stat=$this->Printer_model->get_statistik_nomor_sertifikat();
        $this->output->set_content_type('application/json')->set_output(json_encode($stat));
    }
}
