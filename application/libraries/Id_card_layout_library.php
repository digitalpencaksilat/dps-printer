<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Id_card_layout_library
{
	private const KEYS = array(
		'foto_atlet' => array('photo_position', 'photo_width', 'photo_height', 'photo_display'),
		'nama_atlet' => array('athlete_name_position', 'athlete_name_container_width', 'athlete_name_font_size', 'athlete_name_text_transform', 'athlete_name_text_align', 'athlete_name_display', 'athlete_name_font_weight', 'athlete_name_white_space', 'athlete_name_color'),
		'nama_kontingen' => array('contingent_name_position', 'contingent_name_container_width', 'contingent_name_font_size', 'contingent_name_text_transform', 'contingent_name_text_align', 'contingent_name_display', 'contingent_name_font_weight', 'contingent_name_white_space', 'contingent_name_color'),
		'qrcode' => array('qrcode_display', 'qrcode_position', 'qrcode_size'),
		'pertandingan' => array('match_category_position', 'match_category_container_width', 'match_category_font_size', 'match_category_text_transform', 'match_category_text_align', 'match_category_display', 'match_category_font_weight', 'match_category_white_space', 'match_category_color', 'matches_table_display', 'matches_table_width', 'matches_table_position', 'matches_table_font_size', 'matches_table_position_text_align', 'matches_table_font_weight', 'matches_table_color'),
	);
	private const DEFAULT_COLORS = array('athlete_name_color' => '#121111', 'contingent_name_color' => '#121111', 'match_category_color' => '#000000', 'matches_table_color' => '#000000');

	public function groups()
	{
		return array_keys(self::KEYS);
	}

	private function files()
	{
		$files = array();
		foreach ($this->groups() as $group) {
			$files[$group] = APPPATH . 'config/print/id_card/' . $group . '.php';
		}
		asort($files, SORT_STRING);
		return $files;
	}

	public function snapshot()
	{
		$ci =& get_instance();
		$ci->load->model('utilities/Print_layout_model');
		return $ci->Print_layout_model->snapshot('id_card');
	}

	public function defaults()
	{
		$layout = array();
		foreach ($this->files() as $group => $file) {
			$config = (static function ($path) {
				$config = array();
				include $path;
				return $config;
			})($file);
			foreach (self::KEYS[$group] as $key) {
				if (!isset($config[$key]) && isset(self::DEFAULT_COLORS[$key])) {
					$layout[$group][$key] = self::DEFAULT_COLORS[$key];
					continue;
				}
				if (!isset($config[$key]) || !is_scalar($config[$key])) {
					throw new RuntimeException('Invalid persisted layout.');
				}
				$layout[$group][$key] = (string) $config[$key];
			}
		}
		return $layout;
	}

	public function validate($layout)
	{
		if (!is_array($layout) || count($layout) !== count(self::KEYS) || array_diff(array_keys($layout), $this->groups())) {
			return false;
		}
		foreach (self::KEYS as $group => $keys) {
			if (!isset($layout[$group]) || !is_array($layout[$group]) || count($layout[$group]) !== count($keys) || array_diff(array_keys($layout[$group]), $keys)) {
				return false;
			}
			foreach ($keys as $key) {
				$value = $layout[$group][$key];
				if (!is_string($value) || strlen($value) > 256 || !$this->css_value($key, $value)) {
					return false;
				}
			}
		}
		return true;
	}

	public function css_value($key, $value)
	{
		if (substr($key, -6) === '_color') {
			return preg_match('/\A#[a-fA-F0-9]{6}\z/D', $value) === 1;
		}
		$enums = array(
			'display' => array('none', 'block', 'inline', 'inline-block', 'flex', 'inline-flex', 'grid', 'inline-grid', 'table', 'table-row', 'table-cell'),
			'text_transform' => array('none', 'uppercase', 'lowercase', 'capitalize'),
			'text_align' => array('left', 'right', 'center', 'justify', 'start', 'end'),
			'font_weight' => array('normal', 'bold', 'bolder', 'lighter', '100', '200', '300', '400', '500', '600', '700', '800', '900'),
			'white_space' => array('normal', 'nowrap', 'pre', 'pre-wrap', 'pre-line', 'break-spaces'),
		);
		foreach ($enums as $suffix => $allowed) {
			if (substr($key, -strlen($suffix)) === $suffix) {
				return in_array($value, $allowed, true);
			}
		}
		$number = '(?:[0-9]+(?:\.[0-9]+)?|\.[0-9]+)';
		$unit = '(?:px|cm|mm|in|pt|pc|em|rem|ex|ch|vw|vh|vmin|vmax|%)';
		if (substr($key, -9) === '_position') {
			$length = '(?:-?' . $number . $unit . '|0)';
			// Only flat addition/subtraction of lengths; no CSS functions or nested expressions.
			$calc = 'calc\(\s*' . $length . '(?:\s+[+-]\s+' . $length . ')+\s*\)';
			$inset = '(?:auto|' . $length . '|' . $calc . ')';
			return preg_match('/\A' . $inset . '(?:\s+' . $inset . '){0,3}\z/D', $value) === 1;
		}
		return preg_match('/\A(?:' . $number . $unit . '|0)\z/D', $value) === 1;
	}

	public function save($layout, $revision)
	{
		$ci =& get_instance();
		$ci->load->model('utilities/Print_layout_model');
		return $ci->Print_layout_model->save('id_card', $layout, $revision);
	}
}
