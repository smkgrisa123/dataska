<?php
defined('BASEPATH') or exit('No direct script access allowed');

class Guru extends MY_Controller
{
    public function __construct()
    {
        parent::__construct();
        $this->load->model('M_Guru');
    }

    private function _is_staf()
    {
        $role = strtolower(trim((string) $this->session->userdata('role')));
        return ($role === 'staf');
    }

    private function _filter_aktif($list)
    {
        if (empty($list) || !$this->db->field_exists('status', 'guru')) {
            return $list;
        }
        $non_aktif = ['keluar', 'non aktif', 'nonaktif'];
        return array_values(array_filter($list, function ($row) use ($non_aktif) {
            $sts = strtolower(trim((string) ($row->status ?? '')));
            return !in_array($sts, $non_aktif, true);
        }));
    }

    private function _filter_non_aktif($list)
    {
        if (empty($list) || !$this->db->field_exists('status', 'guru')) {
            return [];
        }
        $non_aktif = ['keluar', 'non aktif', 'nonaktif'];
        return array_values(array_filter($list, function ($row) use ($non_aktif) {
            $sts = strtolower(trim((string) ($row->status ?? '')));
            return in_array($sts, $non_aktif, true);
        }));
    }

    public function index()
    {
        $all_guru = $this->M_Guru->get_all_guru();

        $data['title']          = 'Data PTK / Guru';
        $data['mode_list']      = 'aktif';
        $data['guru']           = $this->_filter_aktif($all_guru);
        $data['tugas_tambahan'] = $this->M_Guru->get_master_tugas_tambahan();
        $data['peran']          = $this->M_Guru->get_master_peran();

        $this->load->view('template/header', $data);
        $this->load->view('guru/index', $data);
        $this->load->view('template/footer');
    }

    public function non_aktif()
    {
        $guru_non_aktif = method_exists($this->M_Guru, 'get_guru_non_aktif')
            ? $this->M_Guru->get_guru_non_aktif()
            : $this->_filter_non_aktif($this->M_Guru->get_all_guru());

        $tabel_tugas = $this->db->table_exists('guru_penugasan')
            ? 'guru_penugasan'
            : ($this->db->table_exists('penugasan_guru') ? 'penugasan_guru' : null);

        if (!empty($guru_non_aktif) && $tabel_tugas) {
            $tugas_fields = $this->db->list_fields($tabel_tugas);
            $has_alasan = in_array('keluar_karena', $tugas_fields, true);
            $has_tgl    = in_array('tanggal_keluar', $tugas_fields, true);

            if ($has_alasan || $has_tgl) {
                foreach ($guru_non_aktif as $row) {
                    if (!empty($row->keluar_karena) && !empty($row->tanggal_keluar)) {
                        continue;
                    }
                    $last = $this->db->where('guru_id', (int) $row->id)
                        ->order_by('id', 'DESC')
                        ->limit(1)
                        ->get($tabel_tugas)
                        ->row();

                    if ($last) {
                        if (empty($row->keluar_karena) && $has_alasan && !empty($last->keluar_karena)) {
                            $row->keluar_karena = $last->keluar_karena;
                        }
                        if (empty($row->tanggal_keluar) && $has_tgl && !empty($last->tanggal_keluar)) {
                            $row->tanggal_keluar = $last->tanggal_keluar;
                        }
                    }
                }
            }
        }

        $data['title']          = 'Data PTK Non Aktif';
        $data['mode_list']      = 'non_aktif';
        $data['role']           = $this->session->userdata('role');
        $data['guru']           = $guru_non_aktif;
        $data['tugas_tambahan'] = $this->M_Guru->get_master_tugas_tambahan();
        $data['peran']          = $this->M_Guru->get_master_peran();

        $this->load->view('template/header', $data);
        $this->load->view('guru/non_aktif', $data);
        $this->load->view('template/footer');
    }

    public function simpan()
    {
        $data = [
            'nama_lengkap' => $this->input->post('nama_lengkap'),
            'jk'           => $this->input->post('jk'),
            'tmp_lahir'    => $this->input->post('tmp_lahir'),
            'tgl_lahir'    => $this->input->post('tgl_lahir'),
            'nik'          => $this->input->post('nik'),
            'nuptk'        => $this->input->post('nuptk'),
            'no_hp'        => $this->input->post('no_hp'),
            'status'       => 'Aktif',
            'created_at'   => date('Y-m-d H:i:s')
        ];
        $this->M_Guru->insert_guru($data);
        $this->session->set_flashdata('success', 'Data PTK berhasil ditambahkan!');
        redirect('guru');
    }

