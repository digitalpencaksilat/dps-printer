<?php 
defined('BASEPATH') OR exit('No direct script access allowed');
                        
class Perolehan_medali_seni_model extends MY_Model {
        protected $table;
        protected $primary_key;
        
        public function __construct()
        {
                parent::__construct();
                $this->table = 'perolehan_medali_seni';
                $this->primary_key = 'perolehan_medali_seni.id_perolehan_medali_seni';
        }

        public function get_prediksi_medali()
        {
                return $this->db->select("
                        ku.id_kategori_usia,
                        ku.nama_kategori_usia,
                        ku.jenis_kelamin,
                        SUM(IF(COALESCE(kps.peserta_count, 0) >= 1, sks.jumlah_peserta, 0)) AS emas,
                        SUM(IF(COALESCE(kps.peserta_count, 0) >= 2, sks.jumlah_peserta, 0)) AS perak,
                        SUM(IF(
                                COALESCE(kps.peserta_count, 0) >= 3,
                                IF(
                                        kl.semua_dapat_medali = 1,
                                        COALESCE(sks.jumlah_peserta, 0) * (kps.peserta_count - 2),
                                        IF(
                                                kps.peserta_count >= 4,
                                                COALESCE(sks.jumlah_peserta, 0) * 2,
                                                COALESCE(sks.jumlah_peserta, 0)
                                        )
                                ),
                                0
                        )) AS perunggu
                ")
                        ->from('kompetisi_seni ks')
                        ->join('sub_kategori_seni sks', 'sks.id_sub_kategori_seni = ks.id_sub_kategori_seni')
                        ->join('kategori_lomba kl', 'kl.id_kategori_lomba = sks.id_kategori_lomba')
                        ->join('kategori_usia ku', 'ku.id_kategori_usia = kl.id_kategori_usia')
                        ->join("(SELECT id_kompetisi_seni, COUNT(*) AS peserta_count
                                FROM kelompok_peserta_seni
                                GROUP BY id_kompetisi_seni) kps", 'kps.id_kompetisi_seni = ks.id_kompetisi_seni', 'left')
                        ->group_by(['ku.id_kategori_usia', 'ku.nama_kategori_usia', 'ku.jenis_kelamin'])
                        ->get()
                        ->result();
        }

        public function get_prediksi_sertifikat()
        {
                $CI = &get_instance();
                $CI->load->model('resources/Pengaturan_jenis_sertifikat_model', 'Pengaturan_jenis_sertifikat_model');
                $override_jenis_sertifikat = $CI->Pengaturan_jenis_sertifikat_model->get_all();

                $rekap = [];

                $data_pool = $this->db->select("ks.id_kompetisi_seni, ks.perhitungan_medali, sks.sistem_penampilan, sks.juara_tiga_bersama, kps.id_kelompok_peserta_seni, ku.id_kategori_usia, ku.nama_kategori_usia, ku.jenis_kelamin, kl.id_kategori_lomba, kl.nama_kategori_lomba, kl.jenis_perlombaan, COUNT(ps.id_peserta_seni) AS jumlah_peserta")
                        ->from('peserta_seni ps')
                        ->join('kelompok_peserta_seni kps', 'kps.id_kelompok_peserta_seni = ps.id_kelompok_peserta_seni', 'left')
                        ->join('kompetisi_seni ks', 'ks.id_kompetisi_seni = kps.id_kompetisi_seni', 'left')
                        ->join('sub_kategori_seni sks', 'sks.id_sub_kategori_seni = ks.id_sub_kategori_seni', 'left')
                        ->join('kategori_lomba kl', 'kl.id_kategori_lomba = sks.id_kategori_lomba', 'left')
                        ->join('kategori_usia ku', 'ku.id_kategori_usia = kl.id_kategori_usia', 'left')
                        ->group_by('ps.id_kelompok_peserta_seni')
                        ->order_by('ks.id_kompetisi_seni')
                        ->order_by('kps.id_kelompok_peserta_seni')
                        ->get()
                        ->result();

                $kelompok_per_pool = [];
                foreach ($data_pool as $pool) {
                        $key = $pool->id_kategori_lomba;
                        $this->buat_rekap_sertifikat($rekap, $key, $pool, $override_jenis_sertifikat);
                        $jumlah_peserta = (int) $pool->jumlah_peserta;
                        $id_pool = $pool->id_kompetisi_seni;
                        $kelompok_per_pool[$id_pool] = ($kelompok_per_pool[$id_pool] ?? 0) + 1;
                        $batas = $pool->sistem_penampilan === 'battle' && (int) $pool->juara_tiga_bersama !== 1 ? 3 : 4;
                        // Before results exist, reserve winner certificates for the first registered groups.
                        $jumlah_sertifikat = $key !== null && (int) $pool->perhitungan_medali === 1
                                && $kelompok_per_pool[$id_pool] <= $batas ? $jumlah_peserta : 0;

                        if ($rekap[$key]->jenis_sertifikat_efektif == 'prestasi') {
                                $rekap[$key]->prestasi += $jumlah_sertifikat;
                        } else {
                                $rekap[$key]->pemasalan += $jumlah_sertifikat;
                        }

                        $rekap[$key]->penghargaan += $jumlah_peserta - $jumlah_sertifikat;
                }

                return array_values($rekap);
        }

        private function buat_rekap_sertifikat(&$rekap, $key, $data, $override_jenis_sertifikat = [])
        {
                if (isset($rekap[$key])) {
                        return;
                }

                $jenis_sertifikat_override = isset($override_jenis_sertifikat[$key])
                        && in_array($override_jenis_sertifikat[$key], ['prestasi', 'pemasalan'], true)
                        ? $override_jenis_sertifikat[$key]
                        : null;

                $rekap[$key] = (object) [
                        'id_kategori_lomba' => $data->id_kategori_lomba,
                        'nama_kategori_lomba' => $data->nama_kategori_lomba ?? 'Belum dialokasikan',
                        'id_kategori_usia' => $data->id_kategori_usia,
                        'nama_kategori_usia' => $data->nama_kategori_usia ?? 'Belum dialokasikan',
                        'jenis_kelamin' => $data->jenis_kelamin ?? '',
                        'jenis_perlombaan' => $data->jenis_perlombaan ?? 'prestasi',
                        'jenis_sertifikat' => $jenis_sertifikat_override,
                        'jenis_sertifikat_efektif' => $jenis_sertifikat_override !== null
                                ? $jenis_sertifikat_override
                                : $data->jenis_perlombaan,
                        'prestasi' => 0,
                        'pemasalan' => 0,
                        'penghargaan' => 0,
                ];
        }

        public function select()
        {
                return $this->db->select("*,
                                                        (SELECT DISTINCT GROUP_CONCAT(CONCAT_WS(' ',pendaftar.nama_pendaftar) SEPARATOR ',<br>')
                                                        FROM pendaftar JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
                                                        WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni) AS anggota_kelompok_peserta_seni,

                                                        (SELECT DISTINCT GROUP_CONCAT(CONCAT_WS(' ',pendaftar.nama_sekolah) SEPARATOR ',<br>')
                                                        FROM pendaftar JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
                                                        WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni LIMIT 1) AS nama_sekolah
                                                ")
                        ->join('kelompok_peserta_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = perolehan_medali_seni.id_kelompok_peserta_seni')
                        ->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
                        ->join('kompetisi_seni', 'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
                        ->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
                        ->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
                        ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia');
        }

        public function get_pemenang_seni_portal()
        {
                // EXPLICIT COLUMN SELECTION WITH NIK AND BIRTHDATE FOR PORTAL API
                return $this->db->select("
                        perolehan_medali_seni.id_perolehan_medali_seni,
                        perolehan_medali_seni.jenis_medali,
                        kelompok_peserta_seni.id_kelompok_peserta_seni,
                        (SELECT p.id_pendaftar FROM peserta_seni ps JOIN pendaftar p ON p.id_pendaftar = ps.id_pendaftar WHERE ps.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni ORDER BY p.id_pendaftar LIMIT 1) AS dps_pendaftar_id,
                        (SELECT p.nama_pendaftar FROM peserta_seni ps JOIN pendaftar p ON p.id_pendaftar = ps.id_pendaftar WHERE ps.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni ORDER BY p.id_pendaftar LIMIT 1) AS nama_pendaftar,
                        (SELECT p.nomor_induk_kependudukan FROM peserta_seni ps JOIN pendaftar p ON p.id_pendaftar = ps.id_pendaftar WHERE ps.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni ORDER BY p.id_pendaftar LIMIT 1) AS nik,
                        (SELECT p.tanggal_lahir FROM peserta_seni ps JOIN pendaftar p ON p.id_pendaftar = ps.id_pendaftar WHERE ps.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni ORDER BY p.id_pendaftar LIMIT 1) AS tanggal_lahir,
                        kontingen.id_kontingen,
                        kontingen.nama_kontingen,
                        kompetisi_seni.nomor_pool,
                        sub_kategori_seni.nama_seni,
                        sub_kategori_seni.jenis_seni,
                        kategori_lomba.nama_kategori_lomba,
                        kategori_usia.id_kategori_usia,
                        kategori_usia.jenis_kelamin,
                        kategori_usia.nama_kategori_usia,
                        
                        (SELECT DISTINCT GROUP_CONCAT(CONCAT_WS(' ',p.nama_pendaftar) SEPARATOR ',<br>')  
                        FROM pendaftar p JOIN peserta_seni ps on ps.id_pendaftar = p.id_pendaftar
                        WHERE ps.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
                        ORDER BY p.id_pendaftar LIMIT 10) as anggota_kelompok_peserta_seni,
                        
                        (SELECT GROUP_CONCAT(DISTINCT p.nama_sekolah ORDER BY p.nama_pendaftar SEPARATOR ', ')
                        FROM pendaftar p JOIN peserta_seni ps ON ps.id_pendaftar = p.id_pendaftar
                        WHERE ps.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
                          AND p.nama_sekolah IS NOT NULL
                          AND p.nama_sekolah != '') as sekolah_kelompok_peserta_seni
                ")
                        ->from($this->table)
                        ->join('kelompok_peserta_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = perolehan_medali_seni.id_kelompok_peserta_seni')
                        ->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
                        ->join('kompetisi_seni', 'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
                        ->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
                        ->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
                        ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                        ->get()
                        ->result();
        }

         public function get_kelompok_peserta_seni_pool_tanpa_medali(){
                 $all_kelompok_peserta_seni = $this->Kelompok_peserta_seni_model->get();
                 if(empty($all_kelompok_peserta_seni)) return [];
                 $all_kelompok_peserta_seni_ids = [];

                 foreach ($all_kelompok_peserta_seni as $key => $kelompok_peserta_seni) {
                         if($kelompok_peserta_seni->jenis_medali == null){
                                 $all_kelompok_peserta_seni_ids[] = $kelompok_peserta_seni->id_kelompok_peserta_seni;
                         }
                 }

                 if(count($all_kelompok_peserta_seni_ids) == 0) return [];

                 $data_penampilan_seni_tanpa_medali = $this->Penampilan_seni_model->get('
                         kelompok_peserta_seni.id_kelompok_peserta_seni IN ('.implode(',', $all_kelompok_peserta_seni_ids).')',
                         NULL,
                         'id_detail_jadwal_seni IS NOT NULL'

                 );

                 return $data_penampilan_seni_tanpa_medali;
         }
}
