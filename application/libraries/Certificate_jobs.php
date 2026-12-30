<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/Print_batch_jobs.php';

class Certificate_jobs extends Print_batch_jobs
{
    protected const KIND = 'sertifikat';
    protected const LABEL = 'Sertifikat';
    private const BACKGROUND = 'certificate-background.png';

    public function participants()
    {
        $participants = [];
        foreach (['tanding', 'seni'] as $jenis) {
            $idField = 'id_peserta_' . $jenis;
            foreach (['get_peraih_medali_', 'get_peserta_non_medali_'] as $prefix) {
                $method = $prefix . $jenis;
                foreach ($this->ci->Printer_model->$method() as $row) {
                    $id = $row->$idField;
                    $participants[$jenis . ':' . $id] = [
                        'id' => $id, 'jenis' => $jenis, 'nama' => (string) $row->nama_pendaftar,
                        'kontingen' => (string) $row->nama_kontingen,
                    ];
                }
            }
        }
        return $participants;
    }

    protected function prepare($staging)
    {
        $background = $this->read(FCPATH . 'uploads/sertifikat/sertifikat.png');
        if (!$background || substr($background, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw new InvalidArgumentException('Unggah latar belakang sertifikat PNG terlebih dahulu.');
        }
        $this->write($staging . '/' . self::BACKGROUND, $background);
        $this->ci->load->library('Certificate_snapshot');
        return $this->ci->Print_layout_model->snapshot('certificate')['config'];
    }

    protected function render($jenis, $id, $layout)
    {
        return $this->ci->certificate_snapshot->render($jenis, $id, self::BACKGROUND, $layout);
    }
}
