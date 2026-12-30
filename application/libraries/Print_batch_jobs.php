<?php
defined('BASEPATH') or exit('No direct script access allowed');

/**
 * Antrean batch PDF yang diproses tools/print-batch-worker.js.
 * Turunan menentukan jenis dokumen, daftar peserta, dan isi tiap halaman.
 */
abstract class Print_batch_jobs
{
    private const DENY_WEB = "<IfModule authz_core_module>\nRequire all denied\n</IfModule>\n<IfModule !authz_core_module>\nDeny from all\n</IfModule>\n";

    /** Penanda jenis pada manifest dan hasil. */
    protected const KIND = '';
    /** Nama dokumen untuk pesan dan nama file unduhan. */
    protected const LABEL = '';
    /** Sebutan orang yang dicetak, untuk pesan dan nama ZIP. */
    protected const SUBJECT = 'peserta';

    protected $ci;
    private $queue;

    public function __construct()
    {
        $this->ci = get_instance();
        $this->queue = FCPATH . 'application/cache/print_batch_jobs';
    }

    /** @return array "jenis:id" => ['id', 'jenis', 'nama', 'kontingen'] */
    abstract public function participants();

    /** Validasi prasyarat dan salin aset bersama ke folder job. Hasilnya diteruskan ke render(). */
    abstract protected function prepare($staging);

    /** @return array ['html', 'nama', 'kontingen'] */
    abstract protected function render($jenis, $id, $context);

    public function worker_installed()
    {
        return is_dir(FCPATH . 'tools/node_modules/playwright') && is_dir(FCPATH . 'tools/node_modules/jszip');
    }

