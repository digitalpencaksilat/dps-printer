<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Certificate_snapshot
{
    private $ci;

    public function __construct()
    {
        $this->ci = get_instance();
    }

    /** The caller must authorize access before rendering or assigning a number. */
    public function render($jenis, $id, $background, $layout)
    {
        if (!in_array($jenis, ['tanding', 'seni', 'official'], true) ||
            (!is_int($id) && !is_string($id)) || !preg_match('/\A[1-9][0-9]*\z/', (string) $id) ||
            !is_string($background) || !preg_match('/\A[A-Za-z0-9_-][A-Za-z0-9_.-]*\.png\z/i', $background)) {
            throw new InvalidArgumentException('Invalid certificate snapshot input.');
        }
        $this->ci->load->model('utilities/Print_layout_model');
        if (!$this->ci->Print_layout_model->validate('certificate', $layout)) {
            throw new InvalidArgumentException('Invalid certificate layout.');
        }

        $qr_script = file_get_contents(FCPATH . 'assets/qrcode/js/qrcode.min.js');
        if (!$qr_script || stripos($qr_script, '</script') !== false) {
            throw new RuntimeException('Cannot load certificate QR renderer.');
        }
        if ($jenis === 'official') {
            $this->ci->load->model('Printer_model');
            $official = $this->ci->Printer_model->get_specific_official($id);
            if (!$official) {
                throw new OutOfBoundsException('Certificate participant not found.');
            }
            $data = $this->official_data($official);
        } else {
            $model = 'Peserta_' . $jenis . '_model';
            $this->ci->load->model('resources/' . $model);
            $participant = $this->ci->$model->find(['peserta_' . $jenis . '.id_peserta_' . $jenis => $id]);
            if (!$participant) {
                throw new OutOfBoundsException('Certificate participant not found.');
            }
            $data = $this->participant_data($jenis, $id, $participant);
        }
        $html = $this->ci->load->view('print/sertifikat/pages/snapshot', $data + compact('background', 'layout', 'qr_script'), true);
        return ['html' => $html, 'nama' => $data['nama'], 'kontingen' => $data['kontingen']];
    }

    public function participant_data($jenis, $id, $participant, array $overrides = [])
    {
        $medal_model = 'Perolehan_medali_' . $jenis . '_model';
        $this->ci->load->model('resources/' . $medal_model);
        $this->ci->load->model('Printer_model');
        $is_tanding = $jenis === 'tanding';
        $medal = $this->ci->$medal_model->find($is_tanding
            ? ['peserta_tanding.id_peserta_tanding' => $id]
            : ['kelompok_peserta_seni.id_kelompok_peserta_seni' => $participant->id_kelompok_peserta_seni]);

        $ranks = ['emas' => 'Juara I', 'perak' => 'Juara II', 'perunggu' => 'Juara III'];
        $rank = $ranks[$medal->jenis_medali ?? ''] ?? 'Peserta';
        $category = $rank . ' ' . $participant->nama_kategori_usia . ' ' . ucwords($participant->jenis_kelamin);
        if ($is_tanding) {
            $category .= ' Kelas ' . $participant->label;
            $path = 'bagan-tanding/' . $participant->id_kompetisi_tanding;
        } else {
            $category .= ' Seni ' . ucwords($participant->jenis_seni . ' ' . $participant->nama_seni);
            $path = (strtolower($participant->sistem_penampilan ?? 'battle') === 'pool' ? 'bagan-seni-pool/' : 'bagan-seni/')
                . $participant->id_kompetisi_seni;
        }

        $number = $this->override($overrides, 'nomor', $participant->nomor_sertifikat ?? null);
        if (!$number) {
            $generate = 'generate_nomor_sertifikat_' . $jenis . '_single';
            $number = $this->ci->Printer_model->$generate($id);
        }
        $this->ci->config->load('pendaftaran/profil_kejuaraan', true);
        $domain = $this->ci->get_setting('domain_hosting') ?: base_url();

        return [
            'nomor' => $number,
            'nama' => $this->override($overrides, 'nama', $participant->nama_pendaftar),
            'kategori' => $this->override($overrides, 'kategori', $category),
            'kontingen' => $this->override($overrides, 'kontingen', $participant->nama_kontingen),
            'sekolah' => $this->override($overrides, 'sekolah', $participant->nama_sekolah),
            'title' => ($is_tanding ? 'Sertifikat Tanding' : 'Sertifikat Seni') . ' - ' . $participant->nama_pendaftar,
            'qrcode_url' => rtrim($domain, '/') . '/hasil-kejuaraan/' . $path,
            'paper_size' => 'A4 landscape',
        ];
    }

    /** Sertifikat official: tulisan OFFICIAL menggantikan kategori, tanpa sekolah dan QR Code. */
    public function official_data($official, array $overrides = [])
    {
        $this->ci->load->model('Printer_model');
        $number = $this->override($overrides, 'nomor', $official->nomor_sertifikat ?? null);
        if (!$number) {
            $number = $this->ci->Printer_model->generate_nomor_sertifikat_official_single($official->id_official);
        }

        return [
            'nomor' => $number,
            'nama' => $this->override($overrides, 'nama', $official->nama_official),
            'kategori' => $this->override($overrides, 'kategori', 'OFFICIAL'),
            'kontingen' => $this->override($overrides, 'kontingen', $official->nama_kontingen),
            'sekolah' => $this->override($overrides, 'sekolah', ''),
            'title' => 'Sertifikat Official - ' . $official->nama_official,
            'qrcode_url' => '',
            'paper_size' => 'A4 landscape',
        ];
    }

    private function override(array $overrides, $field, $default)
    {
        $value = $overrides[$field] ?? null;
        return is_string($value) && $value ? $value : $default;
    }
}
