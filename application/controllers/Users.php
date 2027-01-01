<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Users extends MY_Controller // Dilindungi oleh akses login/admin
{
    public function __construct()
    {
        parent::__construct();
        $this->load->library(['form_validation', 'session']);
        $this->load->helper(['url', 'form']);
    }

    // 1. READ (Tampil Data & Data Pendukung untuk Modal)
    public function index()
    {
        $data['title']      = 'Manajemen Hak Akses - DATASKA';
        $data['users']      = $this->db->get('users')->result();
        $data['list_peran'] = $this->db->get('peran')->result();

        // Ambil PTK beserta peran penugasannya
        $this->db->select('guru.id as guru_id, guru.nama_lengkap, peran.nama_peran');
        $this->db->from('guru');
        $this->db->join('guru_penugasan', 'guru_penugasan.guru_id = guru.id', 'inner');
        $this->db->join('peran', 'peran.id = guru_penugasan.peran_id', 'inner');
        $data['list_ptk'] = $this->db->get()->result();

        // Ambil data guru untuk pencocokan id_gtk <-> nama_lengkap
        $guru_rows       = $this->db->get('guru')->result();
        $guru_by_id      = [];
        $guru_id_by_name = [];
        foreach ($guru_rows as $g) {
            $gid = (string) $g->id;
            $guru_by_id[$gid] = $g->nama_lengkap;
            $guru_id_by_name[strtolower(trim($g->nama_lengkap))] = $gid;
        }

        // Ambil data rombel lengkap dengan join
        $this->db->select('rombel.*, tingkat.nama as nama_tingkat, master_kelas.nama_kelas');
        $this->db->from('rombel');
        $this->db->join('tingkat', 'tingkat.id = rombel.id_tingkat', 'left');
        $this->db->join('master_kelas', 'master_kelas.id = rombel.id_master_kelas', 'left');
        $this->db->order_by('rombel.id', 'ASC');
        $data['master_rombel'] = $this->db->get()->result();

        // Mapping nama user per id & daftar username yang sudah ada
        $user_names         = [];
        $existing_usernames = [];
        foreach ($data['users'] as $u) {
            $uid = (string) $u->id;
            $user_names[$uid] = $u->nama;

            $uname = strtolower(trim((string) $u->username));
            if ($uname !== '') {
                $existing_usernames[] = $uname;
            }
        }

        // Mapping rombel per id_gtk (guru.id atau users.id), nama rombel, & pemilik
        $rombel_by_gtk       = [];
        $rombel_names_by_gtk = [];
        $rombel_owner_map    = [];
        $rombel_by_ptk_name  = [];
        $ptk_owner_keys      = [];

        foreach ($data['master_rombel'] as $r) {
            $label = $r->nama_kelas ?: trim(($r->nama_tingkat ?? '') . ' ' . ($r->nama ?? ''));
            if (!empty($r->id_gtk)) {
                $gtk_key    = (string) $r->id_gtk;
                $owner_name = $guru_by_id[$gtk_key] ?? ($user_names[$gtk_key] ?? 'GTK #' . $gtk_key);
                $name_key   = strtolower(trim($owner_name));

                $rombel_by_gtk[$gtk_key][]         = (string) $r->id;
                $rombel_names_by_gtk[$gtk_key][]   = $label;
                $rombel_owner_map[(string) $r->id] = [
                    'gtk_id' => $gtk_key,
                    'nama'   => $owner_name,
                ];

                if ($name_key !== '') {
                    $rombel_by_ptk_name[$name_key][] = (string) $r->id;
                    $ptk_owner_keys[] = $name_key;
                }
            }
        }

        foreach ($rombel_by_ptk_name as $k => $arr) {
            $rombel_by_ptk_name[$k] = array_values(array_unique($arr));
        }

        $data['rombel_by_gtk']       = $rombel_by_gtk;
        $data['rombel_names_by_gtk'] = $rombel_names_by_gtk;
        $data['rombel_owner_map']    = $rombel_owner_map;
        $data['rombel_by_ptk_name']  = $rombel_by_ptk_name;
        $data['guru_id_by_name']     = $guru_id_by_name;
        $data['ptk_owner_keys']      = array_values(array_unique($ptk_owner_keys));
        $data['existing_usernames']  = array_values(array_unique($existing_usernames));

        $this->load->view('template/header', $data);
        $this->load->view('users/index', $data);
        $this->load->view('template/footer');
    }

    // 2. CREATE (Hanya buat akun users; penugasan rombel tetap diatur di menu Rombel)
    public function simpan()
    {
        $nama     = $this->input->post('nama', true);
        $username = $this->input->post('username', true);
        $password = $this->input->post('password', true);
        $role     = $this->input->post('role', true);

        $this->form_validation->set_rules('nama', 'Nama', 'required|trim');
        $this->form_validation->set_rules(
            'username',
            'Username',
            'required|trim|is_unique[users.username]',
            ['is_unique' => 'Username tersebut sudah digunakan. Silakan pilih username lain.']
        );
        $this->form_validation->set_rules('password', 'Password', 'required|trim|min_length[5]');
        $this->form_validation->set_rules('role', 'Peran', 'required');

        if ($this->form_validation->run() == FALSE) {
            $this->session->set_flashdata('error', validation_errors());
            redirect('users');
            return;
        }

        $data_user = [
            'nama'     => $nama,
            'username' => $username,
            'password' => password_hash($password, PASSWORD_DEFAULT),
            'role'     => $role,
            'status'   => 'Aktif'
        ];

        $this->db->insert('users', $data_user);

        $this->session->set_flashdata('success', 'Pengguna baru berhasil ditambahkan!');
        redirect('users');
    }

    // 3. EDIT (Ubah data akun users tanpa mengubah tabel rombel)
    // 3. EDIT (Ubah data akun users termasuk username, dengan cek duplikat)
    public function edit($id)
    {
        $nama     = $this->input->post('nama', true);
        $username = trim((string) $this->input->post('username', true));
        $password = $this->input->post('password', true);
        $role     = $this->input->post('role', true);
        $status   = $this->input->post('status', true);

        if ($username === '') {
            $this->session->set_flashdata('error', 'Username wajib diisi.');
            redirect('users');
            return;
        }

        // Cek apakah username sudah dipakai oleh user lain
        $this->db->where('LOWER(TRIM(username)) =', strtolower($username));
        $this->db->where('id !=', (int) $id);
        $existing = $this->db->get('users')->row();

        if ($existing) {
            $this->session->set_flashdata('error', 'Username tersebut sudah digunakan oleh pengguna lain.');
            redirect('users');
            return;
        }

        $data_update = [
            'nama'     => $nama,
            'username' => $username,
            'role'     => $role,
            'status'   => $status
        ];

        if (!empty($password)) {
            $data_update['password'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $this->db->where('id', $id);
        $this->db->update('users', $data_update);

        $this->session->set_flashdata('success', 'Data pengguna berhasil diperbarui!');
        redirect('users');
    }

    // 4. HAPUS (Hapus akun users tanpa menghapus penugasan rombel)
    public function hapus($id)
    {
        $this->db->where('id', $id);
        $this->db->delete('users');

        $this->session->set_flashdata('success', 'Pengguna berhasil dihapus dari sistem!');
        redirect('users');
    }
}
