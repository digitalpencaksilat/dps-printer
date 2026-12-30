<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Peserta_seni extends MY_Controller
{
    public function __construct(){ parent::__construct(); $this->load->model('Printer_model'); }

    public function sertifikat($id_peserta_seni,$mode=null)
    {
        $peserta=$this->Peserta_seni_model->find(['peserta_seni.id_peserta_seni'=>$id_peserta_seni]);
        if($peserta==null) return $this->not_found();
        if($this->session->userdata('level')!=='printer') return $this->access_denied();

        $this->load->model('utilities/Print_layout_model');
        $this->Print_layout_model->apply_certificate();
        $this->load->library('Certificate_snapshot');
        $overrides=(array)$this->input->get();
        $data=$this->certificate_snapshot->participant_data('seni',$id_peserta_seni,$peserta,$overrides);
        $data['title']=html_escape($data['title']);
        if($mode==='pdf'){
            $data['main_view']='print/manual_print';
        }else{
            $data['main_view']='print/pdf_print';
        }
        $this->load->view('print/template',$data);
    }
}
