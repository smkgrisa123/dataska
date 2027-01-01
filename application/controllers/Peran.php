<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Peran extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('Peran_model');
    }

    public function index()
    {
        $data['title'] = 'Manajemen Peran';
        $data['peran'] = $this->Peran_model->get_all();

        $this->load->view('template/header', $data);
        $this->load->view('peran/index', $data);
        $this->load->view('template/footer');
    }

    public function simpan()
    {
        $data = [
            'nama_peran' => $this->input->post('nama_peran', true),
        ];

        $this->Peran_model->insert($data);
        $this->session->set_flashdata('success', 'Data peran berhasil ditambahkan.');
        redirect('peran');
    }

    public function update($id)
    {
        $data = [
            'nama_peran' => $this->input->post('nama_peran', true),
        ];

        $this->Peran_model->update($id, $data);
        $this->session->set_flashdata('success', 'Data peran berhasil diperbarui.');
        redirect('peran');
    }

    public function hapus($id)
    {
        $this->Peran_model->delete($id);
        $this->session->set_flashdata('success', 'Data peran berhasil dihapus.');
        redirect('peran');
    }
}
