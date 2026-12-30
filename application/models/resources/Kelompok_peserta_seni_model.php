<?php

defined('BASEPATH') or exit('No direct script access allowed');

class Kelompok_peserta_seni_model extends MY_Model
{

	protected $table;
	protected $primary_key;

	public function __construct()
	{
		parent::__construct();
		$this->table = 'kelompok_peserta_seni';
		$this->primary_key = 'kelompok_peserta_seni.id_kelompok_peserta_seni';
		$this->order_by = 'anggota_kelompok_peserta_seni ASC';
	}

	public function create_with_child_table($kelompok_peserta_seni, $pendaftar)
	{
		/**
		 * !!! Fungsi ini sekaligus menginsert ke tabel peserta seni
		 */
		$this->db->trans_begin();
		if (!$this->db->insert('kelompok_peserta_seni', $kelompok_peserta_seni)) {
			$this->db->trans_rollback();
			return false;
		}
		$id_kelompok_peserta_seni = $this->db->insert_id();

		if ((int) $id_kelompok_peserta_seni > 0) {

			//MENGINPUT DATA PESERTA SENI SESUAI JUMLAH YANG DIPILIH
			foreach ($pendaftar as $key => $id_pendaftar) {
				$peserta_seni = [
					'id_pendaftar' => $id_pendaftar,
					'id_kelompok_peserta_seni' => $id_kelompok_peserta_seni
				];

				if ($this->Peserta_seni_model->create($peserta_seni) != true) {
					$this->db->trans_rollback();
					return false;
				}
			}

			$kompetisi_seni = $this->Kompetisi_seni_model->find($kelompok_peserta_seni['id_kompetisi_seni']);
			if ($this->Sub_kategori_seni_model->otomatis_menambahkan_pool($kompetisi_seni->id_sub_kategori_seni) == false) {
				$this->db->trans_rollback();
				return false;
			}

			if ($this->db->trans_status()) {
				return $this->db->trans_commit() ? $id_kelompok_peserta_seni : false;
			}
		}
		$this->db->trans_rollback();
		return false;
	}

	public function update_kategori($id, $data)
	{
		return $this->db->where($this->primary_key, (int) $id)->update($this->table, $data);
	}

	public function undur_diri($id)
	{
		return $this->db->where($this->primary_key, (int) $id)->delete($this->table) && $this->db->affected_rows() === 1;
	}

