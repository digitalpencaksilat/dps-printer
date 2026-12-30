<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Perolehan_medali_seni extends MY_Controller
{
    public function __construct(){ parent::__construct(); }

    public function index($id=null)
    {
        if($id!==null) return $this->not_found();
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        $data['title']='Sertifikat Pemenang Seni';
        $data['data_kelompok_peserta_seni']=$this->Kelompok_peserta_seni_model->get();
        $data['data_peserta_seni']=$this->Peserta_seni_model->get();
        $data['data_perolehan_medali_seni']=$this->Perolehan_medali_seni_model->get();
        $status_kelompok=[];
        foreach($data['data_peserta_seni'] as $p){
            $idk=$p->id_kelompok_peserta_seni;
            $data['anggota_kelompok'][$idk][] = $p;
            if(!isset($status_kelompok[$idk])) $status_kelompok[$idk]=['total'=>0,'sudah_dicetak'=>0];
            $status_kelompok[$idk]['total']++;
            if($p->status_sertifikat==='sudah_dicetak') $status_kelompok[$idk]['sudah_dicetak']++;
        }
        $data['status_sertifikat_kelompok']=$status_kelompok;
        $data['main_view']='perolehan_medali/seni';
        return $this->return_view($data);
    }

    public function create()
    {
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        $id_kel=$this->input->post('id_kelompok_peserta_seni');
        $jenis=$this->input->post('jenis_medali');
        if(!in_array($jenis,['emas','perak','perunggu'],true)){
            $this->session->set_flashdata(['status'=>false,'message'=>'Jenis medali tidak valid']);
            redirect('perolehan-medali-seni');
        }
        if($this->Perolehan_medali_seni_model->find(['perolehan_medali_seni.id_kelompok_peserta_seni'=>$id_kel])==NULL){
            $id=$this->Perolehan_medali_seni_model->create(['id_kelompok_peserta_seni'=>$id_kel,'jenis_medali'=>$jenis]);
            $this->session->set_flashdata(['status'=>($id!==false),'message'=>$id!==false?'Berhasil input medali':'Gagal input']);
        }else{
            $this->session->set_flashdata(['status'=>false,'message'=>'Kelompok sudah memiliki medali']);
        }
        redirect('perolehan-medali-seni');
    }

    public function delete($id)
    {
        if($this->session->userdata('level')!=='printer') return $this->access_denied();
        $row=$this->Perolehan_medali_seni_model->find($id);
        if($row===null) return $this->not_found();
        $this->Perolehan_medali_seni_model->delete($id);
        $this->session->set_flashdata(['status'=>true,'message'=>'Berhasil hapus medali']);
        redirect('perolehan-medali-seni');
    }
}
