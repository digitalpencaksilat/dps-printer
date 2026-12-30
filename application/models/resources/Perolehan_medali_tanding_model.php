<?php 
defined('BASEPATH') OR exit('No direct script access allowed');
                        
class Perolehan_medali_tanding_model extends MY_Model {
        protected $table;
        protected $primary_key; 
        protected $order_by;

        public function __construct()
        {
                parent::__construct();
                $this->table = 'perolehan_medali_tanding';
                $this->primary_key = 'perolehan_medali_tanding.id_perolehan_medali_tanding';
                $this->order_by = 'pendaftar.nama_pendaftar';
        }

        public function select(){
                return $this->db->join('peserta_tanding', 'peserta_tanding.id_peserta_tanding = perolehan_medali_tanding.id_peserta_tanding')
                                                ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_tanding.id_pendaftar')
                                                ->join('kontingen', 'kontingen.id_kontingen = pendaftar.id_kontingen')
                                                ->join('kompetisi_tanding' ,'kompetisi_tanding.id_kompetisi_tanding = peserta_tanding.id_kompetisi_tanding')
                                                ->join('kelas_tanding', 'kelas_tanding.id_kelas_tanding = kompetisi_tanding.id_kelas_tanding')
                                                ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = kelas_tanding.id_kategori_lomba')
                                                ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia');
        }

