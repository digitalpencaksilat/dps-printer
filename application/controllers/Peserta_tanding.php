<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Peserta_tanding extends MY_Controller
{
    public function __construct(){ parent::__construct(); $this->load->model('Printer_model'); }

    public function sertifikat($id_peserta_tanding,$mode=null)
    {
        $peserta=$this->Peserta_tanding_model->find(['peserta_tanding.id_peserta_tanding'=>$id_peserta_tanding]);
        if($peserta==null) return $this->not_found();
        if($this->session->userdata('level')!=='printer') return $this->access_denied();

        $this->load->model('utilities/Print_layout_model');
        $this->Print_layout_model->apply_certificate();
        $this->load->library('Certificate_snapshot');
        $overrides=(array)$this->input->get();
        $data=$this->certificate_snapshot->participant_data('tanding',$id_peserta_tanding,$peserta,$overrides);
        $data['title']=html_escape($data['title']);
        if($mode==='pdf'){
            $data['main_view']='print/manual_print';
        }else{
            $data['main_view']='print/pdf_print';
        }
        $this->load->view('print/template',$data);
    }
}
