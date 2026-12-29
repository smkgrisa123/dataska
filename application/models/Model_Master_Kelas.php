<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Model_Master_Kelas extends CI_Model
{
    public function get_all()
    {
        $this->db->order_by("
        CASE
            WHEN nama_kelas LIKE 'XII %' OR nama_kelas = 'XII' THEN 3
            WHEN nama_kelas LIKE 'XI %'  OR nama_kelas = 'XI'  THEN 2
            WHEN nama_kelas LIKE 'X %'   OR nama_kelas = 'X'   THEN 1
            ELSE 4
        END
    ", 'ASC', FALSE);
        $this->db->order_by('nama_kelas', 'ASC');

        return $this->db->get('master_kelas')->result();
    }

    public function get_by_id($id)
    {
        return $this->db->get_where('master_kelas', ['id' => $id])->row();
    }

    public function insert($data)
    {
        return $this->db->insert('master_kelas', $data);
    }

    public function update($id, $data)
    {
        $this->db->where('id', $id);
        return $this->db->update('master_kelas', $data);
    }

    public function delete($id)
    {
        $this->db->where('id', $id);
        return $this->db->delete('master_kelas');
    }
}
