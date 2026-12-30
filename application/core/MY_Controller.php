<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->CI =& get_instance();
        // load only needed pendaftaran configs
        $this->config->load('pendaftaran/profil_kejuaraan', TRUE);
        $this->config->load('pendaftaran/gambar_dan_juknis', TRUE);
        // bahasa
        if ($this->session->userdata('default_language') == NULL) {
            $lang_file = APPPATH . "language".DIRECTORY_SEPARATOR . $this->config->item('default_language', 'pendaftaran/bahasa') . "/system_lang.php";
            if (!file_exists($lang_file)) {
                // fallback: if no lang folder in this standalone, skip
                if (is_dir(APPPATH.'language/english')) {
                    $this->lang->load('system', 'english');
                }
            } else {
                $this->lang->load('system', $this->config->item('default_language', 'pendaftaran/bahasa'));
            }
        } else {
            $this->lang->load('system', $this->session->userdata('default_language'));
        }
    }

    public function not_found()
    {
        $this->output->set_status_header(404);
        if ($this->input->is_ajax_request()) {
            $this->output->set_content_type('application/json')->set_output(json_encode(['status'=>false,'message'=>'Not found']));
            return;
        }
        $data['title'] = '404 - Not Found';
        $this->load->view('errors/html/error_404', ['heading'=>'404','message'=>'Halaman tidak ditemukan']);
    }

    public function access_denied()
    {
        redirect('login');
    }

    public function return_view($data)
    {
        // semua role printer masuk ke satu template
        $this->load->view('layouts/admin_wrapper', $data);
    }

    public function return_back()
    {
        $this->load->library('user_agent');
        $url = $this->agent->referrer();
        if (!$url) $url = site_url('dashboard');
        redirect($url);
    }

    public function send_output($data)
    {
        if ($this->input->is_ajax_request()) {
            $this->output->set_content_type('application/json')->set_output(json_encode($data));
        }
    }

    public function get_setting($key, $config_file = 'pendaftaran/profil_kejuaraan')
    {
        if ($config_file === 'pendaftaran/gambar_dan_juknis') {
            $fallback = $this->config->item($key, $config_file);
            if (is_array($fallback) && isset($fallback['file_name']) && isset($fallback['upload_path'])) {
                return base_url(str_replace('./','',$fallback['upload_path']).$fallback['file_name']);
            }
            return $fallback;
        }
        $setting = $this->db->get_where('site_builder_settings', ['setting'=>$key])->row();
        if ($setting && ($setting->value !== NULL && $setting->value !== '')) {
            if ($setting->is_array == 1) {
                $val = json_decode($setting->value, true);
                if (isset($val['data'])) return $val['data'];
                return $val;
            }
            return $setting->value;
        }
        $fallback = $this->config->item($key, $config_file);
        if (is_array($fallback) && isset($fallback['file_name']) && isset($fallback['upload_path'])) {
            return base_url(str_replace('./','',$fallback['upload_path']).$fallback['file_name']);
        }
        return $fallback;
    }

    // ---- generate batch PDF (dipakai Printer dan Sptjm) ----
    protected function batch_owner()
    {
        $id = $this->session->userdata('id_admin');
        return $this->session->userdata('level') === 'printer' && (is_int($id) || is_string($id))
            && preg_match('/\A[1-9][0-9]*\z/', (string) $id) ? (string) $id : null;
    }

    protected function batch_json(array $data, $code = 200)
    {
        $data['csrf_hash'] = $this->security->get_csrf_hash();
        return $this->output->set_status_header($code)->set_header('Cache-Control: private, no-store')
            ->set_content_type('application/json')->set_output(json_encode($data, JSON_INVALID_UTF8_SUBSTITUTE));
    }

    /** Halaman pilih peserta. $library turunan Print_batch_jobs; $batch['base'] awalan URL endpoint. */
    protected function batch_page($library, $menu, array $batch)
    {
        if (!$this->batch_owner()) return $this->access_denied();
        $this->security->csrf_set_cookie();
        $this->output->set_header('Cache-Control: private, no-store');
        $this->load->library($library);
        $jobs = $this->{strtolower($library)};
        return $this->return_view([
            'title' => $batch['title'],
            'main_view' => 'printer/generate_batch',
            'activeMenu' => $menu,
            'batch' => $batch,
            'peserta' => array_values($jobs->participants()),
            'worker_installed' => $jobs->worker_installed(),
            'worker_active' => $jobs->worker_alive(),
        ]);
    }

    protected function batch_create($library)
    {
        return $this->batch_request($library, 'POST', function ($jobs, $owner) {
            // CSRF sudah diverifikasi CodeIgniter sebelum controller berjalan.
            $selection = $this->input->post('peserta');
            if (is_string($selection)) $selection = json_decode($selection);
            // Batch besar tidak boleh menahan polling status atau terpotong batas waktu PHP.
            session_write_close();
            set_time_limit(0);
            return $this->batch_json(['ok' => true] + $jobs->create($owner, $selection), 201);
        });
    }

    protected function batch_status($library, $id)
    {
        return $this->batch_request($library, 'GET', function ($jobs, $owner) use ($id) {
            $job = $jobs->status($owner, $id);
            return $job ? $this->batch_json(['ok' => true] + $job) : $this->batch_json(['ok' => false, 'message' => 'Batch tidak ditemukan.'], 404);
        });
    }

    protected function batch_history($library)
    {
        return $this->batch_request($library, 'GET', function ($jobs, $owner) {
            return $this->batch_json([
                'ok' => true, 'batches' => $jobs->batches($owner),
                'worker_installed' => $jobs->worker_installed(), 'worker_active' => $jobs->worker_alive(),
            ]);
        });
    }

    protected function batch_download($library, $id, $artifact)
    {
        return $this->batch_request($library, 'GET', function ($jobs, $owner) use ($id, $artifact) {
            $file = $jobs->artifact($owner, $id, $artifact);
            $stream = $file ? @fopen($file['path'], 'rb') : false;
            if (!$stream) return $this->batch_json(['ok' => false, 'message' => 'File tidak ditemukan.'], 404);
            session_write_close();
            while (ob_get_level() > 0) {
                if (!ob_end_clean()) {
                    fclose($stream);
                    throw new RuntimeException('buffer clear fail');
                }
            }
            header('Content-Type: ' . $file['type']);
            header('Content-Disposition: attachment; filename="' . $file['fallback'] . '"; filename*=UTF-8\'\'' . rawurlencode($file['name']));
            header('Cache-Control: private, no-store');
            header('X-Content-Type-Options: nosniff');
            header('Content-Length: ' . fstat($stream)['size']);
            fpassthru($stream);
            fclose($stream);
            exit;
        });
    }

    protected function batch_delete($library, $id)
    {
        return $this->batch_request($library, 'POST', function ($jobs, $owner) use ($id) {
            return $jobs->delete($owner, $id)
                ? $this->batch_json(['ok' => true])
                : $this->batch_json(['ok' => false, 'message' => 'Batch tidak ditemukan.'], 404);
        });
    }

    private function batch_request($library, $method, callable $action)
    {
        if (!($owner = $this->batch_owner())) {
            return $this->batch_json(['ok' => false, 'message' => 'Akses ditolak.'], 403);
        }
        if ($this->input->method(true) !== $method) {
            $this->output->set_header('Allow: ' . $method);
            return $this->batch_json(['ok' => false, 'message' => 'Gunakan ' . $method . '.'], 405);
        }
        try {
            $this->load->library($library);
            return $action($this->{strtolower($library)}, $owner);
        } catch (InvalidArgumentException $e) {
            return $this->batch_json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (Throwable $e) {
            log_message('error', $library . ': ' . $e->getMessage());
            return $this->batch_json(['ok' => false, 'message' => 'Layanan batch PDF tidak tersedia. Periksa application/logs.'], 503);
        }
    }
}
