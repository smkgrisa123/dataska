<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Auth extends CI_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['form_validation', 'session']);
        $this->load->helper(['url', 'form']);
    }

    public function index()
    {
        if ($this->session->userdata('logged_in')) {
            $this->_redirect_by_role(
                $this->session->userdata('role'),
                $this->session->userdata('is_wali_kelas')
            );
            return;
        }
        $this->load->view('auth/login');
    }

    public function proses()
    {
        $username = $this->input->post('username', true);
        $password = $this->input->post('password', true);
        $role     = $this->input->post('role', true);

        $user = $this->db->get_where('users', ['username' => $username])->row();

        if ($user) {
            if ($user->status !== 'Aktif') {
                $this->session->set_flashdata('error', 'Akun Anda tidak aktif! Silakan hubungi Administrator.');
                redirect('auth');
                return;
            }

            if ($password === $user->password || password_verify($password, $user->password)) {
                if ($user->role !== $role) {
                    $this->session->set_flashdata('error', 'Hak akses (role) yang Anda pilih tidak sesuai dengan akun ini!');
                    redirect('auth');
                    return;
                }

                $role_bersih = strtolower(trim((string) $user->role));
                $is_staf     = ($role_bersih === 'staf');

                // =====================================================================
                // CARI ID GTK / GURU HANYA JIKA BUKAN STAF (STAF BUKAN GURU/WALI KELAS)
                // =====================================================================
                $gtk_ids    = [];
                $rombel_ids = [];

                if (!$is_staf) {
                    if ($this->db->field_exists('guru_id', 'users') && !empty($user->guru_id)) {
                        $gtk_ids[] = (int) $user->guru_id;
                    } elseif ($this->db->field_exists('id_gtk', 'users') && !empty($user->id_gtk)) {
                        $gtk_ids[] = (int) $user->id_gtk;
                    }

                    $nama_asli    = strtolower(preg_replace('/\s+/', ' ', trim((string) $user->nama)));
                    $nama_tanpa_w = preg_replace('/w$/i', '', $nama_asli);
                    $user_asli    = strtolower(trim((string) $user->username));
                    $fields_guru  = $this->db->list_fields('guru');

                    $this->db->select('id');
                    $this->db->from('guru');
                    $this->db->group_start();

                    foreach (['nama_lengkap', 'nama', 'nama_ptk', 'nama_guru', 'gelar_nama', 'nama_wajib_pajak'] as $col_nama) {
                        if (in_array($col_nama, $fields_guru, true)) {
                            if ($nama_asli !== '') {
                                $this->db->or_where("LOWER(TRIM($col_nama))", $nama_asli);
                                $this->db->or_like("LOWER($col_nama)", $nama_asli, 'both');
                            }
                            if ($nama_tanpa_w !== '' && $nama_tanpa_w !== $nama_asli) {
                                $this->db->or_like("LOWER($col_nama)", $nama_tanpa_w, 'both');
                            }
                        }
                    }

                    foreach (['nik', 'nuptk', 'nip', 'username', 'email'] as $col_id) {
                        if (in_array($col_id, $fields_guru, true) && $user_asli !== '') {
                            $this->db->or_where("LOWER(TRIM($col_id))", $user_asli);
                        }
                    }

                    $this->db->group_end();
                    $gurus = $this->db->get()->result();

                    foreach ($gurus as $g) {
                        $gtk_ids[] = (int) $g->id;
                    }

                    $gtk_ids = array_values(array_unique(array_filter($gtk_ids)));

                    // =====================================================================
                    // AMBIL SEMUA ROMBEL YANG DITUGASKAN KEPADA GTK TERSEBUT
                    // =====================================================================
                    if (!empty($gtk_ids) && $this->db->table_exists('rombel') && $this->db->field_exists('id_gtk', 'rombel')) {
                        $rows_rombel = $this->db->select('id')
                            ->from('rombel')
                            ->where_in('id_gtk', $gtk_ids)
                            ->get()
                            ->result();

                        foreach ($rows_rombel as $r) {
                            $rombel_ids[] = (int) $r->id;
                        }
                    }

                    $rombel_ids = array_values(array_unique($rombel_ids));
                }

                $is_wali_kelas  = !$is_staf && (($role_bersih === 'wali_kelas') || !empty($rombel_ids));
                $rombel_id_wali = !empty($rombel_ids) ? $rombel_ids[0] : null;
                $primary_gtk_id = !empty($gtk_ids) ? $gtk_ids[0] : null;

                $this->session->set_userdata([
                    'id'            => $user->id,
                    'guru_id'       => $primary_gtk_id,
                    'gtk_id'        => $primary_gtk_id,
                    'nama'          => $user->nama,
                    'username'      => $user->username,
                    'role'          => $user->role,
                    'is_wali_kelas' => $is_wali_kelas,
                    'rombel_id'     => $rombel_id_wali,
                    'rombel_ids'    => $rombel_ids,
                    'logged_in'     => TRUE
                ]);

                $role_label = $is_wali_kelas ? 'Wali Kelas' : ucwords(str_replace('_', ' ', $user->role));
                $this->session->set_flashdata('success', 'Selamat datang kembali, ' . $user->nama . '! Anda berhasil login sebagai ' . $role_label);

                $this->_redirect_by_role($user->role, $is_wali_kelas);
            } else {
                $this->session->set_flashdata('error', 'Password yang Anda masukkan salah!');
                redirect('auth');
            }
        } else {
            $this->session->set_flashdata('error', 'Username tidak ditemukan di sistem!');
            redirect('auth');
        }
    }

    private function _redirect_by_role($role, $is_wali_kelas = false)
    {
        $role_bersih = strtolower(trim((string) $role));

        if ($role_bersih === 'administrator' || $role_bersih === 'staf' || $role_bersih === 'wali_kelas' || $is_wali_kelas) {
            redirect('dashboard');
        } else {
            redirect('akses');
        }
    }

    public function logout()
    {
        $this->session->sess_destroy();
        redirect('auth');
    }
}