    // Halaman Edit dengan Tabs (Data Pribadi & Alamat)
    public function edit($id)
    {
        $data['guru'] = $this->M_Guru->get_by_id($id);
        if (!$data['guru']) {
            show_404();
        }
        $data['sertifikasi']      = $this->M_Guru->get_sertifikasi_by_guru($id);
        $data['master_pekerjaan'] = $this->M_Guru->get_master_pekerjaan();
        $data['provinsi']         = $this->M_Guru->get_provinsi();
        $data['pendidikan']       = $this->M_Guru->get_pendidikan_by_guru($id);
        $data['anak']             = $this->M_Guru->get_anak_by_guru($id);
        $data['diklat']           = $this->M_Guru->get_diklat_by_guru($id);
        $data['dokumen']          = $this->M_Guru->get_dokumen_by_guru($id);
        $data['tugas_tambahan']   = $this->M_Guru->get_master_tugas_tambahan();
        $data['peran']            = $this->M_Guru->get_master_peran();
        $data['penugasan']        = $this->M_Guru->get_penugasan_by_guru($id);
        $data['penugasan_list']   = $data['penugasan'];

        $data['kabupaten'] = !empty($data['guru']->wilayah_provinsi_id) ? $this->M_Guru->get_kabupaten_by_prov($data['guru']->wilayah_provinsi_id) : [];
        $data['kecamatan'] = !empty($data['guru']->wilayah_kabupaten_id) ? $this->M_Guru->get_kecamatan_by_kab($data['guru']->wilayah_kabupaten_id) : [];
        $data['desa']      = !empty($data['guru']->wilayah_kecamatan_id) ? $this->M_Guru->get_desa_by_kec($data['guru']->wilayah_kecamatan_id) : [];

        $this->load->view('template/header', $data);
        $this->load->view('guru/edit', $data);
        $this->load->view('template/footer');
    }

    // Proses Update Data Lengkap (Data Pribadi & Alamat)
    public function update($id)
    {
        $data = [
            'nama_lengkap'             => $this->input->post('nama_lengkap'),
            'nik'                      => $this->input->post('nik'),
            'jk'                       => $this->input->post('jk'),
            'tmp_lahir'                => $this->input->post('tmp_lahir'),
            'tgl_lahir'                => $this->input->post('tgl_lahir'),
            'nama_ibu_kandung'         => $this->input->post('nama_ibu_kandung'),
            'no_kk'                    => $this->input->post('no_kk'),
            'agama'                    => $this->input->post('agama'),
            'npwp'                     => $this->input->post('npwp'),
            'nama_wajib_pajak'         => $this->input->post('nama_wajib_pajak'),
            'kewarganegaraan'          => $this->input->post('kewarganegaraan'),
            'status_perkawinan'        => $this->input->post('status_perkawinan'),
            'nama_suami_istri'         => $this->input->post('nama_suami_istri'),
            'nip_suami_istri'          => $this->input->post('nip_suami_istri'),
            'pekerjaan_suami_istri_id' => $this->input->post('pekerjaan_suami_istri_id'),
            // Data Alamat
            'alamat_jalan'             => $this->input->post('alamat_jalan'),
            'dusun'                    => $this->input->post('dusun'),
            'rt'                       => $this->input->post('rt'),
            'rw'                       => $this->input->post('rw'),
            'wilayah_provinsi_id'      => $this->input->post('wilayah_provinsi_id'),
            'wilayah_kabupaten_id'     => $this->input->post('wilayah_kabupaten_id'),
            'wilayah_kecamatan_id'     => $this->input->post('wilayah_kecamatan_id'),
            'wilayah_desa_id'          => $this->input->post('wilayah_desa_id'),
            'no_hp'                    => $this->input->post('no_hp'),
            'email'                    => $this->input->post('email'),
            // Data Kepegawaian
            'status_kepegawaian'       => $this->input->post('status_kepegawaian'),
            'nip'                      => $this->input->post('nip'),
            'niy_nigk'                 => $this->input->post('niy_nigk'),
            'nuptk'                    => $this->input->post('nuptk'),
            'jenis_ptk'                => $this->input->post('jenis_ptk'),
            'sk_pengangkatan'          => $this->input->post('sk_pengangkatan'),
            'tmt_pengangkatan'         => $this->input->post('tmt_pengangkatan'),
            'lembaga_pengangkat'       => $this->input->post('lembaga_pengangkat'),
            'updated_at'               => date('Y-m-d H:i:s')
        ];

        $this->M_Guru->update_guru($id, $data);
        $this->session->set_flashdata('success', 'Data PTK berhasil diperbarui!');
        redirect('guru/edit/' . $id);
    }

    // Fungsi AJAX untuk Dropdown Bertingkat Wilayah
    public function get_kabupaten_ajax()
    {
        $provinsi_id = $this->input->post('provinsi_id');
        $data = $this->M_Guru->get_kabupaten_by_prov($provinsi_id);
        echo json_encode($data);
    }

    public function get_kecamatan_ajax()
    {
        $kabupaten_id = $this->input->post('kabupaten_id');
        $data = $this->M_Guru->get_kecamatan_by_kab($kabupaten_id);
        echo json_encode($data);
    }

    public function get_desa_ajax()
    {
        $kecamatan_id = $this->input->post('kecamatan_id');
        $data = $this->M_Guru->get_desa_by_kec($kecamatan_id);
        echo json_encode($data);
    }

