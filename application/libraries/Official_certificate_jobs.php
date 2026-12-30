<?php
defined('BASEPATH') or exit('No direct script access allowed');

require_once __DIR__ . '/Certificate_jobs.php';

/** Batch sertifikat official: riwayat terpisah, isi halaman memakai Certificate_jobs. */
class Official_certificate_jobs extends Certificate_jobs
{
    protected const KIND = 'sertifikat-official';
    protected const SUBJECT = 'official';

    public function participants()
    {
        $participants = [];
        if (!$this->ci->Printer_model->official_ready()) {
            return $participants;
        }
        foreach ($this->ci->Printer_model->get_all_official() as $row) {
            if (!$this->ci->Printer_model->official_name_valid($row->nama_official)) {
                continue;
            }
            $participants['official:' . $row->id_official] = [
                'id' => $row->id_official, 'jenis' => 'official', 'nama' => (string) $row->nama_official,
                'kontingen' => (string) $row->nama_kontingen,
            ];
        }
        return $participants;
    }
}