        public function get_pemenang_tanding_portal()
        {
                // EXPLICIT COLUMN SELECTION WITH NIK AND BIRTHDATE FOR PORTAL API
                return $this->db->select('
                        perolehan_medali_tanding.id_perolehan_medali_tanding,
                        perolehan_medali_tanding.jenis_medali,
                        peserta_tanding.id_peserta_tanding,
                        pendaftar.id_pendaftar AS dps_pendaftar_id,
                        pendaftar.nama_pendaftar,
                        pendaftar.nomor_induk_kependudukan AS nik,
                        pendaftar.tanggal_lahir,
                        pendaftar.jenis_kelamin,
                        kontingen.id_kontingen,
                        kontingen.nama_kontingen,
                        kompetisi_tanding.nomor_pool,
                        kelas_tanding.label,
                        kategori_lomba.id_kategori_lomba,
                        kategori_lomba.nama_kategori_lomba,
                        kategori_lomba.semua_dapat_medali,
                        kategori_usia.id_kategori_usia,
                        kategori_usia.jenis_kelamin,
                        kategori_usia.nama_kategori_usia,
                        pendaftar.nama_sekolah
                ')
                                                ->from($this->table)
                                                ->join('peserta_tanding', 'peserta_tanding.id_peserta_tanding = perolehan_medali_tanding.id_peserta_tanding')
                                                ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_tanding.id_pendaftar')
                                                ->join('kontingen', 'kontingen.id_kontingen = pendaftar.id_kontingen')
                                                ->join('kompetisi_tanding' ,'kompetisi_tanding.id_kompetisi_tanding = peserta_tanding.id_kompetisi_tanding')
                                                ->join('kelas_tanding', 'kelas_tanding.id_kelas_tanding = kompetisi_tanding.id_kelas_tanding')
                                                ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = kelas_tanding.id_kategori_lomba')
                                                ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                                                ->get()
                                                ->result();
        }

    public function get_prediksi_medali()
    {
        return $this->db->select("
                        sub.id_kom, 
                        sub.id_kt, 
                        sub.nama_kategori_lomba, 
                        sub.nama_kategori_usia, 
                        sub.jenis_kelamin, 
                        sub.semua_dapat_medali,

                        SUM(IF(sub.peserta_count >= 1, 1, 0)) as emas,
                        SUM(IF(sub.peserta_count >= 2, 1, 0)) as perak,
                        SUM(
                                IF(sub.peserta_count >= 3, 
                                        IF(sub.semua_dapat_medali = 1, 
                                                (sub.peserta_count - 2),  -- Adjusted subtraction for MySQL compatibility
                                                IF(sub.peserta_count >= 4, 2, 1)
                                        ), 
                                0)
                        ) as perunggu
                ")
        ->from("(SELECT 
                                        kt.id_kompetisi_tanding as id_kom,
                                        kl.id_kelas_tanding as id_kt,
                                        klb.nama_kategori_lomba,
                                        ku.nama_kategori_usia,
                                        ku.id_kategori_usia,
                                        ku.jenis_kelamin,
                                        klb.semua_dapat_medali,
                                        COUNT(pt.id_peserta_tanding) as peserta_count
                                 FROM kompetisi_tanding kt
                                 JOIN kelas_tanding kl ON kl.id_kelas_tanding = kt.id_kelas_tanding
                                 JOIN kategori_lomba klb ON klb.id_kategori_lomba = kl.id_kategori_lomba
                                 JOIN kategori_usia ku ON ku.id_kategori_usia = klb.id_kategori_usia
                                 LEFT JOIN peserta_tanding pt ON pt.id_kompetisi_tanding = kt.id_kompetisi_tanding
                                 GROUP BY kt.id_kompetisi_tanding
                                ) as sub")
        ->group_by('sub.id_kategori_usia')
        ->get()
        ->result();
     }

        public function get_prediksi_sertifikat()
        {
                $CI = &get_instance();
                $CI->load->model('resources/Pengaturan_jenis_sertifikat_model', 'Pengaturan_jenis_sertifikat_model');
                $override_jenis_sertifikat = $CI->Pengaturan_jenis_sertifikat_model->get_all();

                $data_pertandingan = $this->db->select("kompetisi_tanding.id_kompetisi_tanding, kompetisi_tanding.perhitungan_medali, kelas_tanding.juara_tiga_bersama, COUNT(peserta_tanding.id_peserta_tanding) AS jumlah_peserta, kategori_lomba.id_kategori_lomba, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.id_kategori_usia, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin")
                        ->from('peserta_tanding')
                        ->join('kompetisi_tanding', 'kompetisi_tanding.id_kompetisi_tanding = peserta_tanding.id_kompetisi_tanding', 'left')
                        ->join('kelas_tanding', 'kelas_tanding.id_kelas_tanding = kompetisi_tanding.id_kelas_tanding', 'left')
                        ->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = kelas_tanding.id_kategori_lomba', 'left')
                        ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia', 'left')
                        ->group_by('peserta_tanding.id_kompetisi_tanding')
                        ->get()
                        ->result();

                $rekap = [];

                foreach ($data_pertandingan as $pertandingan) {
                        $key = $pertandingan->id_kategori_lomba;
                        if (!isset($rekap[$key])) {
                                $jenis_sertifikat_override = isset($override_jenis_sertifikat[$key])
                                        && in_array($override_jenis_sertifikat[$key], ['prestasi', 'pemasalan'], true)
                                        ? $override_jenis_sertifikat[$key]
                                        : null;
                                $rekap[$key] = (object) [
                                        'id_kategori_lomba' => $pertandingan->id_kategori_lomba,
                                        'nama_kategori_lomba' => $pertandingan->nama_kategori_lomba ?? 'Belum dialokasikan',
                                        'id_kategori_usia' => $pertandingan->id_kategori_usia,
                                        'nama_kategori_usia' => $pertandingan->nama_kategori_usia ?? 'Belum dialokasikan',
                                        'jenis_kelamin' => $pertandingan->jenis_kelamin ?? '',
                                        'jenis_perlombaan' => $pertandingan->jenis_perlombaan ?? 'prestasi',
                                        'jenis_sertifikat' => $jenis_sertifikat_override,
                                        'jenis_sertifikat_efektif' => $jenis_sertifikat_override !== null
                                                ? $jenis_sertifikat_override
                                                : $pertandingan->jenis_perlombaan,
                                        'prestasi' => 0,
                                        'pemasalan' => 0,
                                        'penghargaan' => 0,
                                ];
                        }

                        $jumlah_peserta = (int) $pertandingan->jumlah_peserta;
                        $jumlah_pemenang = $key !== null && (int) $pertandingan->perhitungan_medali === 1
                                ? min($jumlah_peserta, (int) $pertandingan->juara_tiga_bersama === 1 ? 4 : 3)
                                : 0;
                        if ($rekap[$key]->jenis_sertifikat_efektif == 'prestasi') {
                                $rekap[$key]->prestasi += $jumlah_pemenang;
                        } else {
                                $rekap[$key]->pemasalan += $jumlah_pemenang;
                        }
                        $rekap[$key]->penghargaan += $jumlah_peserta - $jumlah_pemenang;
                }

                return array_values($rekap);
        }
}
