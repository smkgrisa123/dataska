<?php
defined('BASEPATH') or exit('No direct script access allowed');

class MY_Controller extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();

        // Cek apakah user sudah login
        if (!$this->session->userdata('logged_in')) {
            $this->session->set_flashdata('error', 'Silakan login terlebih dahulu.');
            redirect('auth');
            return;
        }

        // Ambil data role dan status wali kelas dari session
        $role          = strtolower(trim((string) $this->session->userdata('role')));
        $is_wali_kelas = (bool) $this->session->userdata('is_wali_kelas');

        // IZINKAN jika Administrator, Staf, atau Wali Kelas
        if ($role === 'administrator' || $role === 'staf' || $is_wali_kelas || $role === 'wali_kelas') {
            return; // Loloskan akses
        }

        // Jika bukan role yang diizinkan, tolak akses
        $this->session->set_flashdata('error', 'Akses ditolak! Anda tidak memiliki hak akses ke halaman tersebut.');
        redirect('akses');
    }
}
