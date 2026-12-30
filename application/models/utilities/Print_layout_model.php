<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Print_layout_model extends CI_Model
{
    private const SETTINGS = array('id_card' => 'print_id_card_layout', 'certificate' => 'print_certificate_layout');
    private $snapshots = array();

    public function snapshot($type)
    {
        if (!isset(self::SETTINGS[$type])) {
            throw new InvalidArgumentException('Unknown print layout.');
        }
        if (isset($this->snapshots[$type])) {
            return $this->snapshots[$type];
        }
        $setting = self::SETTINGS[$type];
        $row = $this->db->get_where('site_builder_settings', array('setting' => $setting))->row();
        if (!$row) {
            $defaults = $this->defaults($type);
            if (!$this->validate($type, $defaults)) {
                throw new RuntimeException('Invalid initial print layout.');
            }
            $value = json_encode($defaults, JSON_THROW_ON_ERROR);
            // First initialization wins, including when two laptops initialize together.
            $ok = $this->db->query(
                'INSERT INTO site_builder_settings (setting, value, is_array) VALUES (?, ?, 1) ON DUPLICATE KEY UPDATE setting = VALUES(setting)',
                array($setting, $value)
            );
            if (!$ok) {
                throw new RuntimeException('Cannot initialize print layout.');
            }
            $row = $this->db->get_where('site_builder_settings', array('setting' => $setting))->row();
        }
        if (!$row) {
            throw new RuntimeException('Cannot read print layout.');
        }
        $config = json_decode($row->value, true, 512, JSON_THROW_ON_ERROR);
        if (!$this->validate($type, $config)) {
            throw new RuntimeException('Invalid persisted print layout.');
        }
        return $this->snapshots[$type] = array('config' => $config, 'revision' => hash('sha256', $row->value), 'value' => $row->value);
    }

    private function defaults($type)
    {
        if ($type === 'id_card') {
            $this->load->library('Id_card_layout_library');
            return $this->id_card_layout_library->defaults();
        }
        $config = array();
        include APPPATH . 'config/print/sertifikat.php';
        return $config;
    }

    public function validate($type, $config)
    {
        $this->load->library('Id_card_layout_library');
        if ($type === 'id_card') {
            return $this->id_card_layout_library->validate($config);
        }
        if ($type !== 'certificate' || !is_array($config)) {
            return false;
        }
        $keys = array('font_family', 'font_weight', 'sertifikat_content_padding', 'sertifikat_content_text_align');
        foreach (array('nomor', 'nama', 'kategori', 'kontingen', 'sekolah', 'qrcode') as $element) {
            foreach (array('position', 'font_size', 'text_align', 'display') as $suffix) {
                $keys[] = $element . '_' . $suffix;
            }
        }
        if (count($config) !== count($keys) || array_diff(array_keys($config), $keys)) {
            return false;
        }
        foreach ($config as $key => $value) {
            if (!is_string($value) || $value === '' || strlen($value) > 256) {
                return false;
            }
            if ($key === 'font_family') {
                if (!preg_match('/\A[a-zA-Z0-9 ,\x27"-]+\z/D', $value)) {
                    return false;
                }
            } elseif (!$this->id_card_layout_library->css_value($key === 'sertifikat_content_padding' ? 'padding_position' : $key, $value)) {
                return false;
            }
        }
        return true;
    }

    public function save($type, $config, $revision)
    {
        if (!$this->validate($type, $config) || !is_string($revision) || !preg_match('/\A[a-f0-9]{64}\z/D', $revision)) {
            return array('status' => false, 'message' => 'Konfigurasi tata letak tidak valid.', 'code' => 422);
        }
        try {
            unset($this->snapshots[$type]);
            $current = $this->snapshot($type);
            if (!hash_equals($current['revision'], $revision)) {
                return array('status' => false, 'message' => 'Tata letak telah berubah. Muat ulang editor.', 'code' => 409);
            }
            $value = json_encode($config, JSON_THROW_ON_ERROR);
            // Compare original bytes in the UPDATE so concurrent saves cannot overwrite each other.
            $ok = $this->db->query(
                'UPDATE site_builder_settings SET value = ?, is_array = 1 WHERE setting = ? AND BINARY value = BINARY ?',
                array($value, self::SETTINGS[$type], $current['value'])
            );
            if (!$ok) {
                throw new RuntimeException('Cannot save print layout.');
            }
            $affected = $this->db->affected_rows();
            unset($this->snapshots[$type]);
            $saved = $this->snapshot($type);
            if ($affected === 0 && ($value !== $current['value'] || $saved['value'] !== $value)) {
                return array('status' => false, 'message' => 'Tata letak telah berubah. Muat ulang editor.', 'code' => 409);
            }
            return array('status' => true, 'message' => 'Tata letak berhasil disimpan ke database.', 'revision' => hash('sha256', $value), 'code' => 200);
        } catch (Throwable $error) {
            log_message('error', 'Print layout save: ' . $error->getMessage());
            return array('status' => false, 'message' => 'Gagal menyimpan tata letak ke database.', 'code' => 500);
        }
    }

    public function apply_certificate()
    {
        $this->config->set_item('print/sertifikat', $this->snapshot('certificate')['config']);
    }

    public function apply_id_card()
    {
        foreach ($this->snapshot('id_card')['config'] as $group => $config) {
            $this->config->set_item('print/id_card/' . $group, $config);
        }
    }
}
