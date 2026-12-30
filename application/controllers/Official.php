<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Official extends MY_Controller
{
    public function __construct(){ parent::__construct(); $this->load->model('Printer_model'); }

    public function sertifikat($id_official,$mode=null)
    {
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        if(!$this->Printer_model->official_ready()) return $this->not_found();
        $official=$this->Printer_model->get_specific_official($id_official);
        if($official==null) return $this->not_found();

        $this->load->model('utilities/Print_layout_model');
        $this->Print_layout_model->apply_certificate();
        $this->load->library('Certificate_snapshot');
        try{
            $data=$this->certificate_snapshot->official_data($official,(array)$this->input->get());
        }catch(InvalidArgumentException $e){
            $this->session->set_flashdata(['status'=>false,'message'=>$e->getMessage()]);
            return redirect('sertifikat/official');
        }
        $data['title']=html_escape($data['title']);
        $data['main_view']=$mode==='pdf'?'print/manual_print':'print/pdf_print';
        $this->load->view('print/template',$data);
    }
}
