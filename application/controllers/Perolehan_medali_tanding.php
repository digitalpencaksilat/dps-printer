<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Perolehan_medali_tanding extends MY_Controller
{
    public function __construct(){ parent::__construct(); }

    public function index($id=null)
    {
        if($id!==null) return $this->not_found();
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        $data['title']='Sertifikat Pemenang Tanding';
        $data['data_peserta_tanding']=$this->Peserta_tanding_model->get();
        $data['data_perolehan_medali_tanding']=$this->Perolehan_medali_tanding_model->get();
        $data['main_view']='perolehan_medali/tanding';
        return $this->return_view($data);
    }

    public function create()
    {
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        $id_peserta=$this->input->post('id_peserta_tanding');
        $jenis=$this->input->post('jenis_medali');
        if(!in_array($jenis,['emas','perak','perunggu'],true)){
            $this->session->set_flashdata(['status'=>false,'message'=>'Jenis medali tidak valid']);
            redirect('perolehan-medali-tanding');
        }
        if($this->Perolehan_medali_tanding_model->find(['perolehan_medali_tanding.id_peserta_tanding'=>$id_peserta])==NULL){
            $id = $this->Perolehan_medali_tanding_model->create(['id_peserta_tanding'=>$id_peserta,'jenis_medali'=>$jenis]);
            $this->session->set_flashdata(['status'=>($id!==false),'message'=>$id!==false?'Berhasil input medali':'Gagal input medali']);
        }else{
            $this->session->set_flashdata(['status'=>false,'message'=>'Peserta sudah memiliki medali']);
        }
        redirect('perolehan-medali-tanding');
    }

    public function delete($id)
    {
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        $row=$this->Perolehan_medali_tanding_model->find($id);
        if($row===null) return $this->not_found();
        $this->Perolehan_medali_tanding_model->delete($id);
        $this->session->set_flashdata(['status'=>true,'message'=>'Berhasil hapus medali']);
        redirect('perolehan-medali-tanding');
    }
}
