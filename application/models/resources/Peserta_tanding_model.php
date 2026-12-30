<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Peserta_tanding_model extends MY_Model
{
    protected $table='peserta_tanding';
    protected $primary_key='peserta_tanding.id_peserta_tanding';
    protected $order_by='pendaftar.nama_pendaftar';
    public function __construct(){ parent::__construct(); }
    public function select(){
        return $this->db->select('peserta_tanding.*, pendaftar.id_pendaftar, pendaftar.nama_pendaftar, kontingen.nama_kontingen, kontingen.id_kontingen, pendaftar.nama_sekolah, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, kelas_tanding.label, kompetisi_tanding.nomor_pool, kompetisi_tanding.id_kompetisi_tanding, peserta_tanding.status_sertifikat, peserta_tanding.nomor_sertifikat')
                        ->join('pendaftar','pendaftar.id_pendaftar=peserta_tanding.id_pendaftar')
                        ->join('kontingen','kontingen.id_kontingen=pendaftar.id_kontingen')
                        ->join('kompetisi_tanding','kompetisi_tanding.id_kompetisi_tanding=peserta_tanding.id_kompetisi_tanding')
                        ->join('kelas_tanding','kelas_tanding.id_kelas_tanding=kompetisi_tanding.id_kelas_tanding')
                        ->join('kategori_lomba','kategori_lomba.id_kategori_lomba=kelas_tanding.id_kategori_lomba')
                        ->join('kategori_usia','kategori_usia.id_kategori_usia=kategori_lomba.id_kategori_usia');
    }
    // for compatibility with older code expecting get with args works via MY_Model
}