    public function hapus_bulk()
    {
        $ids = $this->input->post('ids');
        if (!empty($ids)) {
            foreach ($ids as $id) {
                $this->M_Guru->delete_guru($id);
            }
            $this->session->set_flashdata('success', 'Data PTK terpilih berhasil dihapus!');
        }
        redirect('guru');
    }

    // Proses Tambah Sertifikasi
    public function tambah_sertifikasi($guru_id)
    {
        $data = [
            'guru_id'           => $guru_id,
            'jenis_sertifikasi' => $this->input->post('jenis_sertifikasi'),
            'nomor_sertifikasi' => $this->input->post('nomor_sertifikasi'),
            'tahun_sertifikasi' => $this->input->post('tahun_sertifikasi'),
            'bidang_studi'      => $this->input->post('bidang_studi'),
            'nrg'               => $this->input->post('nrg'),
            'nomor_peserta'     => $this->input->post('nomor_peserta')
        ];

        $this->M_Guru->insert_sertifikasi($data);
        $this->session->set_flashdata('success', 'Riwayat sertifikasi berhasil ditambahkan!');
        redirect('guru/edit/' . $guru_id);
    }

    public function update_sertifikasi($guru_id, $sertifikasi_id)
    {
        $data = [
            'jenis_sertifikasi' => $this->input->post('jenis_sertifikasi'),
            'nomor_sertifikasi' => $this->input->post('nomor_sertifikasi'),
            'tahun_sertifikasi' => $this->input->post('tahun_sertifikasi'),
            'bidang_studi'      => $this->input->post('bidang_studi'),
            'nrg'               => $this->input->post('nrg'),
            'nomor_peserta'     => $this->input->post('nomor_peserta')
        ];

        $this->M_Guru->update_sertifikasi($sertifikasi_id, $data);
        $this->session->set_flashdata('success', 'Riwayat sertifikasi berhasil diperbarui!');
        redirect('guru/edit/' . $guru_id);
    }

    public function hapus_sertifikasi($guru_id, $sertifikasi_id)
    {
        $this->M_Guru->delete_sertifikasi($sertifikasi_id);
        $this->session->set_flashdata('success', 'Riwayat sertifikasi berhasil dihapus!');
        redirect('guru/edit/' . $guru_id);
    }

    public function tambah_pendidikan($guru_id)
    {
        $data = [
            'guru_id'            => $guru_id,
            'bidang_studi'       => $this->input->post('bidang_studi'),
            'jenjang_pendidikan' => $this->input->post('jenjang_pendidikan'),
            'gelar_akademik'     => $this->input->post('gelar_akademik'),
            'nama_sekolah'       => $this->input->post('nama_sekolah'),
            'tahun_masuk'        => $this->input->post('tahun_masuk'),
            'tahun_lulus'        => $this->input->post('tahun_lulus'),
            'nim'                => $this->input->post('nim'),
            'matkul'             => $this->input->post('matkul'),
            'semester'           => $this->input->post('semester'),
            'ipk'                => $this->input->post('ipk')
        ];

        $this->M_Guru->insert_pendidikan($data);
        $this->session->set_flashdata('success', 'Riwayat pendidikan formal berhasil ditambahkan!');
        redirect('guru/edit/' . $guru_id);
    }

    public function update_pendidikan($guru_id, $pendidikan_id)
    {
        $data = [
            'bidang_studi'       => $this->input->post('bidang_studi'),
            'jenjang_pendidikan' => $this->input->post('jenjang_pendidikan'),
            'gelar_akademik'     => $this->input->post('gelar_akademik'),
            'nama_sekolah'       => $this->input->post('nama_sekolah'),
            'tahun_masuk'        => $this->input->post('tahun_masuk'),
            'tahun_lulus'        => $this->input->post('tahun_lulus'),
            'nim'                => $this->input->post('nim'),
            'matkul'             => $this->input->post('matkul'),
            'semester'           => $this->input->post('semester'),
            'ipk'                => $this->input->post('ipk')
        ];

        $this->M_Guru->update_pendidikan($pendidikan_id, $data);
        $this->session->set_flashdata('success', 'Riwayat pendidikan formal berhasil diperbarui!');
        redirect('guru/edit/' . $guru_id);
    }

    public function hapus_pendidikan($guru_id, $pendidikan_id)
    {
        $this->M_Guru->delete_pendidikan($pendidikan_id);
        $this->session->set_flashdata('success', 'Riwayat pendidikan formal berhasil dihapus!');
        redirect('guru/edit/' . $guru_id);
    }

