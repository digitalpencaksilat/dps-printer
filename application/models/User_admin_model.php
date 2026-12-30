<?php
defined('BASEPATH') or exit('No direct script access allowed');

class User_admin_model extends CI_Model
{

    public function login()
    {
        $hash = $this->db->select('password')
            ->where('username', $this->input->post('username'))
            ->get('admin')
            ->result();


        $password_on_db = $this->cek_password($this->input->post('password'), $hash);
        if ($password_on_db != false) {
            $query = $this->db->where('username', $this->input->post('username'))
                ->where('password', $password_on_db)
                ->get('admin');

            if ($this->db->affected_rows() > 0) {
                $array = array(
                    'level' => $query->row('level'),
                    'username' => $query->row('username'),
                    'nama' => $query->row('nama'),
                    'foto' => $query->row('foto'),
                    'id_admin' => $query->row('id_admin')
                );
                $this->session->set_userdata($array);
                return $query->row('level');
            } else {
                return false;
            }
        } else {
            return false;
        }
    }

    public function create_password($password)
    {
        $options = [
            'cost' => 10 // the default cost is 10
        ];
        return password_hash($password, PASSWORD_BCRYPT, $options);
    }

    public function cek_password($password, $hash)
    {
        foreach ($hash as $data) {
            if (password_verify($password, $data->password)) {
                return $data->password;
            }
        }
        // Jika tidak ada yang cocok
        return false;
    }

    public function ganti_password()
    {
        $data = array(
            "password" => password_hash($this->input->post('password'), PASSWORD_BCRYPT, ['cost' => 10])
        );
        $this->db->where('id_admin', $this->session->userdata('id_admin'))
            ->update('admin', $data);

        if ($this->db->affected_rows() > 0) {
            return true;
        } else {
            return false;
        }
    }


    public function get($where = null)
    {
        $data = $this->db->select();
        if ($where !== null) {
            if (is_array($where)) {
                $data = $data->where($where);
            } else {
                $data = $data->where(["admin.id_admin" => $where]);
            }
        }
        return $data->get('admin')->result();
    }
}
    


/* End of file User_admin_model.php and path /application/models/users/User_admin_model.php */
