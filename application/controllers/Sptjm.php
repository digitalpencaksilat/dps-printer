<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class Sptjm extends MY_Controller
{
    private const TABLES = ['tanding' => 'peserta_tanding', 'seni' => 'peserta_seni'];
    private const IMAGE_FIELDS = ['kop', 'background', 'ttd', 'cap'];
    private const REMOVE_FLAGS = ['hapus_kop', 'hapus_background', 'hapus_ttd', 'hapus_cap'];

    public function __construct()
    {
        parent::__construct();
        if ($this->session->userdata('level') !== 'printer') redirect('login');
        $this->load->model('Sptjm_model', 'sptjm');
        $this->output->set_header('Cache-Control: private, no-store');
    }

    public function settings()
    {
        $ready = $this->sptjm->ready();
        $profile = $this->sptjm->profile();
        $images = $this->imageUrls($profile);
        $this->return_view([
            'title' => 'Pengaturan SPTJM', 'main_view' => 'sptjm/settings',
            'ready' => $ready, 'profile' => $profile, 'stats' => $ready ? $this->sptjm->stats() : [],
            'kop_url' => $images['kop'], 'image_urls' => $images, 'is_preview' => false,
            'event_name' => $this->eventName(),
            'layout_fields' => Sptjm_model::LAYOUT, 'reset_enabled' => $this->sptjm->reset_passcode() !== '',
        ]);
    }

    public function profil()
    {
        $this->postOnly();
        $this->action('sptjm/pengaturan', function () {
            $profile = $this->sptjm->profile();
            foreach (['nama', 'jabatan', 'instansi', 'alamat', 'kota', 'tanggal', 'suffix'] as $key) {
                $value = $this->input->post($key);
                if (!is_string($value) || strlen($value) > ($key === 'alamat' ? 2000 : 255)) {
                    throw new InvalidArgumentException('Isian profil tidak valid.');
                }
                $profile[$key] = trim($value);
            }
            if (!preg_match('~\A[A-Za-z0-9][A-Za-z0-9/_ .-]{0,44}\z~', $profile['suffix'])) {
                throw new InvalidArgumentException('Suffix wajib diisi, maksimal 45 karakter.');
            }
            foreach (Sptjm_model::TEXTS as $field => [$label, $max]) {
                $value = $this->input->post($field);
                if ($value === null) continue;
                if (!is_string($value) || mb_strlen($value, 'UTF-8') > $max) {
                    throw new InvalidArgumentException($label . ' maksimal ' . $max . ' karakter.');
                }
                $profile[$field] = $value;
            }
            // Penanda ini membedakan "semua poin dihapus" dari form tanpa editor poin.
            if ($this->input->post('poin_dikirim') === '1') {
                $points = $this->input->post('poin') ?? [];
                if (!is_array($points) || count($points) > Sptjm_model::MAX_POINTS) {
                    throw new InvalidArgumentException('Poin pernyataan maksimal ' . Sptjm_model::MAX_POINTS . '.');
                }
                foreach ($points as $point) {
                    if (!is_string($point) || mb_strlen($point, 'UTF-8') > Sptjm_model::MAX_POINT_LENGTH) {
                        throw new InvalidArgumentException('Setiap poin maksimal ' . Sptjm_model::MAX_POINT_LENGTH . ' karakter.');
                    }
                }
                $profile['poin'] = array_values($points);
            }
            foreach (Sptjm_model::LAYOUT as $field => $bounds) {
                $value = $this->input->post($field);
                if ($value !== null) $profile[$field] = $value;
            }

            $old = [];
            foreach (self::IMAGE_FIELDS as $field) {
                if (is_string($profile[$field]) && $profile[$field] !== '') {
                    $old[$field] = $profile[$field];
                }
            }
            $new = [];
            $toDelete = [];
            $directory = FCPATH . 'uploads/sertifikat';
            try {
                foreach (self::IMAGE_FIELDS as $field) {
                    $removeFlag = 'hapus_' . $field;
                    $remove = $this->input->post($removeFlag) === '1';
                    if ($remove) {
                        if (isset($old[$field])) {
                            $toDelete[$field] = $old[$field];
                        }
                        $profile[$field] = '';
                        continue;
                    }
                    if (($_FILES[$field]['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
                    if (isset($old[$field])) {
                        $toDelete[$field] = $old[$field];
                    }

                    $this->load->library('upload');
                    $this->upload->initialize([
                        'upload_path' => $directory, 'allowed_types' => 'png', 'max_size' => 3000,
                        'file_name' => 'sptjm-' . $field . '-' . bin2hex(random_bytes(12)) . '.png',
                    ]);
                    if (!$this->upload->do_upload($field)) {
                        throw new InvalidArgumentException(strip_tags($this->upload->display_errors('', '')));
                    }
                    $new[] = $profile[$field] = $this->upload->data('file_name');
                }
                if (!$this->sptjm->save_profile($profile)) {
                    throw new RuntimeException('Cannot save SPTJM profile');
                }
                foreach ($toDelete as $file) {
                    if (!preg_match('/\Asptjm-(?:kop|background|ttd|cap)-[a-f0-9]{24}\.png\z/', $file)) continue;
                    @unlink($directory . '/' . $file);
                }
            } catch (Throwable $e) {
                foreach ($new as $file) @unlink($directory . '/' . $file);
                throw $e;
            }
            return 'Profil SPTJM disimpan.';
        });
    }

    public function surat($jenis, $id)
    {
        $data = $this->letterData($jenis, $id);
        $this->return_view($data + ['title' => 'Siapkan SPTJM', 'main_view' => 'sptjm/review']);
    }

    public function hapus($field = null)
    {
        $this->postOnly();
        if (!is_string($field) || !in_array($field, self::IMAGE_FIELDS, true)) {
            show_error('Field tidak valid.', 400);
        }
        $this->action('sptjm/pengaturan', function () use ($field) {
            $profile = $this->sptjm->profile();
            $file = $profile[$field] ?? '';
            if (!is_string($file) || $file === '' || !preg_match('/\Asptjm-' . $field . '-[a-f0-9]{24}\.png\z/', $file)) {
                throw new InvalidArgumentException('File tidak ditemukan.');
            }
            $profile[$field] = '';
            if (!$this->sptjm->save_profile($profile)) {
                throw new RuntimeException('Cannot save SPTJM profile');
            }
            @unlink(FCPATH . 'uploads/sertifikat/' . $file);
            return 'File ' . strtoupper($field) . ' dihapus.';
        });
    }

    public function daftar($jenis = null)
    {
        if (!in_array($jenis, ['tanding', 'seni'], true)) show_404();
        $this->requireSchema();
        $this->load->model('Printer_model');
        $label = $jenis === 'tanding' ? 'Tanding' : 'Seni';
        $data = [
            'title' => 'SPTJM Peserta ' . $label,
            'main_view' => 'sptjm/daftar',
            'jenis' => $jenis,
            'data_peserta' => $this->load->model('resources/' . ucfirst(self::TABLES[$jenis]) . '_model', 'list_' . $jenis) ? $this->{'list_' . $jenis}->get() : [],
        ];
        // enrich with medals for display
        foreach ($data['data_peserta'] as $idx => $p) {
            $idk = $jenis === 'tanding' ? $p->id_peserta_tanding : $p->id_kelompok_peserta_seni;
            // will be overridden by joined data if available, keep original plus medal lookup cache
            $data['data_peserta'][$idx]->medal_lookup_key = $idk;
        }
        // load medal map
        $medalMap = [];
        if ($jenis === 'tanding') {
            $medals = $this->db->select('id_peserta_tanding, jenis_medali')->get('perolehan_medali_tanding')->result();
            foreach ($medals as $m) $medalMap[$m->id_peserta_tanding] = $m->jenis_medali;
        } else {
            $medals = $this->db->select('id_kelompok_peserta_seni, jenis_medali')->get('perolehan_medali_seni')->result();
            foreach ($medals as $m) $medalMap[$m->id_kelompok_peserta_seni] = $m->jenis_medali;
        }
        $data['medalMap'] = $medalMap;
        return $this->return_view($data);
    }

    public function preview()
    {
        if ($this->input->method(TRUE) !== 'GET') show_error('Gunakan GET.', 405);

        $profile = $this->sptjm->profile();
        foreach ([
            'nama' => 'Nama Penandatangan', 'jabatan' => 'Ketua Panitia',
            'instansi' => 'Panitia Kejuaraan', 'alamat' => 'Alamat Panitia',
            'kota' => 'Kota Contoh', 'tanggal' => '1 Januari 2026',
        ] as $field => $example) {
            if ($profile[$field] === '') $profile[$field] = $example;
        }
        $this->load->view('sptjm/letter', $this->letterProfileData($profile, true) + [
            'entry' => (object) ['nama_pendaftar' => 'Nama Peserta Contoh', 'nama_kontingen' => 'Kontingen Contoh'],
            'jenis' => 'tanding', 'id' => null, 'kelas' => 'A', 'juara' => 'Juara I Tanding Dewasa Putra Kelas A Pool 1',
            'hasil' => 'Juara I Tanding Dewasa Putra Kelas A Pool 1', 'pool' => '1', 'nomor' => '0001/' . ($profile['suffix'] !== '' ? $profile['suffix'] : 'CONTOH'),
        ]);
    }

    public function cetak($jenis, $id)
    {
        $this->postOnly();
        $data = $this->letterData($jenis, $id);
        $this->action('sptjm/surat/' . $jenis . '/' . $id, function () use ($data, $jenis, $id) {
            foreach (['nama', 'jabatan', 'instansi', 'alamat', 'kota', 'tanggal'] as $key) {
                if ($data['profile'][$key] === '') throw new InvalidArgumentException('Lengkapi profil SPTJM sebelum mencetak.');
            }
            $data['nomor'] = $this->sptjm->allocate($jenis, $id);
            $this->load->view('sptjm/letter', $data);
        });
    }

    public function nomor($jenis, $id)
    {
        $this->postOnly();
        $this->letterData($jenis, $id);
        $this->action('sptjm/surat/' . $jenis . '/' . $id, function () use ($jenis, $id) {
            return 'Nomor SPTJM: ' . $this->sptjm->allocate($jenis, $id);
        });
    }

    public function status($jenis, $id)
    {
        $this->postOnly();
        $this->letterData($jenis, $id);
        $this->action('sptjm/surat/' . $jenis . '/' . $id, function () use ($jenis, $id) {
            if (!$this->sptjm->set_status($jenis, $id, $this->input->post('status'))) {
                throw new InvalidArgumentException('Status SPTJM tidak dapat diubah.');
            }
            return 'Status cetak SPTJM disimpan.';
        });
    }

    public function suffix()
    {
        $this->postOnly();
        $this->requireSchema();
        $this->action('dashboard#penomoran-sptjm', function () {
            $suffix = $this->input->post('suffix');
            if (!is_string($suffix) || !preg_match('~\A[A-Za-z0-9][A-Za-z0-9/_ .-]{0,44}\z~', trim($suffix))) {
                throw new InvalidArgumentException('Suffix wajib diisi, maksimal 45 karakter.');
            }
            if (!$this->sptjm->save_suffix(trim($suffix))) throw new RuntimeException('Cannot save SPTJM suffix');
            return 'Suffix nomor SPTJM disimpan.';
        });
    }

    public function bulk()
    {
        $this->postOnly();
        $this->requireSchema();
        $this->action($this->numberingReturn(), function () {
            return $this->sptjm->bulk() . ' nomor SPTJM dibuat.';
        });
    }

    public function reset()
    {
        $this->postOnly();
        $this->requireSchema();
        $this->action($this->numberingReturn(), function () {
            $expected = $this->sptjm->reset_passcode();
            $provided = $this->input->post('pass_code');
            if ($expected === '' || !is_string($provided) || !hash_equals($expected, $provided)) {
                throw new InvalidArgumentException('Passcode reset salah atau belum dikonfigurasi.');
            }
            $this->sptjm->reset();
            return 'Semua nomor SPTJM direset. Status cetak tetap.';
        });
    }

    private function letterData($jenis, $id): array
    {
        $this->requireSchema();
        $entry = $this->sptjm->entry($jenis, $id);
        if (!$entry) show_404();
        $profile = $this->sptjm->profile();
        $kelas = $jenis === 'tanding' ? (string) $entry->label : trim($entry->jenis_seni . ' ' . $entry->nama_seni);
        $rank = ['emas' => 'Juara I', 'perak' => 'Juara II', 'perunggu' => 'Juara III'];
        $pool = isset($entry->pool_label) && $entry->pool_label !== null ? (string) $entry->pool_label : '';
        $juara = trim(($rank[$entry->jenis_medali] ?? 'Peserta') . ' ' . ucfirst($jenis) . ' '
            . $entry->nama_kategori_usia . ' ' . ucfirst($entry->jenis_kelamin) . ' '
            . ($jenis === 'tanding' ? 'Kelas ' : '') . $kelas
            . ($pool !== '' ? ' Pool ' . $pool : ''));
        return ['entry' => $entry, 'jenis' => $jenis, 'id' => $id, 'kelas' => $kelas, 'juara' => $juara, 'hasil' => $juara, 'pool' => $pool] + $this->letterProfileData($profile);
    }

    private function letterProfileData(array $profile, bool $is_preview = false): array
    {
        $image_urls = $this->imageUrls($profile);
        return compact('profile', 'image_urls', 'is_preview') + [
            'event_name' => $this->eventName(),
            'kop_url' => $image_urls['background'] === '' ? $image_urls['kop'] : '',
        ];
    }

    private function eventName(): string
    {
        return (string) ($this->get_setting('event_name') ?: 'Kejuaraan Pencak Silat');
    }

    private function imageUrls(array $profile): array
    {
        $urls = [];
        foreach (self::IMAGE_FIELDS as $field) {
            $file = $profile[$field];
            $urls[$field] = preg_match('/\Asptjm-' . $field . '-[a-f0-9]{24}\.png\z/', $file)
                && is_file(FCPATH . 'uploads/sertifikat/' . $file) ? base_url('uploads/sertifikat/' . $file) : '';
        }
        return $urls;
    }

    private function numberingReturn(): string
    {
        return $this->input->post('return_to') === 'dashboard' ? 'dashboard#penomoran-sptjm' : 'sptjm/pengaturan';
    }

    private function requireSchema(): void
    {
        if (!$this->sptjm->ready()) redirect('sptjm/pengaturan');
    }

    private function postOnly(): void
    {
        if ($this->input->method(TRUE) !== 'POST') show_error('Gunakan POST.', 405);
    }

    private function action(string $back, callable $work): void
    {
        try {
            $message = $work();
            if ($message === null) return;
            $this->session->set_flashdata(['status' => true, 'message' => $message]);
        } catch (InvalidArgumentException $e) {
            $this->session->set_flashdata(['status' => false, 'message' => $e->getMessage()]);
        } catch (Throwable $e) {
            log_message('error', 'SPTJM: ' . $e->getMessage());
            $this->session->set_flashdata(['status' => false, 'message' => 'Operasi SPTJM gagal. Periksa konfigurasi dan coba lagi.']);
        }
        redirect($back);
    }
}