	public function select()
	{
		return
			$this->db->select("*, 
           (SELECT status_pembayaran 
            FROM pembayaran 
            WHERE kelompok_peserta_seni.id_pembayaran = pembayaran.id_pembayaran
           ) AS status_pembayaran,

           (SELECT DATE_FORMAT(tanggal_pembayaran, '%a, %d %M %Y') 
            FROM pembayaran 
            WHERE kelompok_peserta_seni.id_pembayaran = pembayaran.id_pembayaran
           ) AS tanggal_pembayaran,

           (SELECT GROUP_CONCAT(pendaftar.nama_pendaftar ORDER BY pendaftar.nama_pendaftar, pendaftar.id_pendaftar SEPARATOR ',<br>')
            FROM pendaftar
            JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
            WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS anggota_kelompok_peserta_seni,

           (SELECT GROUP_CONCAT(COALESCE(pendaftar.nomor_induk_kependudukan, '') ORDER BY pendaftar.nama_pendaftar, pendaftar.id_pendaftar SEPARATOR ',<br>')
            FROM pendaftar
            JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
            WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS nomor_induk_kependudukan,

           (SELECT GROUP_CONCAT(COALESCE(pendaftar.nomor_kartu_keluarga, '') ORDER BY pendaftar.nama_pendaftar, pendaftar.id_pendaftar SEPARATOR ',<br>')
            FROM pendaftar
            JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
            WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS nomor_kartu_keluarga,

           (SELECT DISTINCT GROUP_CONCAT(
                TIMESTAMPDIFF(YEAR, pendaftar.tanggal_lahir, CURDATE())
                SEPARATOR ',<br>'
            )  
            FROM pendaftar 
            JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
            WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS umur_anggota_kelompok_peserta_seni,

           (SELECT COUNT(*) 
            FROM peserta_seni 
            WHERE id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS jumlah_peserta_seni,

           (SELECT COUNT(*) 
            FROM kelompok_peserta_seni kps2 
            WHERE kps2.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni
           ) AS jumlah_kelompok_peserta_seni,

           (SELECT jenis_medali 
            FROM perolehan_medali_seni 
            WHERE perolehan_medali_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS jenis_medali,

           (SELECT COUNT(*) 
            FROM kelompok_peserta_seni 
            JOIN pembayaran ON kelompok_peserta_seni.id_pembayaran = pembayaran.id_pembayaran
            WHERE id_kompetisi_seni = kompetisi_seni.id_kompetisi_seni 
            AND status_pembayaran = 'lunas'
           ) AS jumlah_kelompok_peserta_seni_lunas,

           (SELECT DISTINCT GROUP_CONCAT(pendaftar.nama_sekolah SEPARATOR ',<br>')
            FROM pendaftar 
            JOIN peserta_seni ON peserta_seni.id_pendaftar = pendaftar.id_pendaftar
            WHERE peserta_seni.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni
           ) AS nama_sekolah,
           kelompok_peserta_seni.id_pembayaran AS id_pembayaran
        ")
			->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
			->join('kompetisi_seni', 'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
			->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
			->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
			->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia');
	}

	public function get_datatable($search = '', $order_column = 'anggota.anggota_kelompok_peserta_seni', $order_direction = 'ASC', $limit = 25, $offset = 0)
	{
		$this->build_datatable_query($search);
		foreach (is_array($order_column) ? $order_column : [$order_column => $order_direction] as $column => $direction) {
			$this->db->order_by($column, $direction === 'DESC' ? 'DESC' : 'ASC');
		}
		$this->db->order_by('kelompok_peserta_seni.id_kelompok_peserta_seni', 'ASC');

		if ($limit >= 0) {
			$this->db->limit($limit, $offset);
		}

		return $this->db->get()->result();
	}

	public function count_datatable($search = '')
	{
		if (trim((string) $search) === '') {
			return (int) $this->db
				->from('kelompok_peserta_seni')
				->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
				->join('kompetisi_seni', 'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
				->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
				->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
				->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
				->count_all_results();
		}

		$this->build_datatable_query($search, true);

		return (int) $this->db->count_all_results();
	}

	private function build_datatable_query($search = '', $count_only = false)
	{
		$anggota_query = "(
			SELECT
				peserta_seni.id_kelompok_peserta_seni,
				GROUP_CONCAT(pendaftar.nama_pendaftar ORDER BY pendaftar.nama_pendaftar, pendaftar.id_pendaftar SEPARATOR ',<br>') AS anggota_kelompok_peserta_seni,
				GROUP_CONCAT(COALESCE(pendaftar.nomor_induk_kependudukan, '') ORDER BY pendaftar.nama_pendaftar, pendaftar.id_pendaftar SEPARATOR ',<br>') AS nomor_induk_kependudukan,
				GROUP_CONCAT(COALESCE(pendaftar.nomor_kartu_keluarga, '') ORDER BY pendaftar.nama_pendaftar, pendaftar.id_pendaftar SEPARATOR ',<br>') AS nomor_kartu_keluarga,
				GROUP_CONCAT(DISTINCT pendaftar.nama_sekolah ORDER BY pendaftar.nama_sekolah SEPARATOR ',<br>') AS nama_sekolah
			FROM peserta_seni
			JOIN pendaftar ON pendaftar.id_pendaftar = peserta_seni.id_pendaftar
			GROUP BY peserta_seni.id_kelompok_peserta_seni
		) anggota";

		if ($count_only) {
			$this->db->from('kelompok_peserta_seni');
		} else {
			$this->db->select([
				'kelompok_peserta_seni.id_kelompok_peserta_seni',
				'kelompok_peserta_seni.id_kompetisi_seni',
				'kelompok_peserta_seni.nomor_undi',
				'anggota.anggota_kelompok_peserta_seni',
				'anggota.nomor_induk_kependudukan',
				'anggota.nomor_kartu_keluarga',
				'anggota.nama_sekolah',
				'kontingen.nama_kontingen',
				'kontingen.provinsi',
				'kategori_usia.nama_kategori_usia',
				'kategori_usia.jenis_kelamin',
				'sub_kategori_seni.jenis_seni',
				'sub_kategori_seni.nama_seni',
				'kompetisi_seni.nomor_pool',
				'sub_kategori_seni.sistem_penampilan',
				'pembayaran.status_pembayaran',
			], false)->from('kelompok_peserta_seni');
		}

		$this->db
			->join($anggota_query, 'anggota.id_kelompok_peserta_seni = kelompok_peserta_seni.id_kelompok_peserta_seni', 'left', false)
			->join('kontingen', 'kontingen.id_kontingen = kelompok_peserta_seni.id_kontingen')
			->join('kompetisi_seni', 'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
			->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
			->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
			->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
			->join('pembayaran', 'pembayaran.id_pembayaran = kelompok_peserta_seni.id_pembayaran', 'left');

		$this->apply_datatable_search($search);

		return $this->db;
	}

	private function apply_datatable_search($search)
	{
		$search = trim((string) $search);
		if ($search === '') {
			return;
		}

		$escaped = $this->db->escape_like_str($search);
		$status_search = stripos('menunggu konfirmasi', $search) !== false ? 'menunggu' : $search;
		$searches_unpaid = stripos('belum lunas', $search) !== false;
		$searches_paid = strtolower($search) === 'lunas';
		$this->db->group_start()
			->like('anggota.anggota_kelompok_peserta_seni', $search)
			->or_like('kontingen.nama_kontingen', $search)
			->or_like('kontingen.provinsi', $search)
			->or_like('anggota.nama_sekolah', $search)
			->or_like('anggota.nomor_induk_kependudukan', $search)
			->or_like('anggota.nomor_kartu_keluarga', $search)
			->or_like('kategori_usia.nama_kategori_usia', $search)
			->or_like('kategori_usia.jenis_kelamin', $search)
			->or_like('sub_kategori_seni.jenis_seni', $search)
			->or_like('sub_kategori_seni.nama_seni', $search)
			->or_like('kompetisi_seni.nomor_pool', $search)
			->or_like('kelompok_peserta_seni.nomor_undi', $search);
		if ($searches_paid) {
			$this->db->or_where('pembayaran.status_pembayaran', 'lunas');
		} else {
			$this->db->or_like('pembayaran.status_pembayaran', $status_search);
		}
		if ($searches_unpaid) {
			$this->db->or_where('pembayaran.id_pembayaran IS NULL', null, false)
				->or_where('pembayaran.status_pembayaran', 'belum_lunas');
		}
		$this->db->group_end();
	}



	public function get_rincian_jumlah_kelompok_peserta_seni()
	{
		return $this->db->select('COUNT(*) as jumlah_kelompok_peserta_seni, kategori_usia.nama_kategori_usia')
			->join('kompetisi_seni', 'kompetisi_seni.id_kompetisi_seni = kelompok_peserta_seni.id_kompetisi_seni')
			->join('sub_kategori_seni', 'sub_kategori_seni.id_sub_kategori_seni = kompetisi_seni.id_sub_kategori_seni')
			->join('kategori_lomba', 'kategori_lomba.id_kategori_lomba = sub_kategori_seni.id_kategori_lomba')
			->join('kategori_usia', 'kategori_usia.id_kategori_usia = kategori_lomba.id_kategori_usia')
			->order_by('min_umur')
			->group_by('kategori_usia.nama_kategori_usia')
			->get('kelompok_peserta_seni')
			->result_array();
	}

	public function create_penampilan_seni($id_kelompok_peserta_seni, $babak = 'final')
	{
		/**
		 * !!! Method ini belum dapat mengatur sistem penampilan mode battle / PERSILAT
		 */
		$kelompok_peserta_seni = $this->Kelompok_peserta_seni_model->find($id_kelompok_peserta_seni);
		if ($kelompok_peserta_seni !== NULL) {
			if ($kelompok_peserta_seni->sistem_penampilan == 'battle') {
				return $this->Penampilan_seni_model->create(['id_kelompok_peserta_seni' => $id_kelompok_peserta_seni, 'babak' => NULL]);
			} else {
				return $this->Penampilan_seni_model->create(['id_kelompok_peserta_seni' => $id_kelompok_peserta_seni, 'babak' => $babak]);
			}
		} else {
			log_message('error', 'kelompok_peserta_seni tidak ditemukan, Kelompok_peserta_seni_model->create_penampilan_seni($id_kelompok_peserta_seni = ' . $id_kelompok_peserta_seni . ')');
			return false;
		}
	}
}
