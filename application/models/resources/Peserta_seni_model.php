<?php
defined('BASEPATH') OR exit('No direct script access allowed');
class Peserta_seni_model extends MY_Model
{
    protected $table='peserta_seni';
    protected $primary_key='peserta_seni.id_peserta_seni';
    public function __construct(){ parent::__construct(); }
    public function select(){
        return $this->db->select('peserta_seni.*, pendaftar.nama_pendaftar, kontingen.nama_kontingen, kontingen.jenis_kontingen, pendaftar.nama_sekolah, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, sub_kategori_seni.jenis_seni, sub_kategori_seni.nama_seni, kompetisi_seni.nomor_pool, kompetisi_seni.id_kompetisi_seni, kelompok_peserta_seni.id_kelompok_peserta_seni, peserta_seni.status_sertifikat, peserta_seni.nomor_sertifikat, peserta_seni.id_peserta_seni')
                        ->select('sub_kategori_seni.sistem_penampilan')
                        ->join('pendaftar','pendaftar.id_pendaftar=peserta_seni.id_pendaftar')
                        ->join('kelompok_peserta_seni','kelompok_peserta_seni.id_kelompok_peserta_seni=peserta_seni.id_kelompok_peserta_seni')
                        ->join('kontingen','kontingen.id_kontingen=kelompok_peserta_seni.id_kontingen')
                        ->join('kompetisi_seni','kompetisi_seni.id_kompetisi_seni=kelompok_peserta_seni.id_kompetisi_seni')
                        ->join('sub_kategori_seni','sub_kategori_seni.id_sub_kategori_seni=kompetisi_seni.id_sub_kategori_seni')
                        ->join('kategori_lomba','kategori_lomba.id_kategori_lomba=sub_kategori_seni.id_kategori_lomba')
                        ->join('kategori_usia','kategori_usia.id_kategori_usia=kategori_lomba.id_kategori_usia');
    }
}