    public function create($owner, $selection)
    {
        if (!is_array($selection) || !$selection) {
            throw new InvalidArgumentException('Pilih minimal satu ' . static::SUBJECT . '.');
        }
        $selected = [];
        foreach ($selection as $key) {
            if (!is_string($key) || !preg_match('/\A(?:tanding|seni|official):[1-9][0-9]*\z/', $key)) {
                throw new InvalidArgumentException('Pilihan ' . static::SUBJECT . ' tidak valid.');
            }
            $selected[$key] = true;
        }
        $eligible = $this->participants();
        if (array_diff_key($selected, $eligible)) {
            throw new InvalidArgumentException('Ada ' . static::SUBJECT . ' yang tidak tersedia. Muat ulang halaman dan periksa pilihan.');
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
                    throw new RuntimeException('Cannot protect print batch queue');
                }
            } finally {
                if (is_file($temporary)) {
                    @unlink($temporary);
                }
            }
        }

        $id = bin2hex(random_bytes(16));
        $staging = $this->queue . '/.building-' . $id;
        if (!@mkdir($staging, 0770)) {
            throw new RuntimeException('Cannot create batch staging directory');
        }
        try {
            if (!@chmod($staging, 0770)) {
                throw new RuntimeException('Cannot set batch staging permissions');
            }
            $context = $this->prepare($staging);
            $parts = [];
            foreach ($selected as $key => $_) {
                [$jenis, $participantId] = explode(':', $key, 2);
                $snapshot = $this->render($jenis, $participantId, $context);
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
                'version' => 1, 'id' => $id, 'kind' => static::KIND, 'owner_admin_id' => $owner,
                'created_at' => $created, 'parts' => $parts,
            ], JSON_THROW_ON_ERROR));
            $status = ['state' => 'queued', 'completed' => 0, 'total' => count($parts), 'message' => 'Menunggu worker PDF.'];
            $this->write($staging . '/status.json', json_encode($status, JSON_THROW_ON_ERROR));
            if (@lstat($this->queue . '/' . $id) || @lstat($storage . '/' . $id) || !@rename($staging, $this->queue . '/' . $id)) {
                throw new RuntimeException('Cannot publish print batch job');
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
        // Waktu batch selesai, sehingga nama tetap sama saat diunduh ulang.
        $fallback = $name = static::LABEL . '-' . date('Y-m-d-Hi', filemtime($dir . '/result.json'))
            . '-' . count($result['files']) . '-' . static::SUBJECT . '.zip';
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
            $fallback = strtolower(static::LABEL) . '-' . $artifact . '.pdf';
            $name = $entry['name'];
            $path = $dir . '/' . $artifact . '.pdf';
        }
        return is_file($path) && !is_link($path) ? compact('path', 'type', 'fallback', 'name') : null;
    }

    /** Hapus riwayat beserta file hasil. False jika batch tidak ditemukan untuk pemilik ini. */
    public function delete($owner, $id)
    {
        $storage = $this->storage();
        $job = $this->lookup($owner, $id, $storage, false);
        if (!$job) {
            return false;
        }
        if (in_array($job['status'], ['queued', 'processing'], true) && $this->worker_alive()) {
            throw new InvalidArgumentException('Batch masih diproses. Tunggu sampai selesai.');
        }
        // Manifest antrean dihapus terakhir supaya batch yang gagal terhapus tetap tampil.
        $this->remove($storage . '/' . $id, 'result.json');
        $this->remove($this->queue . '/' . $id, 'manifest.json');
        return true;
    }

    /** Hapus folder batch tanpa mengikuti symlink; $last dihapus paling akhir. */
    private function remove($dir, $last = null)
    {
        if (is_link($dir) || !is_dir($dir)) {
            return;
        }
        $names = @scandir($dir);
        if ($names === false) {
            throw new RuntimeException('Cannot read batch directory ' . $dir);
        }
        $names = array_diff($names, ['.', '..']);
        usort($names, static function ($a, $b) use ($last) {
            return ($a === $last) <=> ($b === $last);
        });
        foreach ($names as $name) {
            $path = $dir . '/' . $name;
            if (is_dir($path) && !is_link($path)) {
                $this->remove($path);
            } elseif (!@unlink($path)) {
                throw new RuntimeException('Cannot delete batch file ' . $path);
            }
        }
        if (!@rmdir($dir)) {
            throw new RuntimeException('Cannot delete batch directory ' . $dir);
        }
    }

    private function lookup($owner, $id, $storage, $details)
    {
        if (!$this->valid_id($id)) {
            return null;
        }
        $queued = $this->queue . '/' . $id;
        $manifest = !is_link($this->queue) && !is_link($queued) ? $this->json($queued . '/manifest.json') : null;
        $owned = ($manifest['id'] ?? null) === $id && ($manifest['kind'] ?? null) === static::KIND && $this->owned($manifest, $owner);
        $dir = $storage . '/' . $id;
        $result = $this->result($dir, $owner);
        if ($result) {
            // Publication is atomic and survives removal of the queue manifest.
            $count = count($result['files']);
            $job = $this->summary($id, $owned ? ($manifest['created_at'] ?? 0) : (@filemtime($dir . '/result.json') ?: 0), [
                'state' => 'completed', 'completed' => $count, 'total' => $count, 'message' => static::LABEL . ' siap diunduh.',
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
                ? 'Hasil batch tidak tersedia di penyimpanan.' : 'Pembuatan ' . static::LABEL . ' gagal. Periksa log worker PDF.';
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
        // Penyimpanan dipakai bersama semua jenis batch.
        if (!$data || ($data['kind'] ?? null) !== static::KIND || !$this->owned($data, $owner) || !is_array($data['files'] ?? null) || !$data['files']) {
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
        $configured = getenv('DPS_PRINT_BATCH_STORAGE');
        $local = $repo . '/uploads/print-batch';
        $path = ($configured === false || $configured === '') ? $local : $configured;
        if ($path[0] !== '/' || strpos($path, "\0") !== false) {
            throw new RuntimeException('DPS_PRINT_BATCH_STORAGE must be an absolute directory');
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
        if ($requested === $local && $resolved === realpath($repo) . '/uploads/print-batch') {
            $deny = $resolved . '/.htaccess';
            if (!is_link($deny) && $this->read($deny) === self::DENY_WEB) {
                return $resolved;
            }
            throw new RuntimeException('Print batch storage requires its Apache access deny rule');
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
                    throw new RuntimeException('Print batch storage overlaps web root or queue');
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
            throw new RuntimeException('Invalid print batch storage or queue directory');
        }
        return rtrim($this->resolve_missing(dirname($path)), '/') . '/' . basename($path);
    }

    protected function read($file)
    {
        return is_file($file) && !is_link($file) ? @file_get_contents($file) : false;
    }

    private function json($file)
    {
        $contents = $this->read($file);
        $data = $contents !== false ? json_decode($contents, true) : null;
        return is_array($data) ? $data : null;
    }

    protected function write($file, $contents)
    {
        if (@file_put_contents($file, $contents, LOCK_EX) !== strlen($contents) || !@chmod($file, 0660)) {
            throw new RuntimeException('Cannot write batch snapshot');
        }
    }
}
