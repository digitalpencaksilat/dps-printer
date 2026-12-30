<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/Print_batch_jobs.php';

class Sptjm_jobs extends Print_batch_jobs
{
    protected const KIND = 'sptjm';
    protected const LABEL = 'SPTJM';

    public function __construct()
    {
        parent::__construct();
        $this->ci->load->model('Sptjm_model', 'sptjm');
        $this->ci->load->library('Sptjm_letter');
    }

    /** Sumber yang sama dengan halaman daftar SPTJM. */
    public function participants()
    {
        $participants = [];
        foreach (['tanding', 'seni'] as $jenis) {
            $idField = 'id_peserta_' . $jenis;
            $this->ci->load->model('resources/Peserta_' . $jenis . '_model', 'batch_' . $jenis);
            foreach ($this->ci->{'batch_' . $jenis}->get() as $row) {
                $id = $row->$idField;
                $participants[$jenis . ':' . $id] = [
                    'id' => $id, 'jenis' => $jenis, 'nama' => (string) $row->nama_pendaftar,
                    'kontingen' => (string) $row->nama_kontingen,
                ];
            }
        }
        return $participants;
    }

    protected function prepare($staging)
    {
        if (!$this->ci->sptjm->ready()) {
            throw new InvalidArgumentException('Kolom SPTJM belum ada di database. Jalankan database/add_participant_sptjm.sql.');
        }
        $profile = $this->ci->sptjm->profile();
        foreach (['nama', 'jabatan', 'instansi', 'alamat', 'kota', 'tanggal'] as $key) {
            if ($profile[$key] === '') {
                throw new InvalidArgumentException('Lengkapi profil di Pengaturan SPTJM sebelum generate.');
            }
        }

        // Gambar disalin sekali lalu dirujuk relatif, karena worker hanya membaca isi folder job.
        $images = [];
        foreach ($this->ci->sptjm_letter->image_files($profile) as $field => $file) {
            $images[$field] = '';
            if ($file === '') continue;
            $contents = $this->read(FCPATH . 'uploads/sertifikat/' . $file);
            if ($contents === false) {
                throw new RuntimeException('Cannot read SPTJM image ' . $file);
            }
            $images[$field] = 'sptjm-' . $field . '.png';
            $this->write($staging . '/' . $images[$field], $contents);
        }
        return $images;
    }

    protected function render($jenis, $id, $images)
    {
        $data = $this->ci->sptjm_letter->data($jenis, $id);
        if (!$data) {
            throw new OutOfBoundsException('SPTJM participant not found.');
        }
        $data['image_urls'] = $images;
        $data['kop_url'] = $images['background'] === '' ? $images['kop'] : '';
        // Nomor lama dipakai ulang; status cetak tidak diubah.
        $data['nomor'] = $this->ci->sptjm->allocate($jenis, $id);
        $data['is_batch'] = true;

        return [
            'html' => $this->ci->load->view('sptjm/letter', $data, true),
            'nama' => (string) $data['entry']->nama_pendaftar,
            'kontingen' => (string) $data['entry']->nama_kontingen,
        ];
    }
}
