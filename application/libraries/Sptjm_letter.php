<?php
defined('BASEPATH') or exit('No direct script access allowed');

/** Data surat SPTJM untuk cetak satuan, pratinjau, dan batch. Memerlukan Sptjm_model sebagai "sptjm". */
class Sptjm_letter
{
    public const IMAGE_FIELDS = ['kop', 'background', 'ttd', 'cap'];

    private $ci;

    public function __construct()
    {
        $this->ci = get_instance();
    }

    public function data($jenis, $id): ?array
    {
        $entry = $this->ci->sptjm->entry($jenis, $id);
        if (!$entry) return null;
        $profile = $this->ci->sptjm->profile();
        $kelas = $jenis === 'tanding' ? (string) $entry->label : trim($entry->jenis_seni . ' ' . $entry->nama_seni);
        $rank = ['emas' => 'Juara I', 'perak' => 'Juara II', 'perunggu' => 'Juara III'];
        $pool = isset($entry->pool_label) && $entry->pool_label !== null ? (string) $entry->pool_label : '';
        $juara = trim(($rank[$entry->jenis_medali] ?? 'Peserta') . ' ' . ucfirst($jenis) . ' '
            . $entry->nama_kategori_usia . ' ' . ucfirst($entry->jenis_kelamin) . ' '
            . ($jenis === 'tanding' ? 'Kelas ' : '') . $kelas
            . ($pool !== '' ? ' Pool ' . $pool : ''));
        return ['entry' => $entry, 'jenis' => $jenis, 'id' => $id, 'kelas' => $kelas, 'juara' => $juara, 'hasil' => $juara, 'pool' => $pool] + $this->profile_data($profile);
    }

    public function profile_data(array $profile, bool $is_preview = false): array
    {
        $image_urls = $this->image_urls($profile);
        return compact('profile', 'image_urls', 'is_preview') + [
            'event_name' => $this->event_name(),
            'kop_url' => $image_urls['background'] === '' ? $image_urls['kop'] : '',
        ];
    }

    public function event_name(): string
    {
        return (string) ($this->ci->get_setting('event_name') ?: 'Kejuaraan Pencak Silat');
    }

    /** Nama file yang valid dan benar-benar ada; selain itu string kosong. */
    public function image_files(array $profile): array
    {
        $files = [];
        foreach (self::IMAGE_FIELDS as $field) {
            $file = $profile[$field];
            $files[$field] = preg_match('/\Asptjm-' . $field . '-[a-f0-9]{24}\.png\z/', $file)
                && is_file(FCPATH . 'uploads/sertifikat/' . $file) ? $file : '';
        }
        return $files;
    }

    public function image_urls(array $profile): array
    {
        return array_map(static function ($file) {
            return $file === '' ? '' : base_url('uploads/sertifikat/' . $file);
        }, $this->image_files($profile));
    }
}
