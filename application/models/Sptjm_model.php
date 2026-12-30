<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Sptjm_model extends CI_Model
{
    private const TABLES = ['tanding' => 'peserta_tanding', 'seni' => 'peserta_seni'];
    private const PROFILE_KEY = 'sptjm_profile';
    private const PROFILE_FIELDS = ['nama', 'jabatan', 'instansi', 'alamat', 'kota', 'tanggal', 'suffix', 'kop', 'background', 'ttd', 'cap'];
    private const UNNUMBERED = "(nomor_sptjm IS NULL OR nomor_sptjm = '')";

    // Kata-kata surat: [label, panjang maksimal, bawaan]. {nama_kejuaraan} diganti saat surat ditampilkan.
    public const TEXTS = [
        'teks_judul' => ['Judul surat', 200, 'SURAT PERNYATAAN TANGGUNG JAWAB MUTLAK'],
        'teks_subjudul' => ['Subjudul', 300, 'TENTANG KEABSAHAN HASIL KEJUARAAN {NAMA_KEJUARAAN}'],
        'teks_pembuka' => ['Kalimat pembuka', 1000, 'Yang bertanda tangan di bawah ini:'],
        'teks_pengantar' => ['Pengantar data peserta', 1000, 'Sehubungan dengan keikutsertaan peserta berikut dalam {nama_kejuaraan}:'],
        'teks_pernyataan' => ['Kalimat sebelum poin', 1000, 'Dengan ini menyatakan bahwa:'],
        'teks_penutup' => ['Kalimat penutup', 1000, 'Surat pernyataan ini dibuat dengan sebenarnya untuk dipergunakan sebagaimana mestinya.'],
        'teks_jabatan_ttd' => ['Keterangan di atas tanda tangan', 200, 'PENANGGUNG JAWAB PENYELENGGARA'],
    ];
    public const POINTS = [
        'Hasil pertandingan {nama_kejuaraan} merupakan hasil pertandingan yang sebenarnya.',
        'Seluruh hasil ditetapkan berdasarkan proses pertandingan, penilaian dewan juri, keputusan wasit, dan peraturan pertandingan yang berlaku.',
        'Dokumen hasil pertandingan dan rekapitulasi kejuaraan diterbitkan panitia penyelenggara berdasarkan data resmi pertandingan.',
        'Apabila ditemukan ketidaksesuaian atau kekeliruan data, kami bersedia melakukan klarifikasi dan bertanggung jawab sesuai ketentuan yang berlaku.',
    ];
    public const MAX_POINTS = 30;
    public const MAX_POINT_LENGTH = 1000;

    public const LAYOUT = [
        'content_top_mm' => [20, 100, 58, 1],
        'content_bottom_mm' => [10, 80, 20, 1],
        'content_side_mm' => [10, 40, 20, 1],
        'ttd_offset_x_mm' => [-40, 40, 0, 1],
        'ttd_offset_y_mm' => [-35, 35, 0, 1],
        'ttd_width_mm' => [10, 65, 38, 1],
        'cap_offset_x_mm' => [-40, 40, -12, 1],
        'cap_offset_y_mm' => [-35, 35, 0, 1],
        'cap_width_mm' => [10, 65, 35, 1],
        'cap_opacity' => [0, 1, .85, .05],
    ];

    public function ready(): bool
    {
        return $this->withoutDbDebug(function () {
            $result = $this->db->query(
                "SELECT COUNT(*) AS found FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME IN (?, ?)
                   AND COLUMN_NAME IN ('nomor_sptjm', 'status_sptjm')",
                array_values(self::TABLES)
            );
            return $result !== false && (int) $result->row()->found === 4;
        });
    }

    public function profile(): array
    {
        return $this->withoutDbDebug(function () {
            $row = $this->checked($this->db->get_where('site_builder_settings', [
                'setting' => self::PROFILE_KEY,
            ]))->row();
            $data = $row ? json_decode($row->value, true, 512, JSON_THROW_ON_ERROR) : [];
            return $this->normalizeProfile(is_array($data) ? $data : []);
        });
    }

    public function save_profile(array $data): bool
    {
        $profile = $this->normalizeProfile($data);
        $value = json_encode($profile, JSON_UNESCAPED_UNICODE);
        if ($value === false || strlen($profile['suffix']) > 45) {
            return false;
        }

        return $this->withoutDbDebug(function () use ($value) {
            return $this->db->query(
                'INSERT INTO site_builder_settings (setting, value, is_array) VALUES (?, ?, 1)
                 ON DUPLICATE KEY UPDATE value = VALUES(value), is_array = 1',
                [self::PROFILE_KEY, $value]
            ) === true;
        });
    }

    public function save_suffix(string $suffix): bool
    {
        return $this->withoutDbDebug(function () use ($suffix) {
            return $this->db->query(
                'INSERT INTO site_builder_settings (setting, value, is_array) VALUES (?, JSON_OBJECT(\'suffix\', ?), 1)
                 ON DUPLICATE KEY UPDATE value = JSON_SET(value, \'$.suffix\', ?), is_array = 1',
                [self::PROFILE_KEY, $suffix, $suffix]
            ) === true;
        });
    }

    public function reset_passcode(): string
    {
        $this->config->load('scoring/security', TRUE, TRUE);
        $value = $this->config->item('pass_code', 'scoring/security');
        return is_string($value) && $value !== '' ? $value : (string) getenv('DPS_SPTJM_RESET_PASSCODE');
    }

    public function entry($jenis, $id): ?object
    {
        if (!$this->validParticipant($jenis, $id)) {
            return null;
        }

        return $this->withoutDbDebug(function () use ($jenis, $id) {
            $table = self::TABLES[$jenis];
            $key = 'id_' . $table;
            $this->load->model('resources/' . ucfirst($table) . '_model', 'sptjm_' . $table);
            $model = $this->{'sptjm_' . $table};
            $entry = $this->checked($model->select()->where($table . '.' . $key, $id)
                ->limit(1)->get($table))->row();
            if (!$entry) {
                return null;
            }

            $medalKey = $jenis === 'seni' ? 'id_kelompok_peserta_seni' : $key;
            $medal = $this->checked($this->db->select('jenis_medali')
                ->where($medalKey, $entry->$medalKey)
                ->order_by('id_perolehan_medali_' . $jenis, 'ASC')
                ->limit(1)->get('perolehan_medali_' . $jenis))->row();
            $entry->jenis_medali = $medal ? $medal->jenis_medali : null;
            $pool = isset($entry->nomor_pool) && $entry->nomor_pool !== '' && $entry->nomor_pool !== null
                ? (string) $entry->nomor_pool : null;
            $entry->pool_label = $pool;
            return $entry;
        });
    }

    public function stats(): array
    {
        return $this->withoutDbDebug(function () {
            $selects = [];
            foreach (self::TABLES as $jenis => $table) {
                $selects[] = "SELECT '$jenis' AS jenis, COUNT(*) AS total,
                    COUNT(CASE WHEN " . self::UNNUMBERED . " THEN 1 END) AS belum,
                    COUNT(CASE WHEN status_sptjm = 'sudah_dicetak' THEN 1 END) AS dicetak
                    FROM `$table`";
            }
            $stats = [];
            foreach ($this->checked($this->db->query(implode(' UNION ALL ', $selects)))->result() as $row) {
                $stats[$row->jenis] = [
                    'total' => (int) $row->total,
                    'sudah' => (int) $row->total - (int) $row->belum,
                    'belum' => (int) $row->belum,
                    'dicetak' => (int) $row->dicetak,
                ];
            }
            return $stats;
        });
    }

    public function allocate($jenis, $id): string
    {
        if (!$this->validParticipant($jenis, $id)) {
            throw new InvalidArgumentException('Invalid SPTJM participant.');
        }

        return $this->numberingTransaction(function () use ($jenis, $id) {
            $table = self::TABLES[$jenis];
            $key = 'id_' . $table;
            $row = $this->checked($this->db->query(
                "SELECT nomor_sptjm FROM `$table` WHERE `$key` = ? FOR UPDATE", [$id]
            ))->row();
            if (!$row) {
                throw new RuntimeException('SPTJM participant not found.');
            }
            if ($row->nomor_sptjm !== null && $row->nomor_sptjm !== '') {
                return $row->nomor_sptjm;
            }

            $suffix = $this->numberingSuffix();
            return $this->assignNumber($table, $id, $this->lastSequence() + 1, $suffix);
        });
    }

    public function bulk(): int
    {
        return $this->numberingTransaction(function () {
            $count = 0;
            foreach (self::TABLES as $table) {
                $key = 'id_' . $table;
                $rows = $this->checked($this->db->query(
                    "SELECT `$key` FROM `$table` WHERE " . self::UNNUMBERED . " ORDER BY `$key` ASC FOR UPDATE"
                ))->result();
                if ($rows && $count === 0) {
                    $suffix = $this->numberingSuffix();
                    $sequence = $this->lastSequence();
                }
                foreach ($rows as $row) {
                    $this->assignNumber($table, $row->$key, ++$sequence, $suffix);
                    ++$count;
                }
            }
            return $count;
        });
    }

    public function reset(): void
    {
        $this->numberingTransaction(function () {
            foreach (self::TABLES as $table) {
                $this->checked($this->db->update($table, [
                    'nomor_sptjm' => null,
                ]));
            }
        });
    }

    public function set_status($jenis, $id, $status): bool
    {
        if (!$this->validParticipant($jenis, $id) || !in_array($status, ['belum_dicetak', 'sudah_dicetak'], true)) {
            return false;
        }

        return $this->withoutDbDebug(function () use ($jenis, $id, $status) {
            $table = self::TABLES[$jenis];
            $key = 'id_' . $table;
            if (!$this->db->where($key, $id)->update($table, ['status_sptjm' => $status])) {
                return false;
            }
            if ($this->db->affected_rows() > 0) {
                return true;
            }
            $result = $this->db->select($key)->get_where($table, [$key => $id, 'status_sptjm' => $status], 1);
            return $result !== false && $result->row() !== null;
        });
    }

    private function validParticipant($jenis, $id): bool
    {
        return is_string($jenis) && isset(self::TABLES[$jenis])
            && (is_int($id) || is_string($id))
            && filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) !== false;
    }

    private function normalizeProfile(array $data): array
    {
        $profile = [];
        foreach (self::PROFILE_FIELDS as $field) {
            $profile[$field] = isset($data[$field]) && is_string($data[$field]) ? trim($data[$field]) : '';
        }
        $profile['suffix'] = ltrim($profile['suffix'], "/ \t\n\r\0\x0B");
        // Belum pernah disimpan = bawaan; sengaja dikosongkan = tetap kosong.
        foreach (self::TEXTS as $field => [, , $default]) {
            $profile[$field] = isset($data[$field]) && is_string($data[$field]) ? trim($data[$field]) : $default;
        }
        $points = isset($data['poin']) && is_array($data['poin']) ? $data['poin'] : self::POINTS;
        $profile['poin'] = array_values(array_filter(array_map('trim', array_filter($points, 'is_string')), 'strlen'));
        foreach (self::LAYOUT as $field => [$min, $max, $default, $step]) {
            $raw = $data[$field] ?? null;
            $value = is_numeric($raw) ? (float) $raw : $default;
            $value = is_finite($value) ? max($min, min($max, $value)) : $default;
            $value = $min + round(($value - $min) / $step) * $step;
            $profile[$field] = $step === 1 ? (int) $value : round($value, 2);
        }
        return $profile;
    }

    private function numberingSuffix(): string
    {
        $suffix = $this->profile()['suffix'];
        if ($suffix === '' || strlen($suffix) > 45) {
            throw new InvalidArgumentException('Atur suffix nomor di Pengaturan SPTJM terlebih dahulu.');
        }
        return $suffix;
    }

    private function lastSequence(): int
    {
        $row = $this->checked($this->db->query(
            "SELECT COALESCE(MAX(CAST(SUBSTRING_INDEX(nomor_sptjm, '/', 1) AS UNSIGNED)), 0) AS last_sequence
             FROM (SELECT nomor_sptjm FROM peserta_tanding
                   UNION ALL SELECT nomor_sptjm FROM peserta_seni) AS numbers
             WHERE nomor_sptjm REGEXP '^[0-9]+/'"
        ))->row();
        $sequence = (int) $row->last_sequence;
        if ($sequence < 0 || $sequence >= PHP_INT_MAX) {
            throw new RuntimeException('SPTJM sequence exhausted.');
        }
        return $sequence;
    }

    private function assignNumber(string $table, $id, int $sequence, string $suffix): string
    {
        $number = sprintf('%04d/%s', $sequence, $suffix);
        if ($sequence < 1 || strlen($number) > 50) {
            throw new RuntimeException('SPTJM number exceeds the allowed length or sequence range.');
        }
        $this->checked($this->db->where('id_' . $table, $id)->where(self::UNNUMBERED, null, false)
            ->update($table, ['nomor_sptjm' => $number]));
        if ($this->db->affected_rows() !== 1) {
            throw new RuntimeException('SPTJM number was not assigned.');
        }
        return $number;
    }

    private function numberingTransaction(callable $work)
    {
        return $this->withoutDbDebug(function () use ($work) {
            if ($this->db->trans_active()) {
                throw new RuntimeException('SPTJM numbering requires its own transaction.');
            }

            $scope = $this->checked($this->db->query('SELECT DATABASE() AS db_name'))->row();
            if (!$scope || $scope->db_name === null) {
                throw new RuntimeException('No SPTJM database selected.');
            }
            $lock = 'sptjm:' . sha1($scope->db_name);
            $acquired = $this->checked($this->db->query('SELECT GET_LOCK(?, 10) AS acquired', [$lock]))->row();
            if (!$acquired || (int) $acquired->acquired !== 1) {
                throw new RuntimeException('Could not acquire SPTJM numbering lock.');
            }

            try {
                $this->checked($this->db->trans_begin());
                try {
                    $result = $work();
                    $this->checked($this->db->trans_status() && $this->db->trans_commit());
                    return $result;
                } finally {
                    if ($this->db->trans_active()) {
                        $this->checked($this->db->trans_rollback());
                    }
                }
            } finally {
                $release = $this->checked($this->db->query('SELECT RELEASE_LOCK(?) AS released', [$lock]))->row();
                if (!$release || (int) $release->released !== 1) {
                    throw new RuntimeException('Could not release SPTJM numbering lock.');
                }
            }
        });
    }

    private function withoutDbDebug(callable $work)
    {
        // CI3 can exit on query failure with db_debug on; cached SELECTs cannot take locks.
        $debug = $this->db->db_debug;
        $cache = $this->db->cache_on;
        $this->db->db_debug = false;
        $this->db->cache_on = false;
        try {
            return $work();
        } finally {
            $this->db->db_debug = $debug;
            $this->db->cache_on = $cache;
        }
    }

    private function checked($result)
    {
        if ($result === false) {
            throw new RuntimeException('SPTJM database operation failed.');
        }
        return $result;
    }
}
