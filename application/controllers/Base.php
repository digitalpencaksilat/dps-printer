<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Base extends CI_Controller
{
    public function __construct(){ parent::__construct(); }
    public function not_found()
    {
        $this->output->set_status_header(404);
        if($this->input->is_ajax_request()){
            $this->output->set_content_type('application/json')->set_output(json_encode(['status'=>false,'message'=>'Not found']));
            return;
        }
        $this->load->view('errors/html/error_404', ['heading'=>'404','message'=>'Halaman tidak ditemukan']);
    }
}
