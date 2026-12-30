<?php
defined('BASEPATH') OR exit('No direct script access allowed');

class MY_Model extends CI_Model
{
    public function __construct(){ parent::__construct(); }

    public function select(){ return $this->db->select(); }

    public function create($data){
        $this->db->insert($this->table, $data);
        return $this->db->insert_id();
    }
    public function update($where, $data){
        if(is_array($where)) $this->db->where($where)->update($this->table,$data);
        elseif(is_numeric($where)) $this->db->where([$this->primary_key=>$where])->update($this->table,$data);
        else $this->db->where($where,$where)->update($this->table,$data);
        return true;
    }
    public function delete($where){
        if(is_array($where)) $this->db->where($where)->delete($this->table);
        elseif(is_numeric($where)) $this->db->where([$this->primary_key=>$where])->delete($this->table);
        else $this->db->where($where,NULL,false)->delete($this->table);
        return true;
    }
    public function fetch($where,$group_by,$having,$order_by,$limit){
        $query=$this->select();
        if($where!==null){
            if(is_array($where)) $query=$query->where($where);
            elseif(is_numeric($where)) $query=$query->where([$this->primary_key=>$where]);
            else $query=$query->where($where,NULL,false);
        }
        if($group_by!==null) $query=$query->group_by($group_by);
        elseif(isset($this->group_by)) $query=$query->group_by($this->group_by);
        if($having!==null) $query=$query->having($having);
        elseif(isset($this->having)) $query=$query->having($this->having);
        if($order_by!==null) $query=$query->order_by($order_by);
        elseif(isset($this->order_by)) $query=$query->order_by($this->order_by);
        if($limit!==null){
            if(is_numeric($limit)) $query=$query->limit($limit);
            elseif(is_array($limit)) $query=$query->limit($limit[0],$limit[1]);
        }
        return $query->get($this->table);
    }
    public function get($where=null,$group_by=null,$having=null,$order_by=null,$limit=null){
        return $this->fetch($where,$group_by,$having,$order_by,$limit)->result();
    }
    public function find($where=null,$group_by=null,$having=null,$order_by=null,$limit=null){
        $res=$this->fetch($where,$group_by,$having,$order_by,$limit);
        return $res->row();
    }
}
