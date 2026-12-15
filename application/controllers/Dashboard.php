<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Dashboard extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
    }

    public function index()
    {
        date_default_timezone_set('Asia/Jakarta');

        $data['title'] = 'Dashboard - DATASKA';

        $role       = strtolower(trim((string) $this->session->userdata('role')));
        $rombel_ids = $this->session->userdata('rombel_ids');
        $rombel_id  = $this->session->userdata('rombel_id');

        if (empty($rombel_ids) && !empty($rombel_id)) {
            $rombel_ids = [(int) $rombel_id];
        } elseif (!empty($rombel_ids) && is_array($rombel_ids)) {
            $rombel_ids = array_values(array_unique(array_map('intval', $rombel_ids)));
        } else {
            $rombel_ids = [];
        }

        // =====================================================================
        // [DIGUNAKAN BERSAMA: WALI KELAS & ADMINISTRATOR]
        // Ambil data profil sekolah agar tampil di dashboard wali kelas & admin
        // =====================================================================
        $tabel_sekolah = $this->db->table_exists('sekolah')
            ? 'sekolah'
            : ($this->db->table_exists('lembaga') ? 'lembaga' : null);
        $data['sekolah'] = $tabel_sekolah ? $this->db->get($tabel_sekolah)->row() : null;

        // Default agar aman jika view diakses role lain
        $data['log_staf']        = [];
        $data['jumlah_log_baru'] = 0;

        if ($role === 'wali_kelas') {
            // =================================================================
            // [KHUSUS WALI KELAS]
            // Hitung statistik siswa & rekap rombel khusus rombel bimbingan
            // =================================================================
            $kolom_rombel_siswa = $this->get_kolom_rombel_siswa();

            if (empty($rombel_ids)) {
                $rombel_ids = $this->get_rombel_ids_wali_kelas();
            }

            if (!empty($rombel_ids)) {
                $data['total_siswa'] = $this->db->from('siswa')
                    ->where_in($kolom_rombel_siswa, $rombel_ids)
                    ->where('status_validasi !=', 2)
                    ->where('status_validasi !=', 3)
                    ->count_all_results();

                $data['siswa_l'] = $this->db->from('siswa')
                    ->where_in($kolom_rombel_siswa, $rombel_ids)
                    ->where('jk', 'L')
                    ->where('status_validasi !=', 2)
                    ->where('status_validasi !=', 3)
                    ->count_all_results();

                $data['siswa_p'] = $this->db->from('siswa')
                    ->where_in($kolom_rombel_siswa, $rombel_ids)
                    ->where('jk', 'P')
                    ->where('status_validasi !=', 2)
                    ->where('status_validasi !=', 3)
                    ->count_all_results();

                $ada_mk = $this->db->table_exists('master_kelas') && $this->db->field_exists('id_master_kelas', 'rombel');
                $ada_nr = $this->db->field_exists('nama_rombel', 'rombel');

                $sel = 'rombel.id';
                if ($ada_mk && $ada_nr) {
                    $sel .= ', COALESCE(master_kelas.nama_kelas, rombel.nama_rombel) as nama_kelas';
                } elseif ($ada_mk) {
                    $sel .= ', master_kelas.nama_kelas as nama_kelas';
                } elseif ($ada_nr) {
                    $sel .= ', rombel.nama_rombel as nama_kelas';
                } else {
                    $sel .= ', CONCAT("Rombel ", rombel.id) as nama_kelas';
                }

                $this->db->select($sel);
                $this->db->from('rombel');
                if ($ada_mk) {
                    $this->db->join('master_kelas', 'master_kelas.id = rombel.id_master_kelas', 'left');
                }
                $this->db->where_in('rombel.id', $rombel_ids);
                $list_rombel = $this->db->get()->result();

                $nama_kelas = [];
                foreach ($list_rombel as $r) {
                    if (!empty($r->nama_kelas)) {
                        $nama_kelas[] = $r->nama_kelas;
                    }
                }
                $data['info_kelas']   = !empty($nama_kelas) ? implode(', ', $nama_kelas) : 'Bimbingan';
                $data['rekap_rombel'] = $this->get_rekap_rombel($rombel_ids);
            } else {
                $data['total_siswa']  = 0;
                $data['siswa_l']      = 0;
                $data['siswa_p']      = 0;
                $data['info_kelas']   = 'Belum Ditugaskan';
                $data['rekap_rombel'] = [];
            }
        } else {
            // =================================================================
            // [KHUSUS ADMINISTRATOR]
            // Statistik seluruh siswa, PTK/Tendik, rombel, rekap & log staf
            // =================================================================
            $data['total_siswa'] = $this->db->from('siswa')
                ->where('status_validasi !=', 2)
                ->where('status_validasi !=', 3)
                ->count_all_results();

            $data['siswa_l'] = $this->db->from('siswa')
                ->where('jk', 'L')
                ->where('status_validasi !=', 2)
                ->where('status_validasi !=', 3)
                ->count_all_results();

            $data['siswa_p'] = $this->db->from('siswa')
                ->where('jk', 'P')
                ->where('status_validasi !=', 2)
                ->where('status_validasi !=', 3)
                ->count_all_results();

            $data['jumlah_rombel'] = $this->db->table_exists('rombel')
                ? $this->db->count_all('rombel')
                : 0;

            $ptk_stats             = $this->hitung_ptk_tendik();
            $data['jumlah_ptk']    = $ptk_stats['ptk_total'];
            $data['ptk_l']         = $ptk_stats['ptk_l'];
            $data['ptk_p']         = $ptk_stats['ptk_p'];
            $data['jumlah_tendik'] = $ptk_stats['tendik_total'];
            $data['tendik_l']      = $ptk_stats['tendik_l'];
            $data['tendik_p']      = $ptk_stats['tendik_p'];

            $data['total_ptk_tendik'] = ($data['jumlah_ptk'] ?? 0) + ($data['jumlah_tendik'] ?? 0);
            $data['rekap_rombel']     = $this->get_rekap_rombel();
            $data['info_kelas']       = 'Administrator';

            if ($this->db->table_exists('log_aktivitas_staf')) {
                $data['log_staf'] = $this->db
                    ->order_by('created_at', 'DESC')
                    ->limit(20)
                    ->get('log_aktivitas_staf')
                    ->result();

                $data['jumlah_log_baru'] = $this->db
                    ->where('dibaca_admin', 0)
                    ->count_all_results('log_aktivitas_staf');
            }
        }

        $this->load->view('template/header', $data);
        $this->load->view('dashboard', $data);
        $this->load->view('template/footer');
    }

    public function tandai_log_dibaca()
    {
        $role = strtolower(trim((string) $this->session->userdata('role')));
        if ($role !== 'administrator') {
            redirect('dashboard');
        }

        if ($this->db->table_exists('log_aktivitas_staf')) {
            $this->db->update('log_aktivitas_staf', ['dibaca_admin' => 1]);
            $this->session->set_flashdata('success', 'Pemberitahuan aktivitas staf telah ditandai sudah dibaca.');
        }

        redirect('dashboard');
    }

    private function get_kolom_rombel_siswa()
    {
        if (!$this->db->table_exists('siswa')) {
            return 'rombel_id';
        }

        foreach (['rombel_id', 'id_rombel', 'kelas_id', 'id_kelas'] as $col) {
            if ($this->db->field_exists($col, 'siswa')) {
                return $col;
            }
        }

        return 'rombel_id';
    }

    private function get_rombel_ids_wali_kelas()
    {
        if (!$this->db->table_exists('rombel') || !$this->db->field_exists('id_gtk', 'rombel')) {
            return [];
        }

        $gtk_ids     = [];
        $session_gtk = $this->session->userdata('gtk_id') ?? $this->session->userdata('guru_id');
        if (!empty($session_gtk)) {
            $gtk_ids[] = (int) $session_gtk;
        }

        if ($this->db->table_exists('guru')) {
            $nama_login   = strtolower(preg_replace('/\s+/', ' ', trim((string) $this->session->userdata('nama'))));
            $nama_tanpa_w = preg_replace('/w$/i', '', $nama_login);
            $user_login   = strtolower(trim((string) $this->session->userdata('username')));
            $fields_guru  = $this->db->list_fields('guru');

            $this->db->select('id')->from('guru')->group_start();
            foreach (['nama_lengkap', 'nama', 'nama_ptk', 'nama_guru', 'gelar_nama', 'nama_wajib_pajak'] as $col) {
                if (in_array($col, $fields_guru, true)) {
                    if ($nama_login !== '') {
                        $this->db->or_where("LOWER(TRIM($col))", $nama_login);
                        $this->db->or_like("LOWER($col)", $nama_login, 'both');
                    }
                    if ($nama_tanpa_w !== '' && $nama_tanpa_w !== $nama_login) {
                        $this->db->or_like("LOWER($col)", $nama_tanpa_w, 'both');
                    }
                }
            }
            foreach (['nik', 'nuptk', 'nip', 'username', 'email'] as $col_id) {
                if (in_array($col_id, $fields_guru, true) && $user_login !== '') {
                    $this->db->or_where("LOWER(TRIM($col_id))", $user_login);
                }
            }
            $this->db->group_end();

            foreach ($this->db->get()->result() as $g) {
                if (isset($g->id)) {
                    $gtk_ids[] = (int) $g->id;
                }
            }
        }

        $gtk_ids = array_values(array_unique(array_filter($gtk_ids)));
        if (empty($gtk_ids)) {
            return [];
        }

        $rows = $this->db->select('id')
            ->from('rombel')
            ->where_in('id_gtk', $gtk_ids)
            ->get()
            ->result();

        $rombel_ids = [];
        foreach ($rows as $row) {
            if (isset($row->id)) {
                $rombel_ids[] = (int) $row->id;
            }
        }

        return array_values(array_unique($rombel_ids));
    }

    private function hitung_ptk_tendik()
    {
        $res = [
            'ptk_total'    => 0,
            'ptk_l'        => 0,
            'ptk_p'        => 0,
            'tendik_total' => 0,
            'tendik_l'     => 0,
            'tendik_p'     => 0,
        ];

        $tabel_ptk = $this->db->table_exists('ptk') ? 'ptk' : ($this->db->table_exists('guru') ? 'guru' : null);

        if ($tabel_ptk) {
            $kolom_jk = $this->db->field_exists('jk', $tabel_ptk)
                ? 'jk'
                : ($this->db->field_exists('jenis_kelamin', $tabel_ptk) ? 'jenis_kelamin' : null);

            $kolom_jenis = $this->db->field_exists('jenis_ptk', $tabel_ptk)
                ? 'jenis_ptk'
                : ($this->db->field_exists('kategori', $tabel_ptk) ? 'kategori' : null);

            if ($kolom_jenis) {
                $this->db->from($tabel_ptk)
                    ->not_like($kolom_jenis, 'tendik', 'both')
                    ->not_like($kolom_jenis, 'tenaga kependidikan', 'both');
                $res['ptk_total'] = $this->db->count_all_results();

                if ($kolom_jk) {
                    $this->db->from($tabel_ptk)
                        ->not_like($kolom_jenis, 'tendik', 'both')
                        ->not_like($kolom_jenis, 'tenaga kependidikan', 'both')
                        ->where($kolom_jk, 'L');
                    $res['ptk_l'] = $this->db->count_all_results();

                    $this->db->from($tabel_ptk)
                        ->not_like($kolom_jenis, 'tendik', 'both')
                        ->not_like($kolom_jenis, 'tenaga kependidikan', 'both')
                        ->where($kolom_jk, 'P');
                    $res['ptk_p'] = $this->db->count_all_results();
                }

                $this->db->from($tabel_ptk)
                    ->group_start()
                    ->like($kolom_jenis, 'tendik', 'both')
                    ->or_like($kolom_jenis, 'tenaga kependidikan', 'both')
                    ->group_end();
                $res['tendik_total'] = $this->db->count_all_results();

                if ($kolom_jk) {
                    $this->db->from($tabel_ptk)
                        ->group_start()
                        ->like($kolom_jenis, 'tendik', 'both')
                        ->or_like($kolom_jenis, 'tenaga kependidikan', 'both')
                        ->group_end()
                        ->where($kolom_jk, 'L');
                    $res['tendik_l'] = $this->db->count_all_results();

                    $this->db->from($tabel_ptk)
                        ->group_start()
                        ->like($kolom_jenis, 'tendik', 'both')
                        ->or_like($kolom_jenis, 'tenaga kependidikan', 'both')
                        ->group_end()
                        ->where($kolom_jk, 'P');
                    $res['tendik_p'] = $this->db->count_all_results();
                }
            } else {
                $res['ptk_total'] = $this->db->count_all($tabel_ptk);
                if ($kolom_jk) {
                    $res['ptk_l'] = $this->db->where($kolom_jk, 'L')->from($tabel_ptk)->count_all_results();
                    $res['ptk_p'] = $this->db->where($kolom_jk, 'P')->from($tabel_ptk)->count_all_results();
                }
            }
        }

        if ($this->db->table_exists('tendik')) {
            $res['tendik_total'] = $this->db->count_all('tendik');
            $jk_tendik = $this->db->field_exists('jk', 'tendik')
                ? 'jk'
                : ($this->db->field_exists('jenis_kelamin', 'tendik') ? 'jenis_kelamin' : null);

            if ($jk_tendik) {
                $res['tendik_l'] = $this->db->where($jk_tendik, 'L')->from('tendik')->count_all_results();
                $res['tendik_p'] = $this->db->where($jk_tendik, 'P')->from('tendik')->count_all_results();
            }
        }

        return $res;
    }

    private function get_rekap_rombel($only_rombel_ids = null)
    {
        if (!$this->db->table_exists('rombel') || !$this->db->table_exists('siswa')) {
            return [];
        }

        if (is_array($only_rombel_ids) && empty($only_rombel_ids)) {
            return [];
        }

        $ada_master_kelas = $this->db->table_exists('master_kelas') && $this->db->field_exists('id_master_kelas', 'rombel');
        $ada_nama_rombel  = $this->db->field_exists('nama_rombel', 'rombel');
        $kolom_rombel_sw  = $this->get_kolom_rombel_siswa();

        $select_nama = 'rombel.id';
        if ($ada_master_kelas && $ada_nama_rombel) {
            $select_nama .= ', COALESCE(master_kelas.nama_kelas, rombel.nama_rombel) as nama_rombel';
        } elseif ($ada_master_kelas) {
            $select_nama .= ', master_kelas.nama_kelas as nama_rombel';
        } elseif ($ada_nama_rombel) {
            $select_nama .= ', rombel.nama_rombel as nama_rombel';
        } else {
            $select_nama .= ', CONCAT("Rombel ", rombel.id) as nama_rombel';
        }

        $this->db->select($select_nama . ',
        SUM(CASE WHEN siswa.jk = "L" AND siswa.status_validasi NOT IN (2, 3) THEN 1 ELSE 0 END) as jml_l,
        SUM(CASE WHEN siswa.jk = "P" AND siswa.status_validasi NOT IN (2, 3) THEN 1 ELSE 0 END) as jml_p,
        SUM(CASE WHEN siswa.status_validasi NOT IN (2, 3) THEN 1 ELSE 0 END) as jml_aktif,
        SUM(CASE WHEN siswa.status_validasi = 2 THEN 1 ELSE 0 END) as jml_lulus,
        0 as jml_mutasi,
        SUM(CASE WHEN siswa.status_validasi = 3 THEN 1 ELSE 0 END) as jml_keluar
    ', false);

        $this->db->from('rombel');
        if ($ada_master_kelas) {
            $this->db->join('master_kelas', 'master_kelas.id = rombel.id_master_kelas', 'left');
        }
        $this->db->join('siswa', "siswa.{$kolom_rombel_sw} = rombel.id", 'left');

        if (is_array($only_rombel_ids)) {
            $this->db->where_in('rombel.id', array_map('intval', $only_rombel_ids));
        }

        $this->db->group_by('rombel.id');
        $this->db->order_by('nama_rombel', 'ASC');

        return $this->db->get()->result();
    }

    private function _url_kembali()
    {
        $ref  = $this->input->server('HTTP_REFERER');
        $host = $this->input->server('HTTP_HOST');

        if (!empty($ref) && !empty($host)) {
            $parsed_host = parse_url($ref, PHP_URL_HOST);
            $parsed_port = parse_url($ref, PHP_URL_PORT);
            $full_host   = $parsed_host . ($parsed_port ? ':' . $parsed_port : '');

            if (strcasecmp($full_host, $host) === 0) {
                return $ref;
            }
        }

        return site_url('dashboard');
    }

    public function hapus_log($id = null)
    {
        $role = strtolower(trim((string) $this->session->userdata('role')));
        if ($role !== 'administrator') {
            show_error('Akses ditolak.', 403);
        }

        if ($this->db->table_exists('log_aktivitas_staf') && !empty($id)) {
            $this->db->where('id', (int) $id);
            $this->db->delete('log_aktivitas_staf');
            $this->session->set_flashdata('success', 'Pemberitahuan berhasil dihapus.');
        }

        redirect($this->_url_kembali());
    }

    public function bersihkan_log_dibaca()
    {
        $role = strtolower(trim((string) $this->session->userdata('role')));
        if ($role !== 'administrator') {
            show_error('Akses ditolak.', 403);
        }

        if ($this->db->table_exists('log_aktivitas_staf')) {
            $this->db->where('dibaca_admin', 1);
            $this->db->delete('log_aktivitas_staf');
            $this->session->set_flashdata('success', 'Pemberitahuan yang sudah dibaca berhasil dibersihkan.');
        }

        redirect($this->_url_kembali());
    }

    public function hapus_semua_log()
    {
        $role = strtolower(trim((string) $this->session->userdata('role')));
        if ($role !== 'administrator') {
            show_error('Akses ditolak.', 403);
        }

        if ($this->db->table_exists('log_aktivitas_staf')) {
            $this->db->empty_table('log_aktivitas_staf');
            $this->session->set_flashdata('success', 'Semua pemberitahuan berhasil dihapus.');
        }

        redirect($this->_url_kembali());
    }
}
