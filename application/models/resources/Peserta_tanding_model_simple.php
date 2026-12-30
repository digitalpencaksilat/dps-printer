<?php
defined('BASEPATH') or exit('No direct script access allowed');
class Peserta_tanding_model_simple extends CI_Model
{
    public function find($where){
        // reused in Certificate_snapshot - must return object with fields needed
        $q = $this->db->select('peserta_tanding.*, pendaftar.nama_pendaftar, pendaftar.nama_sekolah, kontingen.nama_kontingen, kategori_lomba.nama_kategori_lomba, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, kelas_tanding.label, kompetisi_tanding.id_kompetisi_tanding, kompetisi_tanding.nomor_pool, peserta_tanding.nomor_sertifikat')
            ->join('pendaftar','pendaftar.id_pendaftar=peserta_tanding.id_pendaftar')
            ->join('kontingen','kontingen.id_kontingen=pendaftar.id_kontingen')
            ->join('kompetisi_tanding','kompetisi_tanding.id_kompetisi_tanding=peserta_tanding.id_kompetisi_tanding')
            ->join('kelas_tanding','kelas_tanding.id_kelas_tanding=kompetisi_tanding.id_kelas_tanding')
            ->join('kategori_lomba','kategori_lomba.id_kategori_lomba=kelas_tanding.id_kategori_lomba')
            ->join('kategori_usia','kategori_usia.id_kategori_usia=kategori_lomba.id_kategori_usia')
            ->where($where)->get('peserta_tanding')->row();
        return $q;
    }
}