    public function tambah_anak($guru_id)
    {
        $data = [
            'guru_id'            => $guru_id,
            'nama'               => $this->input->post('nama'),
            'status'             => $this->input->post('status'),
            'jenis_kelamin'      => $this->input->post('jenis_kelamin'),
            'tempat_lahir'       => $this->input->post('tempat_lahir'),
            'tanggal_lahir'      => $this->input->post('tanggal_lahir'),
            'jenjang_pendidikan' => $this->input->post('jenjang_pendidikan'),
            'tahun_masuk'        => $this->input->post('tahun_masuk'),
            'tahun_lulus'        => $this->input->post('tahun_lulus')
        ];

        $this->M_Guru->insert_anak($data);
        $this->session->set_flashdata('success', 'Data anak berhasil ditambahkan!');
        redirect('guru/edit/' . $guru_id);
    }

    public function update_anak($guru_id, $anak_id)
    {
        $data = [
            'nama'               => $this->input->post('nama'),
            'status'             => $this->input->post('status'),
            'jenis_kelamin'      => $this->input->post('jenis_kelamin'),
            'tempat_lahir'       => $this->input->post('tempat_lahir'),
            'tanggal_lahir'      => $this->input->post('tanggal_lahir'),
            'jenjang_pendidikan' => $this->input->post('jenjang_pendidikan'),
            'tahun_masuk'        => $this->input->post('tahun_masuk'),
            'tahun_lulus'        => $this->input->post('tahun_lulus')
        ];

        $this->M_Guru->update_anak($anak_id, $data);
        $this->session->set_flashdata('success', 'Data anak berhasil diperbarui!');
        redirect('guru/edit/' . $guru_id);
    }

    public function hapus_anak($guru_id, $anak_id)
    {
        $this->M_Guru->delete_anak($anak_id);
        $this->session->set_flashdata('success', 'Data anak berhasil dihapus!');
        redirect('guru/edit/' . $guru_id);
    }

    public function tambah_diklat($guru_id)
    {
        $data = [
            'guru_id'       => $guru_id,
            'jenis_diklat'  => $this->input->post('jenis_diklat'),
            'nama_diklat'   => $this->input->post('nama_diklat'),
            'penyelenggara' => $this->input->post('penyelenggara'),
            'tahun'         => $this->input->post('tahun'),
            'peran'         => $this->input->post('peran'),
            'tingkat'       => $this->input->post('tingkat'),
            'berapa_jam'    => $this->input->post('berapa_jam')
        ];

        $this->M_Guru->insert_diklat($data);
        $this->session->set_flashdata('success', 'Riwayat diklat berhasil ditambahkan!');
        redirect('guru/edit/' . $guru_id);
    }

    public function update_diklat($guru_id, $diklat_id)
    {
        $data = [
            'jenis_diklat'  => $this->input->post('jenis_diklat'),
            'nama_diklat'   => $this->input->post('nama_diklat'),
            'penyelenggara' => $this->input->post('penyelenggara'),
            'tahun'         => $this->input->post('tahun'),
            'peran'         => $this->input->post('peran'),
            'tingkat'       => $this->input->post('tingkat'),
            'berapa_jam'    => $this->input->post('berapa_jam')
        ];

        $this->M_Guru->update_diklat($diklat_id, $data);
        $this->session->set_flashdata('success', 'Riwayat diklat berhasil diperbarui!');
        redirect('guru/edit/' . $guru_id);
    }

    public function hapus_diklat($guru_id, $diklat_id)
    {
        $this->M_Guru->delete_diklat($diklat_id);
        $this->session->set_flashdata('success', 'Riwayat diklat berhasil dihapus!');
        redirect('guru/edit/' . $guru_id);
    }

    // Upload Dokumen Satuan per Kartu (Auto-Upload via AJAX)
    public function upload_dokumen_satuan($guru_id, $field_name)
    {
        $config['upload_path'] = './uploads/dokumen_guru/';
        if (!is_dir($config['upload_path'])) {
            mkdir($config['upload_path'], 0777, TRUE);
        }

        $config['allowed_types'] = 'pdf|jpg|jpeg|png';
        $config['max_size']      = 500;
        $config['encrypt_name']  = TRUE;

        $this->load->library('upload', $config);
        $this->upload->initialize($config);

        header('Content-Type: application/json');

        if ($this->upload->do_upload('berkas')) {
            $uploadData = $this->upload->data();
            $file_name = $uploadData['file_name'];

            $old_doc = $this->M_Guru->get_dokumen_by_guru($guru_id);
            if ($old_doc && !empty($old_doc->$field_name)) {
                $old_file = './uploads/dokumen_guru/' . $old_doc->$field_name;
                if (file_exists($old_file)) {
                    unlink($old_file);
                }
            }

            $this->M_Guru->save_dokumen($guru_id, [$field_name => $file_name]);
            echo json_encode(['status' => 'success', 'message' => 'Dokumen berhasil diunggah!']);
        } else {
            echo json_encode(['status' => 'error', 'message' => strip_tags($this->upload->display_errors())]);
        }
    }

    // Hapus Dokumen Satuan
    public function hapus_dokumen_field($guru_id, $field_name)
    {
        $old_doc = $this->M_Guru->get_dokumen_by_guru($guru_id);
        if ($old_doc && !empty($old_doc->$field_name)) {
            $old_file = './uploads/dokumen_guru/' . $old_doc->$field_name;
            if (file_exists($old_file)) {
                unlink($old_file);
            }
            $this->M_Guru->save_dokumen($guru_id, [$field_name => null]);
            $this->session->set_flashdata('success', 'Dokumen berhasil dihapus.');
        }
        redirect('guru/edit/' . $guru_id);
    }

