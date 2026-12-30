<?php

    defined('BASEPATH') OR exit('No direct script access allowed');

    class Printer_model extends CI_Model {

            
        public function get_peraih_medali_tanding(){
            return $this->db->select('perolehan_medali_tanding.*, pendaftar.id_pendaftar, pendaftar.nama_pendaftar, kontingen.nama_kontingen, pendaftar.nama_sekolah, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, kelas_tanding.label, kompetisi_tanding.nomor_pool, kompetisi_tanding.id_kompetisi_tanding, peserta_tanding.id_peserta_tanding, peserta_tanding.status_sertifikat, peserta_tanding.nomor_sertifikat')
                            ->join('peserta_tanding', 'peserta_tanding.id_peserta_tanding = perolehan_medali_tanding.id_peserta_tanding')
                            ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_tanding.id_pendaftar')
                            ->join('kontingen', 'kontingen.id_kontingen = pendaftar.id_kontingen')
                            ->join('kompetisi_tanding' ,'kompetisi_tanding.id_kompetisi_tanding = peserta_tanding.id_kompetisi_tanding')
                            ->join('kelas_tanding', 'kelas_tanding.id_kelas_tanding = kompetisi_tanding.id_kelas_tanding')
                            ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = kelas_tanding.id_kategori_lomba')
                            ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                            ->get('perolehan_medali_tanding')
                            ->result();
            
        }


        public function get_peraih_medali_seni(){
            return $this->db->select("perolehan_medali_seni.*, pendaftar.nama_pendaftar,
            kontingen.nama_kontingen, pendaftar.nama_sekolah, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, sub_kategori_seni.jenis_seni, sub_kategori_seni.nama_seni, kompetisi_seni.nomor_pool, kompetisi_seni.id_kompetisi_seni, kelompok_peserta_seni.id_kelompok_peserta_seni, peserta_seni.status_sertifikat, peserta_seni.id_peserta_seni, peserta_seni.nomor_sertifikat")
                            ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_seni.id_pendaftar')
                            ->join('kelompok_peserta_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = peserta_seni.id_kelompok_peserta_seni')
                            ->join('perolehan_medali_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = perolehan_medali_seni.id_kelompok_peserta_seni')
                            ->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
                            ->join('kompetisi_seni' ,'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
                            ->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
                            ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
                            ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                            ->get('peserta_seni')
                            ->result();
            
        }

        public function get_peserta_non_medali_tanding(){
            return $this->db->select('peserta_tanding.*, pendaftar.id_pendaftar, pendaftar.nama_pendaftar, kontingen.nama_kontingen, pendaftar.nama_sekolah, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, kelas_tanding.label, kompetisi_tanding.nomor_pool, kompetisi_tanding.id_kompetisi_tanding')
                            ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_tanding.id_pendaftar')
                            ->join('kontingen', 'kontingen.id_kontingen = pendaftar.id_kontingen')
                            ->join('kompetisi_tanding' ,'kompetisi_tanding.id_kompetisi_tanding = peserta_tanding.id_kompetisi_tanding')
                            ->join('kelas_tanding', 'kelas_tanding.id_kelas_tanding = kompetisi_tanding.id_kelas_tanding')
                            ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = kelas_tanding.id_kategori_lomba')
                            ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                            ->where('NOT EXISTS (SELECT 1 FROM perolehan_medali_tanding WHERE perolehan_medali_tanding.id_peserta_tanding = peserta_tanding.id_peserta_tanding)', null, false)
                            ->get('peserta_tanding')
                            ->result();
        }

        public function get_peserta_non_medali_seni(){
            return $this->db->select("peserta_seni.*, pendaftar.nama_pendaftar,
            kontingen.nama_kontingen, pendaftar.nama_sekolah, kategori_lomba.nama_kategori_lomba, kategori_lomba.jenis_perlombaan, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, sub_kategori_seni.jenis_seni, sub_kategori_seni.nama_seni, kompetisi_seni.nomor_pool, kompetisi_seni.id_kompetisi_seni, kelompok_peserta_seni.id_kelompok_peserta_seni")
                            ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_seni.id_pendaftar')
                            ->join('kelompok_peserta_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = peserta_seni.id_kelompok_peserta_seni')
                            ->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
                            ->join('kompetisi_seni' ,'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
                            ->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
                            ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
                            ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                            ->where('NOT EXISTS (SELECT 1 FROM perolehan_medali_seni WHERE perolehan_medali_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni)', null, false)
                            ->get('peserta_seni')
                            ->result();
        }
        
        public function get_all_official(){
            return $this->db->select('official.*, kontingen.nama_kontingen, kontingen.id_kontingen')->join('kontingen','kontingen.id_kontingen = official.id_kontingen')->get('official')->result();
        }
        
        public function get_specific_peraih_medali_tanding($id_peserta_tanding){
            return $this->db->select('perolehan_medali_tanding.id_perolehan_medali_tanding, perolehan_medali_tanding.jenis_medali, pendaftar.id_pendaftar, pendaftar.nama_pendaftar, kontingen.nama_kontingen, kategori_lomba.nama_kategori_lomba, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, kelas_tanding.label, kompetisi_tanding.nomor_pool, kompetisi_tanding.id_kompetisi_tanding, peserta_tanding.id_peserta_tanding, peserta_tanding.nomor_sertifikat')
                            ->join('peserta_tanding', 'peserta_tanding.id_peserta_tanding = perolehan_medali_tanding.id_peserta_tanding')
                            ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_tanding.id_pendaftar')
                            ->join('kontingen', 'kontingen.id_kontingen = pendaftar.id_kontingen')
                            ->join('kompetisi_tanding' ,'kompetisi_tanding.id_kompetisi_tanding = peserta_tanding.id_kompetisi_tanding')
                            ->join('kelas_tanding', 'kelas_tanding.id_kelas_tanding = kompetisi_tanding.id_kelas_tanding')
                            ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = kelas_tanding.id_kategori_lomba')
                            ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                            ->where('peserta_tanding.id_peserta_tanding', $id_peserta_tanding)
                            ->get('perolehan_medali_tanding')
                            ->row();
            
        }
    
        public function get_specific_peraih_medali_seni($id_peserta_seni){
            return $this->db->select('perolehan_medali_seni.id_perolehan_medali_seni , perolehan_medali_seni.jenis_medali, kelompok_peserta_seni.id_kelompok_peserta_seni, kontingen.nama_kontingen, kategori_lomba.nama_kategori_lomba, kategori_usia.nama_kategori_usia, kategori_usia.jenis_kelamin, sub_kategori_seni.jenis_seni, sub_kategori_seni.nama_seni, kompetisi_seni.nomor_pool, kompetisi_seni.id_kompetisi_seni, pendaftar.nama_pendaftar, peserta_seni.nomor_sertifikat')
                            ->join('pendaftar', 'pendaftar.id_pendaftar = peserta_seni.id_pendaftar')
                            ->join('kelompok_peserta_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = peserta_seni.id_kelompok_peserta_seni')
                            ->join('perolehan_medali_seni', 'kelompok_peserta_seni.id_kelompok_peserta_seni = perolehan_medali_seni.id_kelompok_peserta_seni')
                            ->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
                            ->join('kompetisi_seni' ,'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
                            ->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
                            ->join('kategori_lomba' ,'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
                            ->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
                            ->where('peserta_seni.id_peserta_seni', $id_peserta_seni)
                            ->get('peserta_seni')
                            ->row();
            
        }
        
        public function get_specific_official($id_official){
            return $this->db->where('id_official', $id_official)
                            ->join('kontingen','kontingen.id_kontingen = official.id_kontingen')
                            ->get('official')
                            ->row();
        }
        
        // ============================================================
        // SERTIFIKAT OFFICIAL (urutan nomor dan suffix sendiri)
        // ============================================================

        const SUFFIX_ATLET = 'nomor_sertifikat_suffix';
        const SUFFIX_OFFICIAL = 'nomor_sertifikat_official_suffix';

        /** False bila database/add_official_certificate.sql belum dijalankan. */
        public function official_ready()
        {
            return $this->db->field_exists('nomor_sertifikat', 'official')
                && $this->db->field_exists('status_sertifikat', 'official');
        }

        /** Nama tanpa huruf atau angka (misalnya "-") dianggap belum diisi. */
        public function official_name_valid($nama)
        {
            return preg_match('/[\p{L}\p{N}]/u', (string) $nama) === 1;
        }

        public function get_suffix_nomor($key)
        {
            $row = $this->db->get_where('site_builder_settings', ['setting' => $key])->row();
            return $row ? trim((string) $row->value) : '';
        }

        /** @return string|null Pesan penolakan, atau null bila suffix boleh disimpan. */
        public function cek_suffix_nomor($key, $suffix)
        {
            $lain = $this->get_suffix_nomor($key === self::SUFFIX_OFFICIAL ? self::SUFFIX_ATLET : self::SUFFIX_OFFICIAL);
            if ($suffix !== '' && strcasecmp($suffix, $lain) === 0) {
                return 'Suffix atlet dan official harus berbeda.';
            }
            // Kolom nomor_sertifikat varchar(50), sisakan 5 karakter untuk "0001/".
            if ($key === self::SUFFIX_OFFICIAL && strlen($suffix) > 45) {
                return 'Suffix official maksimal 45 karakter.';
            }
            return null;
        }

        /**
         * Nomor sertifikat untuk satu official. Nomor yang sudah ada dipakai lagi.
         * @throws InvalidArgumentException bila prasyaratnya belum terpenuhi
         */
        public function generate_nomor_sertifikat_official_single($id_official)
        {
            $suffix = $this->get_suffix_nomor(self::SUFFIX_OFFICIAL);
            // Kunci per database supaya dua permintaan tidak mengambil urutan yang sama.
            $lock = 'nomor_official_' . md5($this->db->database);
            if ((int) $this->db->query('SELECT GET_LOCK(?, 10) AS ok', [$lock])->row()->ok !== 1) {
                throw new RuntimeException('Cannot lock official certificate numbering');
            }
            try {
                $official = $this->db->select('nama_official, nomor_sertifikat')
                    ->where('id_official', $id_official)->get('official')->row();
                if (!$official) {
                    throw new InvalidArgumentException('Official tidak ditemukan.');
                }
                if ($official->nomor_sertifikat) {
                    return $official->nomor_sertifikat;
                }
                if (!$this->official_name_valid($official->nama_official)) {
                    throw new InvalidArgumentException('Nama official belum diisi.');
                }
                if ($suffix === '') {
                    throw new InvalidArgumentException('Isi Suffix Nomor Official di Dashboard terlebih dahulu.');
                }
                $urut = (int) $this->db->query("SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(nomor_sertifikat, '/', 1) AS UNSIGNED)), 0) + 1 AS urut FROM official")->row()->urut;
                $nomor = sprintf('%04d', $urut) . '/' . $suffix;
                $this->db->where('id_official', $id_official)->update('official', ['nomor_sertifikat' => $nomor]);
                return $nomor;
            } finally {
                $this->db->query('SELECT RELEASE_LOCK(?)', [$lock]);
            }
        }

        /** @return int Jumlah nomor baru, urut id_official. Nama yang belum diisi dilewati. */
        public function generate_bulk_nomor_sertifikat_official()
        {
            $rows = $this->db->select('id_official, nama_official')
                ->where('nomor_sertifikat IS NULL', null, false)
                ->order_by('id_official', 'ASC')->get('official')->result();
            $generated = 0;
            foreach ($rows as $row) {
                if ($this->official_name_valid($row->nama_official)) {
                    $this->generate_nomor_sertifikat_official_single($row->id_official);
                    $generated++;
                }
            }
            return $generated;
        }

        public function reset_nomor_sertifikat_official()
        {
            return $this->db->update('official', ['nomor_sertifikat' => null]);
        }

        /** Hanya official yang namanya sudah diisi, kecuali 'tanpa_nama'. */
        public function get_statistik_sertifikat_official()
        {
            $stat = ['total' => 0, 'bernomor' => 0, 'dicetak' => 0, 'tanpa_nama' => 0];
            foreach ($this->db->select('nama_official, nomor_sertifikat, status_sertifikat')->get('official')->result() as $row) {
                if (!$this->official_name_valid($row->nama_official)) {
                    $stat['tanpa_nama']++;
                    continue;
                }
                $stat['total']++;
                $stat['bernomor'] += $row->nomor_sertifikat ? 1 : 0;
                $stat['dicetak'] += $row->status_sertifikat === 'sudah_dicetak' ? 1 : 0;
            }
            return $stat;
        }

        public function ubah_status_sertifikat($jenis_peserta, $id_peserta, $status){
            $konfigurasi = [
                'tanding' => ['table' => 'peserta_tanding', 'primary_key' => 'id_peserta_tanding'],
                'seni' => ['table' => 'peserta_seni', 'primary_key' => 'id_peserta_seni'],
                'official' => ['table' => 'official', 'primary_key' => 'id_official'],
            ];

            if (!isset($konfigurasi[$jenis_peserta]) || !in_array($status, ['belum_dicetak', 'sudah_dicetak'], true)
                || ($jenis_peserta === 'official' && !$this->official_ready())) {
                return false;
            }

            $table = $konfigurasi[$jenis_peserta]['table'];
            $primary_key = $konfigurasi[$jenis_peserta]['primary_key'];
            $peserta = $this->db->select($primary_key)
                ->where($primary_key, $id_peserta)
                ->get($table)
                ->row();

            if ($peserta === null) {
                return false;
            }

            return $this->db->where($primary_key, $id_peserta)
                ->update($table, ['status_sertifikat' => $status]);
        }
        
        public function get_all_pemesanan_medali(){
            return $this->db->get('pemesanan_medali')->result();
            
        }

        public function submit_pemesanan_medali(){
            $nama_atlet = $this->input->post('nama_atlet');
            $jenis_medali = $this->input->post('jenis_medali');
            $nama_penerima = $this->input->post('nama_penerima');
            $alamat_penerima = $this->input->post('alamat_penerima');
            $nomor_telepon_penerima = $this->input->post('nomor_telepon_penerima');
            $metode_pembayaran = $this->input->post('metode_pembayaran');
            $keterangan = $this->input->post('keterangan');
            
            $data = array(
                "nama_atlet" => $nama_atlet,
                "jenis_medali" => $jenis_medali,
                "nama_penerima" => $nama_penerima,
                "alamat_penerima" => $alamat_penerima,
                "nomor_telepon_penerima" => $nomor_telepon_penerima,
                "metode_pembayaran" => $metode_pembayaran,
                "keterangan" => $keterangan,
            );

            $this->db->insert('pemesanan_medali', $data);
            
            if($this->db->affected_rows() > 0){
                return true;
            }else{
                return false;
            }	
        }

        // ============================================================
        // NOMOR SERTIFIKAT
        // ============================================================

        /**
         * Ambil nomor urut berikutnya dari gabungan peserta_tanding dan peserta_seni.
         * Menggunakan UNION ALL + MAX untuk counter global yang tidak bisa dobel.
         */
        public function get_next_nomor_urut()
        {
            $sql = "
                SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(nomor_sertifikat, '/', 1) AS UNSIGNED)), 0) + 1 AS next_urut
                FROM (
                    SELECT nomor_sertifikat FROM peserta_tanding WHERE nomor_sertifikat IS NOT NULL
                    UNION ALL
                    SELECT nomor_sertifikat FROM peserta_seni WHERE nomor_sertifikat IS NOT NULL
                ) AS combined
            ";
            $result = $this->db->query($sql)->row();
            return (int) $result->next_urut;
        }

        /**
         * Build string nomor sertifikat lengkap.
         * Contoh: "0001/HAKA/XI/2026"
         * @param int|null $nomor_urut Jika null, ambil otomatis dari DB.
         */
        public function generate_nomor_sertifikat($nomor_urut = null)
        {
            if ($nomor_urut === null) {
                $nomor_urut = $this->get_next_nomor_urut();
            }
            $suffix_row   = $this->db->get_where('site_builder_settings', ['setting' => 'nomor_sertifikat_suffix'])->row();
            $suffix_value = ($suffix_row && !empty($suffix_row->value)) ? $suffix_row->value : '';
            $nomor        = sprintf('%04d', $nomor_urut);
            return $suffix_value ? $nomor . '/' . $suffix_value : $nomor;
        }

        /**
         * Simpan nomor sertifikat ke peserta_tanding.
         */
        public function set_nomor_sertifikat_tanding($id_peserta_tanding, $nomor)
        {
            $this->db->where('id_peserta_tanding', $id_peserta_tanding)
                     ->update('peserta_tanding', ['nomor_sertifikat' => $nomor]);
            return $this->db->affected_rows() > 0;
        }

        /**
         * Simpan nomor sertifikat ke peserta_seni.
         */
        public function set_nomor_sertifikat_seni($id_peserta_seni, $nomor)
        {
            $this->db->where('id_peserta_seni', $id_peserta_seni)
                     ->update('peserta_seni', ['nomor_sertifikat' => $nomor]);
            return $this->db->affected_rows() > 0;
        }

        /**
         * Generate nomor sertifikat untuk SATU peserta tanding.
         * Jika sudah ada nomor, kembalikan yang lama (idempotent).
         * @return string Nomor sertifikat
         */
        public function generate_nomor_sertifikat_tanding_single($id_peserta_tanding)
        {
            $existing = $this->db->select('nomor_sertifikat')
                                 ->where('id_peserta_tanding', $id_peserta_tanding)
                                 ->get('peserta_tanding')->row();
            if ($existing && $existing->nomor_sertifikat) {
                return $existing->nomor_sertifikat;
            }
            $nomor = $this->generate_nomor_sertifikat();
            $this->set_nomor_sertifikat_tanding($id_peserta_tanding, $nomor);
            return $nomor;
        }

        /**
         * Generate nomor sertifikat untuk SATU peserta seni.
         * Jika sudah ada nomor, kembalikan yang lama (idempotent).
         * @return string Nomor sertifikat
         */
        public function generate_nomor_sertifikat_seni_single($id_peserta_seni)
        {
            $existing = $this->db->select('nomor_sertifikat')
                                 ->where('id_peserta_seni', $id_peserta_seni)
                                 ->get('peserta_seni')->row();
            if ($existing && $existing->nomor_sertifikat) {
                return $existing->nomor_sertifikat;
            }
            $nomor = $this->generate_nomor_sertifikat();
            $this->set_nomor_sertifikat_seni($id_peserta_seni, $nomor);
            return $nomor;
        }

        /**
         * Batch generate: assign nomor ke SEMUA peserta yang belum punya nomor.
         * Urutan berdasarkan ID ascending (Opsi A).
         * @return array ['generated' => N, 'skipped' => M]
         */
        public function generate_bulk_nomor_sertifikat()
        {
            $generated = 0;
            $skipped   = 0;

            // Peserta tanding tanpa nomor, urut by ID ASC
            $tanding_null = $this->db->select('id_peserta_tanding')
                                     ->where('nomor_sertifikat IS NULL', null, false)
                                     ->order_by('id_peserta_tanding', 'ASC')
                                     ->get('peserta_tanding')->result();

            foreach ($tanding_null as $row) {
                $nomor = $this->generate_nomor_sertifikat(); // counter naik tiap iterasi
                $ok    = $this->set_nomor_sertifikat_tanding($row->id_peserta_tanding, $nomor);
                $ok ? $generated++ : $skipped++;
            }

            // Peserta seni tanpa nomor, urut by ID ASC
            $seni_null = $this->db->select('id_peserta_seni')
                                  ->where('nomor_sertifikat IS NULL', null, false)
                                  ->order_by('id_peserta_seni', 'ASC')
                                  ->get('peserta_seni')->result();

            foreach ($seni_null as $row) {
                $nomor = $this->generate_nomor_sertifikat();
                $ok    = $this->set_nomor_sertifikat_seni($row->id_peserta_seni, $nomor);
                $ok ? $generated++ : $skipped++;
            }

            return ['generated' => $generated, 'skipped' => $skipped];
        }

        /**
         * Reset SEMUA nomor sertifikat — set NULL di kedua tabel.
         * Counter otomatis kembali ke 0001 karena MAX akan mengembalikan 0.
         */
        public function reset_semua_nomor_sertifikat()
        {
            $this->db->update('peserta_tanding', ['nomor_sertifikat' => null]);
            $this->db->update('peserta_seni',    ['nomor_sertifikat' => null]);
            return true;
        }

        /**
         * Statistik: hitung berapa peserta sudah & belum punya nomor sertifikat.
         * @return array ['total' => N, 'sudah' => N, 'belum' => N]
         */
        public function get_statistik_nomor_sertifikat()
        {
            $total_tanding = (int) $this->db->count_all('peserta_tanding');
            $sudah_tanding = (int) $this->db->where('nomor_sertifikat IS NOT NULL', null, false)->count_all_results('peserta_tanding');

            $total_seni    = (int) $this->db->count_all('peserta_seni');
            $sudah_seni    = (int) $this->db->where('nomor_sertifikat IS NOT NULL', null, false)->count_all_results('peserta_seni');

            return [
                'total'  => $total_tanding + $total_seni,
                'sudah'  => $sudah_tanding + $sudah_seni,
                'belum'  => ($total_tanding - $sudah_tanding) + ($total_seni - $sudah_seni),
            ];
        }

    }

/* End of file Printer_model.php */

?>
