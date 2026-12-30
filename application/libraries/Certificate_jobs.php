<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Certificate_jobs
{
    private const BACKGROUND = 'certificate-background.png';
    private const DENY_WEB = "<IfModule authz_core_module>\nRequire all denied\n</IfModule>\n<IfModule !authz_core_module>\nDeny from all\n</IfModule>\n";

    private $ci;
    private $queue;

    public function __construct()
    {
        $this->ci = get_instance();
        $this->queue = FCPATH . 'application/cache/bracket_pdf_jobs';
    }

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

    public function create($owner, $selection)
    {
        if (!is_array($selection) || !$selection) {
            throw new InvalidArgumentException('Pilih minimal satu peserta.');
        }
        $selected = [];
        foreach ($selection as $key) {
            if (!is_string($key) || !preg_match('/\A(?:tanding|seni):[1-9][0-9]*\z/', $key)) {
                throw new InvalidArgumentException('Pilihan peserta tidak valid.');
            }
            $selected[$key] = true;
        }
        $eligible = $this->participants();
        if (array_diff_key($selected, $eligible)) {
            throw new InvalidArgumentException('Ada peserta yang tidak tersedia. Muat ulang halaman dan periksa pilihan.');
        }
        if (!$this->worker_alive()) {
            throw new RuntimeException('Worker PDF heartbeat is missing or stale');
        }
        $storage = $this->storage();
        $protection = $this->queue . '/.htaccess';
        if (is_link($protection) || (file_exists($protection) && !is_file($protection))) {
            throw new RuntimeException('Unsafe queue protection file');
        }
        if ($this->read($protection) !== self::DENY_WEB) {
            $temporary = $this->queue . '/.protect-' . bin2hex(random_bytes(16));
            try {
                $this->write($temporary, self::DENY_WEB);
                if (!@rename($temporary, $protection)) {
                    throw new RuntimeException('Cannot protect certificate queue');
                }
            } finally {
                if (is_file($temporary)) {
                    @unlink($temporary);
                }
            }
        }

        $background = $this->read(FCPATH . 'uploads/sertifikat/sertifikat.png');
        if (!$background || substr($background, 0, 8) !== "\x89PNG\r\n\x1a\n") {
            throw new InvalidArgumentException('Unggah latar belakang sertifikat PNG terlebih dahulu.');
        }
        $layout = $this->ci->Print_layout_model->snapshot('certificate')['config'];
        $this->ci->load->library('Certificate_snapshot');
        $id = bin2hex(random_bytes(16));
        $staging = $this->queue . '/.building-' . $id;
        if (!@mkdir($staging, 0770)) {
            throw new RuntimeException('Cannot create certificate staging directory');
        }
        try {
            if (!@chmod($staging, 0770)) {
                throw new RuntimeException('Cannot set certificate staging permissions');
            }
            $this->write($staging . '/' . self::BACKGROUND, $background);
            $parts = [];
            foreach ($selected as $key => $_) {
                [$jenis, $participantId] = explode(':', $key, 2);
                $snapshot = $this->ci->certificate_snapshot->render($jenis, $participantId, self::BACKGROUND, $layout);
                $participant = trim((string) $snapshot['nama']);
                $contingent = trim((string) $snapshot['kontingen']);
                $file = sprintf('part-%04d.html', count($parts) + 1);
                $parts[] = ['file' => $file, 'label' => $file, 'jenis' => $jenis,
                    'participant' => $participant !== '' ? $participant : 'Peserta',
                    'contingent' => $contingent !== '' ? $contingent : 'Tanpa Kontingen'];
                $this->write($staging . '/' . $file, $snapshot['html']);
            }
            $created = time();
            $this->write($staging . '/manifest.json', json_encode([
                'version' => 1, 'id' => $id, 'kind' => 'sertifikat', 'owner_admin_id' => $owner,
                'created_at' => $created, 'parts' => $parts,
            ], JSON_THROW_ON_ERROR));
            $status = ['state' => 'queued', 'completed' => 0, 'total' => count($parts), 'message' => 'Menunggu worker PDF.'];
            $this->write($staging . '/status.json', json_encode($status, JSON_THROW_ON_ERROR));
            if (@lstat($this->queue . '/' . $id) || @lstat($storage . '/' . $id) || !@rename($staging, $this->queue . '/' . $id)) {
                throw new RuntimeException('Cannot publish certificate job');
            }
            return $this->summary($id, $created, $status);
        } finally {
            if (is_dir($staging)) {
                foreach (glob($staging . '/*') ?: [] as $file) {
                    @unlink($file);
                }
                @rmdir($staging);
            }
        }
    }

    public function status($owner, $id)
    {
        return $this->lookup($owner, $id, $this->storage(), true);
    }

    public function batches($owner)
    {
        $storage = $this->storage();
        $ids = [];
        foreach ([$this->queue, $storage] as $root) {
            foreach (!is_link($root) && is_dir($root) ? (@scandir($root) ?: []) : [] as $id) {
                if ($this->valid_id($id)) {
                    $ids[$id] = true;
                }
            }
        }
        $batches = [];
        foreach ($ids as $id => $_) {
            $job = $this->lookup($owner, (string) $id, $storage, false);
            if ($job) {
                $batches[] = $job;
            }
        }
        usort($batches, static function ($a, $b) {
            return strcmp($b['created_at'], $a['created_at']);
        });
        return $batches;
    }

    public function artifact($owner, $id, $artifact)
    {
        if (!$this->valid_id($id) || !is_string($artifact) ||
            ($artifact !== 'zip' && !preg_match('/\A[1-9][0-9]*\z/', $artifact))) {
            return null;
        }
        $dir = $this->storage() . '/' . $id;
        $result = $this->result($dir, $owner);
        if (!$result) {
            return null;
        }
        $type = 'application/zip';
        $fallback = $name = 'Sertifikat-Batch-' . $id . '.zip';
        $path = $dir . '/result.zip';
        if ($artifact !== 'zip') {
            if (strlen($artifact) > strlen((string) count($result['files']))) {
                return null;
            }
            $entry = $result['files'][(int) $artifact - 1] ?? null;
            if (!$entry || (string) $entry['id'] !== $artifact) {
                return null;
            }
            $type = 'application/pdf';
            $fallback = 'sertifikat-' . $artifact . '.pdf';
            $name = $entry['name'];
            $path = $dir . '/' . $artifact . '.pdf';
        }
        return is_file($path) && !is_link($path) ? compact('path', 'type', 'fallback', 'name') : null;
    }

    private function lookup($owner, $id, $storage, $details)
    {
        if (!$this->valid_id($id)) {
            return null;
        }
        $queued = $this->queue . '/' . $id;
        $manifest = !is_link($this->queue) && !is_link($queued) ? $this->json($queued . '/manifest.json') : null;
        $owned = ($manifest['id'] ?? null) === $id && ($manifest['kind'] ?? null) === 'sertifikat' && $this->owned($manifest, $owner);
        $dir = $storage . '/' . $id;
        $result = $this->result($dir, $owner);
        if ($result) {
            // Publication is atomic and survives removal of the queue manifest.
            $count = count($result['files']);
            $job = $this->summary($id, $owned ? ($manifest['created_at'] ?? 0) : (@filemtime($dir . '/result.json') ?: 0), [
                'state' => 'completed', 'completed' => $count, 'total' => $count, 'message' => 'Sertifikat siap diunduh.',
            ]);
            return $details ? $job + ['files' => $result['files']] : $job;
        }
        if (!$owned) {
            return null;
        }
        $status = $this->json($queued . '/status.json');
        if (!in_array($status['state'] ?? null, ['queued', 'processing', 'completed', 'failed'], true)) {
            return null;
        }
        if (in_array($status['state'], ['completed', 'failed'], true)) {
            $status['message'] = $status['state'] === 'completed'
                ? 'Hasil sertifikat tidak tersedia di penyimpanan.' : 'Pembuatan sertifikat gagal. Periksa log worker PDF.';
            $status['state'] = $status['state'] === 'completed' ? 'result_unavailable' : 'failed';
        } elseif (!$this->worker_alive()) {
            $status['message'] = 'Worker PDF tidak aktif. Jalankan kembali worker PDF.';
        }
        $job = $this->summary($id, $manifest['created_at'] ?? 0, $status);
        return $details ? $job + ['files' => $status['state'] === 'failed' ? [] : null] : $job;
    }

    private function summary($id, $created, array $status)
    {
        return ['job_id' => $id, 'status' => $status['state'], 'processed' => (int) ($status['completed'] ?? 0),
            'total' => (int) ($status['total'] ?? 0), 'message' => (string) ($status['message'] ?? ''), 'created_at' => gmdate('c', (int) $created)];
    }

    private function result($dir, $owner)
    {
        $data = !is_link($dir) ? $this->json($dir . '/result.json') : null;
        if (!$data || !$this->owned($data, $owner) || !is_array($data['files'] ?? null) || !$data['files']) {
            return null;
        }
        $data['files'] = array_values($data['files']);
        foreach ($data['files'] as $index => $entry) {
            if (($entry['id'] ?? null) !== $index + 1 || !is_string($entry['name'] ?? null)) {
                return null;
            }
        }
        return $data;
    }

    private function owned(array $record, $owner)
    {
        $id = $record['owner_admin_id'] ?? null;
        return (is_string($id) || is_int($id)) && (string) $id === $owner;
    }

    private function valid_id($id)
    {
        return is_string($id) && preg_match('/\A[a-f0-9]{32}\z/', $id);
    }

    public function worker_alive()
    {
        $heartbeat = !is_link($this->queue) ? $this->json($this->queue . '/worker.json') : null;
        return is_int($heartbeat['updated_at'] ?? null) && abs(time() - $heartbeat['updated_at']) <= 15;
    }

    private function storage()
    {
        $repo = rtrim(FCPATH, '/');
        $configured = getenv('DPS_CERTIFICATE_STORAGE');
        $local = $repo . '/uploads/sertifikat-generate';
        $path = ($configured === false || $configured === '') ? $local : $configured;
        if ($path[0] !== '/' || strpos($path, "\0") !== false) {
            throw new RuntimeException('DPS_CERTIFICATE_STORAGE must be an absolute directory');
        }
        // Normalize like Node path.resolve before resolving existing symlinks.
        $parts = [];
        foreach (explode('/', $path) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '' && $part !== '.') {
                $parts[] = $part;
            }
        }
        $requested = '/' . implode('/', $parts);
        $resolved = $this->resolve_missing($requested);
        if ($requested === $local && $resolved === realpath($repo) . '/uploads/sertifikat-generate') {
            $deny = $resolved . '/.htaccess';
            if (!is_link($deny) && $this->read($deny) === self::DENY_WEB) {
                return $resolved;
            }
            throw new RuntimeException('Certificate storage requires its Apache access deny rule');
        }
        $protected = [dirname($repo), realpath(dirname($repo)), $this->queue, $this->resolve_missing($this->queue)];
        if (!empty($_SERVER['DOCUMENT_ROOT'])) {
            $protected[] = realpath($_SERVER['DOCUMENT_ROOT']);
        }
        foreach ([$requested, $resolved] as $candidate) {
            foreach (array_filter($protected) as $root) {
                $a = rtrim($candidate, '/') . '/';
                $b = rtrim($root, '/') . '/';
                if (strpos($a, $b) === 0 || strpos($b, $a) === 0) {
                    throw new RuntimeException('Certificate storage overlaps web root or queue');
                }
            }
        }
        return $resolved;
    }

    private function resolve_missing($path)
    {
        $resolved = realpath($path);
        if ($resolved !== false && is_dir($resolved)) {
            return $resolved;
        }
        if (@lstat($path) || dirname($path) === $path) {
            throw new RuntimeException('Invalid certificate storage or queue directory');
        }
        return rtrim($this->resolve_missing(dirname($path)), '/') . '/' . basename($path);
    }

    private function read($file)
    {
        return is_file($file) && !is_link($file) ? @file_get_contents($file) : false;
    }

    private function json($file)
    {
        $contents = $this->read($file);
        $data = $contents !== false ? json_decode($contents, true) : null;
        return is_array($data) ? $data : null;
    }

    private function write($file, $contents)
    {
        if (@file_put_contents($file, $contents, LOCK_EX) !== strlen($contents) || !@chmod($file, 0660)) {
            throw new RuntimeException('Cannot write certificate snapshot');
        }
    }
}