    // Proses Simpan Penugasan PTK
    public function simpan_penugasan($guru_id)
    {
        $data = [
            'no_surat_tugas'      => $this->input->post('no_surat_tugas'),
            'tanggal_surat_tugas' => $this->input->post('tanggal_surat_tugas'),
            'tmt_tugas'           => $this->input->post('tmt_tugas'),
            'status_sekolah'      => $this->input->post('status_sekolah'),
            'tugas_tambahan_id'   => $this->input->post('tugas_tambahan_id'),
            'peran_id'            => $this->input->post('peran_id')
        ];

        $this->M_Guru->save_penugasan($guru_id, $data);
        $this->session->set_flashdata('success', 'Data penugasan PTK berhasil disimpan!');
        redirect('guru/edit/' . $guru_id);
    }

    public function tambah_penugasan($guru_id)
    {
        $data = [
            'guru_id'             => $guru_id,
            'no_surat_tugas'      => $this->input->post('no_surat_tugas'),
            'tanggal_surat_tugas' => $this->input->post('tanggal_surat_tugas'),
            'tmt_tugas'           => $this->input->post('tmt_tugas'),
            'status_sekolah'      => $this->input->post('status_sekolah') ? 'Ya' : 'Tidak',
            'tugas_tambahan_id'   => $this->input->post('tugas_tambahan_id'),
            'peran_id'            => $this->input->post('peran_id'),
            'keluar_karena'       => $this->input->post('keluar_karena'),
            'tanggal_keluar'      => $this->input->post('tanggal_keluar') ?: null
        ];

        $this->M_Guru->insert_penugasan($data);
        $this->session->set_flashdata('success', 'Data penugasan berhasil disimpan!');
        redirect('guru/edit/' . $guru_id);
    }

    public function update_penugasan($guru_id, $penugasan_id)
    {
        $data = [
            'no_surat_tugas'      => $this->input->post('no_surat_tugas'),
            'tanggal_surat_tugas' => $this->input->post('tanggal_surat_tugas'),
            'tmt_tugas'           => $this->input->post('tmt_tugas'),
            'status_sekolah'      => $this->input->post('status_sekolah'),
            'tugas_tambahan_id'   => $this->input->post('tugas_tambahan_id'),
            'peran_id'            => $this->input->post('peran_id')
        ];
        $this->M_Guru->update_penugasan($penugasan_id, $data);
        $this->session->set_flashdata('success', 'Riwayat penugasan berhasil diperbarui!');
        redirect('guru/edit/' . $guru_id);
    }

    public function hapus_penugasan($guru_id, $penugasan_id)
    {
        $this->M_Guru->delete_penugasan($penugasan_id);
        $this->session->set_flashdata('success', 'Riwayat penugasan berhasil dihapus!');
        redirect('guru/edit/' . $guru_id);
    }

    public function registrasi_keluar($guru_id)
    {
        if ($this->_is_staf()) {
            redirect('guru');
        }

        $guru_id = (int) $guru_id;
        $guru = $this->M_Guru->get_by_id($guru_id);
        if (!$guru) {
            show_404();
        }

        $keluar_karena  = trim((string) $this->input->post('keluar_karena', true));
        $tanggal_keluar = $this->input->post('tanggal_keluar', true) ?: null;

        if ($keluar_karena === '') {
            $this->session->set_flashdata('error', 'Alasan keluar wajib dipilih.');
            redirect('guru');
        }

        $guru_fields = $this->db->list_fields('guru');
        $update_guru = [
            'status'     => 'Nonaktif',
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (in_array('keluar_karena', $guru_fields, true)) {
            $update_guru['keluar_karena'] = $keluar_karena;
        }
        if (in_array('tanggal_keluar', $guru_fields, true)) {
            $update_guru['tanggal_keluar'] = $tanggal_keluar;
        }
        $this->M_Guru->update_guru($guru_id, $update_guru);

        // Catat ke riwayat penugasan terakhir jika tabel & kolom tersedia
        $tabel_tugas = $this->db->table_exists('guru_penugasan')
            ? 'guru_penugasan'
            : ($this->db->table_exists('penugasan_guru') ? 'penugasan_guru' : null);

        if ($tabel_tugas) {
            $tugas_fields = $this->db->list_fields($tabel_tugas);
            $last = $this->db->where('guru_id', $guru_id)
                ->order_by('id', 'DESC')
                ->limit(1)
                ->get($tabel_tugas)
                ->row();

            if ($last) {
                $update_tugas = [];
                if (in_array('keluar_karena', $tugas_fields, true)) {
                    $update_tugas['keluar_karena'] = $keluar_karena;
                }
                if (in_array('tanggal_keluar', $tugas_fields, true)) {
                    $update_tugas['tanggal_keluar'] = $tanggal_keluar;
                }
                if (!empty($update_tugas)) {
                    $this->db->where('id', $last->id)->update($tabel_tugas, $update_tugas);
                }
            }
        }

        $this->session->set_flashdata('success', 'Registrasi keluar PTK berhasil disimpan! Data dipindahkan ke Non Aktif.');
        redirect('guru/non_aktif');
    }

    public function export_excel()
    {
        date_default_timezone_set('Asia/Jakarta');

        $guru_list = method_exists($this->M_Guru, 'get_all_guru_export')
            ? $this->M_Guru->get_all_guru_export()
            : $this->M_Guru->get_all_guru();
        $filename  = 'DATASKA_GURU_SMK_GRISA_' . date('Y-m-d') . '.xls';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');

        $val = function ($row, $field, $default = '-') {
            if (is_object($row) && isset($row->$field) && trim((string) $row->$field) !== '') {
                return (string) $row->$field;
            }
            return $default;
        };

        $tgl_fmt = function ($row, $field) {
            if (is_object($row) && !empty($row->$field) && $row->$field !== '0000-00-00') {
                $ts = strtotime((string) $row->$field);
                return $ts ? date('d/m/Y', $ts) : (string) $row->$field;
            }
            return '-';
        };

        $esc = function ($str) {
            return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
        };

        echo "\xEF\xBB\xBF";
        echo '<table border="1" cellspacing="0" cellpadding="6">';
        echo '<thead>
                <tr style="background-color:#1b2a47;color:#ffffff;font-weight:bold;">
                    <th>No</th>
                    <th>Status</th>
                    <th>Nama Lengkap</th>
                    <th>JK</th>
                    <th>Tmp. Lahir</th>
                    <th>Tgl Lahir</th>
                    <th>NIK</th>
                    <th>NUPTK</th>
                    <th>NIP</th>
                    <th>NIY/NIGK</th>
                    <th>Jenis PTK</th>
                    <th>Status Kepegawaian</th>
                    <th>No. HP</th>
                    <th>Email</th>
                    <th>Nama Ibu Kandung</th>
                    <th>No. KK</th>
                    <th>Agama</th>
                    <th>NPWP</th>
                    <th>Nama Wajib Pajak</th>
                    <th>Kewarganegaraan</th>
                    <th>Status Perkawinan</th>
                    <th>Nama Suami/Istri</th>
                    <th>NIP Suami/Istri</th>
                    <th>Alamat Jalan</th>
                    <th>Dusun</th>
                    <th>RT</th>
                    <th>RW</th>
                    <th>SK Pengangkatan</th>
                    <th>TMT Pengangkatan</th>
                    <th>Lembaga Pengangkat</th>
                </tr>
              </thead><tbody>';

        if (!empty($guru_list)) {
            $no = 1;
            foreach ($guru_list as $row) {
                echo '<tr>';
                echo '<td style="text-align:center;">' . $no++ . '</td>';
                echo '<td>' . $esc($val($row, 'status', 'Aktif')) . '</td>';
                echo '<td>' . $esc($val($row, 'nama_lengkap')) . '</td>';
                echo '<td style="text-align:center;">' . $esc($val($row, 'jk')) . '</td>';
                echo '<td>' . $esc($val($row, 'tmp_lahir')) . '</td>';
                echo '<td style="text-align:center;">' . $esc($tgl_fmt($row, 'tgl_lahir')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'nik')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'nuptk')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'nip')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'niy_nigk')) . '</td>';
                echo '<td>' . $esc($val($row, 'jenis_ptk')) . '</td>';
                echo '<td>' . $esc($val($row, 'status_kepegawaian')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'no_hp')) . '</td>';
                echo '<td>' . $esc($val($row, 'email')) . '</td>';
                echo '<td>' . $esc($val($row, 'nama_ibu_kandung')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'no_kk')) . '</td>';
                echo '<td>' . $esc($val($row, 'agama')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'npwp')) . '</td>';
                echo '<td>' . $esc($val($row, 'nama_wajib_pajak')) . '</td>';
                echo '<td>' . $esc($val($row, 'kewarganegaraan')) . '</td>';
                echo '<td>' . $esc($val($row, 'status_perkawinan')) . '</td>';
                echo '<td>' . $esc($val($row, 'nama_suami_istri')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'nip_suami_istri')) . '</td>';
                echo '<td>' . $esc($val($row, 'alamat_jalan')) . '</td>';
                echo '<td>' . $esc($val($row, 'dusun')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'rt')) . '</td>';
                echo '<td style="mso-number-format:\@;">' . $esc($val($row, 'rw')) . '</td>';
                echo '<td>' . $esc($val($row, 'sk_pengangkatan')) . '</td>';
                echo '<td style="text-align:center;">' . $esc($tgl_fmt($row, 'tmt_pengangkatan')) . '</td>';
                echo '<td>' . $esc($val($row, 'lembaga_pengangkat')) . '</td>';
                echo '</tr>';
            }
        } else {
            echo '<tr><td colspan="30" style="text-align:center;">Tidak ada data PTK / Guru</td></tr>';
        }

        echo '</tbody></table>';
        exit;
    }

    public function profil($id)
    {
        $id = (int) $id;
        $data['guru'] = $this->M_Guru->get_by_id($id);
        if (!$data['guru']) {
            show_404();
        }

        $g = $data['guru'];

        $data['sertifikasi'] = method_exists($this->M_Guru, 'get_sertifikasi_by_guru')
            ? $this->M_Guru->get_sertifikasi_by_guru($id) : [];
        $data['pendidikan'] = method_exists($this->M_Guru, 'get_pendidikan_by_guru')
            ? $this->M_Guru->get_pendidikan_by_guru($id) : [];
        $data['anak'] = method_exists($this->M_Guru, 'get_anak_by_guru')
            ? $this->M_Guru->get_anak_by_guru($id) : [];
        $data['diklat'] = method_exists($this->M_Guru, 'get_diklat_by_guru')
            ? $this->M_Guru->get_diklat_by_guru($id) : [];
        $data['dokumen'] = method_exists($this->M_Guru, 'get_dokumen_by_guru')
            ? $this->M_Guru->get_dokumen_by_guru($id) : null;
        $data['penugasan'] = method_exists($this->M_Guru, 'get_penugasan_by_guru')
            ? $this->M_Guru->get_penugasan_by_guru($id) : [];

        $is_nonaktif = (strtolower(trim((string) ($g->status ?? ''))) === 'nonaktif');

        $keluar_karena  = $g->keluar_karena ?? null;
        $tanggal_keluar = $g->tanggal_keluar ?? null;

        if ($is_nonaktif && (empty($keluar_karena) || empty($tanggal_keluar))) {
            $tabel_tugas = $this->db->table_exists('guru_penugasan')
                ? 'guru_penugasan'
                : ($this->db->table_exists('penugasan_guru') ? 'penugasan_guru' : null);

            if ($tabel_tugas) {
                $tugas_fields = $this->db->list_fields($tabel_tugas);
                $last = $this->db->where('guru_id', $id)
                    ->order_by('id', 'DESC')
                    ->limit(1)
                    ->get($tabel_tugas)
                    ->row();

                if ($last) {
                    if (empty($keluar_karena) && in_array('keluar_karena', $tugas_fields, true)) {
                        $keluar_karena = $last->keluar_karena ?? null;
                    }
                    if (empty($tanggal_keluar) && in_array('tanggal_keluar', $tugas_fields, true)) {
                        $tanggal_keluar = $last->tanggal_keluar ?? null;
                    }
                }
            }
        }

        $data['is_nonaktif'] = $is_nonaktif;
        $data['info_keluar'] = [
            'keluar_karena'  => $keluar_karena,
            'tanggal_keluar' => $tanggal_keluar,
        ];

        // Resolve nama tugas tambahan & peran pada riwayat penugasan
        $map_master = function ($table, $name_cols) {
            $map = [];
            if (!$this->db->table_exists($table)) {
                return $map;
            }
            $fields = $this->db->list_fields($table);
            $pk = in_array('id', $fields, true) ? 'id' : null;
            if (!$pk) {
                return $map;
            }
            foreach ($this->db->get($table)->result() as $row) {
                foreach ($name_cols as $col) {
                    if (in_array($col, $fields, true) && !empty($row->$col)) {
                        $map[(string) $row->$pk] = (string) $row->$col;
                        break;
                    }
                }
            }
            return $map;
        };

        $map_tugas = $map_master('master_tugas_tambahan', ['nama_tugas_tambahan', 'nama_tugas', 'nama', 'tugas_tambahan']);
        $map_peran = $map_master('master_peran', ['nama_peran', 'nama', 'peran']);

        if (!empty($data['penugasan'])) {
            foreach ($data['penugasan'] as $t) {
                if (empty($t->nama_tugas_tambahan) && !empty($t->tugas_tambahan_id)) {
                    $key = (string) $t->tugas_tambahan_id;
                    $t->nama_tugas_tambahan = $map_tugas[$key] ?? $key;
                }
                if (empty($t->nama_peran) && !empty($t->peran_id)) {
                    $key = (string) $t->peran_id;
                    $t->nama_peran = $map_peran[$key] ?? $key;
                }
            }
        }

        // Ambil nama pekerjaan suami/istri
        $data['pekerjaan_suami_istri'] = '-';
        if (!empty($g->pekerjaan_suami_istri)) {
            $data['pekerjaan_suami_istri'] = $g->pekerjaan_suami_istri;
        } elseif (!empty($g->nama_pekerjaan_suami_istri)) {
            $data['pekerjaan_suami_istri'] = $g->nama_pekerjaan_suami_istri;
        } else {
            $pk_id = $g->pekerjaan_suami_istri_id ?? null;
            if (!empty($pk_id)) {
                if (is_numeric($pk_id)) {
                    $tabel_pk = $this->db->table_exists('master_pekerjaan')
                        ? 'master_pekerjaan'
                        : ($this->db->table_exists('pekerjaan') ? 'pekerjaan' : null);

                    if ($tabel_pk) {
                        $row_pk = $this->db->where('id', (int) $pk_id)->get($tabel_pk)->row();
                        if ($row_pk) {
                            $data['pekerjaan_suami_istri'] = $row_pk->nama_pekerjaan
                                ?? ($row_pk->nama ?? ($row_pk->pekerjaan ?? '-'));
                        }
                    }
                } else {
                    $data['pekerjaan_suami_istri'] = $pk_id;
                }
            }
        }

        // Profil sekolah
        $tabel_sekolah = $this->db->table_exists('sekolah')
            ? 'sekolah'
            : ($this->db->table_exists('lembaga') ? 'lembaga' : null);
        $data['sekolah'] = $tabel_sekolah ? $this->db->get($tabel_sekolah)->row() : null;

        // Resolve nama wilayah
        $table_cache = [];
        $resolve_wilayah = function ($obj, $names, $ids, $tables) use (&$table_cache) {
            foreach ($names as $k) {
                if (isset($obj->$k) && trim((string) $obj->$k) !== '' && !is_numeric($obj->$k)) {
                    return (string) $obj->$k;
                }
            }
            foreach ($ids as $k) {
                if (empty($obj->$k)) {
                    continue;
                }
                $val = $obj->$k;
                if (!is_numeric($val)) {
                    return (string) $val;
                }
                foreach ($tables as $tbl) {
                    if (!array_key_exists($tbl, $table_cache)) {
                        if (!$this->db->table_exists($tbl)) {
                            $table_cache[$tbl] = null;
                            continue;
                        }
                        $fields = $this->db->list_fields($tbl);
                        $pk = in_array('id', $fields, true) ? 'id' : (in_array('kode', $fields, true) ? 'kode' : null);
                        $table_cache[$tbl] = $pk;
                    }
                    $pk = $table_cache[$tbl];
                    if (!$pk) {
                        continue;
                    }
                    $row = $this->db->where($pk, $val)->get($tbl)->row();
                    if ($row) {
                        foreach (['nama', 'name', 'nama_wilayah', 'nama_provinsi', 'nama_kabupaten', 'nama_kota', 'nama_kecamatan', 'nama_desa'] as $col) {
                            if (!empty($row->$col)) {
                                return (string) $row->$col;
                            }
                        }
                    }
                }
                return (string) $val;
            }
            return '-';
        };

        $data['wilayah_guru'] = [
            'provinsi'  => $resolve_wilayah(
                $g,
                ['provinsi_nama', 'nama_provinsi', 'provinsi'],
                ['wilayah_provinsi_id', 'provinsi_id', 'id_provinsi', 'kode_provinsi'],
                ['wilayah_provinsi', 'master_provinsi', 'provinsi', 'reg_provinces']
            ),
            'kabupaten' => $resolve_wilayah(
                $g,
                ['kabupaten_nama', 'nama_kabupaten', 'kabupaten', 'kota_nama', 'kota'],
                ['wilayah_kabupaten_id', 'kabupaten_id', 'id_kabupaten', 'kota_id', 'kode_kabupaten'],
                ['wilayah_kabupaten', 'master_kabupaten', 'kabupaten', 'kota', 'reg_regencies']
            ),
            'kecamatan' => $resolve_wilayah(
                $g,
                ['kecamatan_nama', 'nama_kecamatan', 'kecamatan'],
                ['wilayah_kecamatan_id', 'kecamatan_id', 'id_kecamatan', 'kode_kecamatan'],
                ['wilayah_kecamatan', 'master_kecamatan', 'kecamatan', 'reg_districts']
            ),
            'desa'      => $resolve_wilayah(
                $g,
                ['desa_nama', 'nama_desa', 'desa', 'kelurahan_nama', 'kelurahan'],
                ['wilayah_desa_id', 'desa_id', 'id_desa', 'kelurahan_id', 'kode_desa'],
                ['wilayah_desa', 'master_desa', 'desa', 'kelurahan', 'reg_villages']
            ),
        ];

        $data['title'] = 'Pratinjau Profil PTK - ' . ($g->nama_lengkap ?? 'DATASKA');

        $this->load->view('template/header', $data);
        $this->load->view('guru/profil_cetak', $data);
        $this->load->view('template/footer');
    }

    public function aktifkan_kembali($guru_id)
    {
        if ($this->_is_staf()) {
            redirect('guru');
        }
        $guru_id = (int) $guru_id;
        $guru = $this->M_Guru->get_by_id($guru_id);
        if (!$guru) {
            show_404();
        }
        $this->M_Guru->update_guru($guru_id, [
            'status'     => 'Aktif',
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        $this->session->set_flashdata('success', 'PTK berhasil diaktifkan kembali.');
        redirect('guru');
    }
}
