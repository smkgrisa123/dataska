<?php
// Helper tanggal Indonesia
if (!function_exists('tanggal_indo_guru')) {
    function tanggal_indo_guru($tanggal)
    {
        if (empty($tanggal) || $tanggal === '0000-00-00') {
            return '-';
        }
        $bulan_indo = [
            'Januari',
            'Februari',
            'Maret',
            'April',
            'Mei',
            'Juni',
            'Juli',
            'Agustus',
            'September',
            'Oktober',
            'November',
            'Desember'
        ];
        $ts = strtotime((string) $tanggal);
        if ($ts === false) {
            return htmlspecialchars((string) $tanggal, ENT_QUOTES, 'UTF-8');
        }
        $tgl   = (int) date('d', $ts);
        $bulan = (int) date('m', $ts) - 1;
        $tahun = date('Y', $ts);
        return $tgl . ' ' . ($bulan_indo[$bulan] ?? '') . ' ' . $tahun;
    }
}

$g            = $guru ?? (object) [];
$nama_sekolah = $sekolah->nama_sekolah ?? ($sekolah->nama ?? 'SMKS PGRI PESANGGARAN');
$foto_field   = $g->foto ?? ($g->pas_foto ?? ($dokumen->pas_foto ?? ($dokumen->foto ?? '')));
$foto_url     = '';

if (!empty($foto_field)) {
    foreach (['uploads/dokumen_guru/', 'uploads/foto_guru/', 'uploads/guru/'] as $folder) {
        if (file_exists(FCPATH . $folder . $foto_field)) {
            $foto_url = base_url($folder . $foto_field);
            break;
        }
    }
}

$v = function ($obj, $key, $default = '-') {
    if (is_object($obj) && isset($obj->$key) && trim((string) $obj->$key) !== '') {
        return htmlspecialchars((string) $obj->$key, ENT_QUOTES, 'UTF-8');
    }
    return $default;
};

$tgl = function ($obj, $key) {
    if (is_object($obj) && !empty($obj->$key) && $obj->$key !== '0000-00-00') {
        $ts = strtotime((string) $obj->$key);
        return $ts ? date('d/m/Y', $ts) : htmlspecialchars((string) $obj->$key, ENT_QUOTES, 'UTF-8');
    }
    return '-';
};
?>

<style>
    .profil-page-wrap {
        width: 100%;
        padding: 16px 24px 48px 24px;
    }

    .sheet-a4 {
        width: 100%;
        max-width: 920px;
        margin: 0 auto;
        background: #ffffff;
        color: #111827;
        padding: 24px 28px;
        border: 1px solid #cbd5e1;
        box-shadow: 0 4px 18px rgba(15, 23, 42, 0.08);
        font-size: 11px;
        line-height: 1.35;
    }

    .sheet-title {
        text-align: center;
        font-weight: 800;
        font-size: 14px;
        letter-spacing: 0.4px;
        text-transform: uppercase;
        margin-bottom: 12px;
        padding-bottom: 6px;
        border-bottom: 2px solid #1e293b;
    }

    .sec-head {
        background: #e2e8f0;
        color: #0f172a;
        font-weight: 700;
        font-size: 10.5px;
        padding: 4px 8px;
        border: 1px solid #64748b;
        border-bottom: none;
        margin-top: 10px;
        text-transform: uppercase;
    }

    .tbl-doc {
        width: 100%;
        border-collapse: collapse;
        font-size: 10.5px;
    }

    .tbl-doc th,
    .tbl-doc td {
        border: 1px solid #64748b;
        padding: 4px 7px;
        vertical-align: middle;
    }

    .tbl-doc th {
        background: #f8fafc;
        font-weight: 600;
        text-align: left;
    }

    .foto-box {
        width: 115px;
        height: 148px;
        border: 1px solid #64748b;
        margin: 0 auto;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        background: #f1f5f9;
        font-size: 10px;
        color: #64748b;
        text-align: center;
    }

    .foto-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    @media print {

        aside,
        header,
        nav,
        .no-print {
            display: none !important;
        }

        html,
        body,
        main,
        .profil-page-wrap {
            height: auto !important;
            max-height: none !important;
            overflow: visible !important;
            background: #fff !important;
            margin: 0 !important;
            padding: 0 !important;
        }

        .sheet-a4 {
            max-width: none !important;
            width: 100% !important;
            border: none !important;
            box-shadow: none !important;
            padding: 0 !important;
        }
    }
</style>

<div id="profilGuruWrap" class="profil-page-wrap space-y-4">
    <!-- Toolbar Pratinjau (disembunyikan saat cetak) -->
    <div class="no-print max-w-[920px] mx-auto bg-white dark:bg-gray-800 border border-gray-200 dark:border-gray-700 rounded-xl px-4 py-3 flex flex-wrap items-center justify-between gap-3 shadow-sm">
        <div class="flex items-center gap-3">
            <a href="<?= base_url('guru'); ?>" class="px-3 py-1.5 rounded-lg bg-gray-100 hover:bg-gray-200 text-gray-700 text-xs font-semibold">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali
            </a>
            <span class="text-xs font-semibold text-gray-700 dark:text-gray-200">
                Pratinjau Dokumen PTK (A4 Compliant)
            </span>
        </div>
        <div class="flex items-center gap-2">
            <button type="button" onclick="window.location.reload();" class="px-3 py-1.5 rounded-lg border border-gray-300 bg-white hover:bg-gray-50 text-gray-700 text-xs font-semibold">
                <i class="fa-solid fa-rotate-right mr-1"></i> Refresh
            </button>
            <button type="button" onclick="window.print();" class="px-4 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-sm">
                <i class="fa-solid fa-print mr-1"></i> Cetak
            </button>
        </div>
    </div>

    <!-- Lembar Dokumen A4 -->
    <div class="sheet-a4">
        <div class="sheet-title">DATA PTK / GURU <?= htmlspecialchars(strtoupper($nama_sekolah), ENT_QUOTES, 'UTF-8'); ?></div>

        <!-- I. DATA PRIBADI PTK -->
        <div class="sec-head">I. Data Pribadi PTK</div>
        <table class="tbl-doc">
            <tr>
                <th style="width:18%;">Nama Lengkap</th>
                <td style="width:31%;"><strong><?= $v($g, 'nama_lengkap'); ?></strong></td>
                <th style="width:16%;">Jenis Kelamin</th>
                <td style="width:17%;"><?= $v($g, 'jk'); ?></td>
                <td rowspan="8" style="width:18%;text-align:center;vertical-align:middle;">
                    <div class="foto-box">
                        <?php if ($foto_url !== ''): ?>
                            <img src="<?= $foto_url; ?>" alt="Foto PTK">
                        <?php else: ?>
                            <span>Pas Foto<br>3x4</span>
                        <?php endif; ?>
                    </div>
                </td>
            </tr>
            <tr>
                <th>NIK</th>
                <td><?= $v($g, 'nik'); ?></td>
                <th>NUPTK</th>
                <td><?= $v($g, 'nuptk'); ?></td>
            </tr>
            <tr>
                <th>Tempat, Tgl Lahir</th>
                <td><?= $v($g, 'tmp_lahir'); ?>, <?= htmlspecialchars(tanggal_indo_guru($g->tgl_lahir ?? ''), ENT_QUOTES, 'UTF-8'); ?></td>
                <th>Agama</th>
                <td><?= $v($g, 'agama'); ?></td>
            </tr>
            <tr>
                <th>Nama Ibu Kandung</th>
                <td><?= $v($g, 'nama_ibu_kandung'); ?></td>
                <th>No. KK</th>
                <td><?= $v($g, 'no_kk'); ?></td>
            </tr>
            <tr>
                <th>NPWP</th>
                <td><?= $v($g, 'npwp'); ?></td>
                <th>Nama Wajib Pajak</th>
                <td><?= $v($g, 'nama_wajib_pajak'); ?></td>
            </tr>
            <tr>
                <th>Kewarganegaraan</th>
                <td><?= $v($g, 'kewarganegaraan', 'WNI'); ?></td>
                <th>Status Perkawinan</th>
                <td><?= $v($g, 'status_perkawinan'); ?></td>
            </tr>
            <tr>
                <th>No. HP / WA</th>
                <td><?= $v($g, 'no_hp'); ?></td>
                <th>Email</th>
                <td><?= $v($g, 'email'); ?></td>
            </tr>
            <tr>
                <th>Nama Suami/Istri</th>
                <td><?= $v($g, 'nama_suami_istri'); ?></td>
                <th>NIP Suami/Istri</th>
                <td><?= $v($g, 'nip_suami_istri'); ?></td>
            </tr>
            <tr>
                <th>Pekerjaan Suami/Istri</th>
                <td colspan="3"><?= htmlspecialchars((string) ($pekerjaan_suami_istri ?? ($g->pekerjaan_suami_istri ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
        </table>

        <!-- II. DATA ALAMAT -->
        <div class="sec-head">II. Data Alamat</div>
        <table class="tbl-doc">
            <tr>
                <th style="width:20%;">Provinsi</th>
                <td style="width:30%;"><?= htmlspecialchars((string) ($wilayah_guru['provinsi'] ?? ($g->provinsi ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
                <th style="width:20%;">Kabupaten / Kota</th>
                <td style="width:30%;"><?= htmlspecialchars((string) ($wilayah_guru['kabupaten'] ?? ($g->kabupaten ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr>
                <th>Kecamatan</th>
                <td><?= htmlspecialchars((string) ($wilayah_guru['kecamatan'] ?? ($g->kecamatan ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
                <th>Desa / Kelurahan</th>
                <td><?= htmlspecialchars((string) ($wilayah_guru['desa'] ?? ($g->desa ?? '-')), ENT_QUOTES, 'UTF-8'); ?></td>
            </tr>
            <tr>
                <th>Alamat Jalan</th>
                <td><?= $v($g, 'alamat_jalan'); ?></td>
                <th>RT / RW</th>
                <td><?= $v($g, 'rt'); ?> / <?= $v($g, 'rw'); ?></td>
            </tr>
            <tr>
                <th>Dusun</th>
                <td colspan="3"><?= $v($g, 'dusun'); ?></td>
            </tr>
        </table>

        <!-- III. DATA KEPEGAWAIAN -->
        <div class="sec-head">III. Data Kepegawaian</div>
        <table class="tbl-doc">
            <tr>
                <th style="width:20%;">Status Kepegawaian</th>
                <td style="width:30%;"><?= $v($g, 'status_kepegawaian'); ?></td>
                <th style="width:20%;">Jenis PTK</th>
                <td style="width:30%;"><?= $v($g, 'jenis_ptk'); ?></td>
            </tr>
            <tr>
                <th>NIP</th>
                <td><?= $v($g, 'nip'); ?></td>
                <th>NUPTK</th>
                <td><?= $v($g, 'nuptk'); ?></td>
            </tr>
            <tr>
                <th>NIY / NIGK</th>
                <td><?= $v($g, 'niy_nigk'); ?></td>
                <th>SK Pengangkatan</th>
                <td><?= $v($g, 'sk_pengangkatan'); ?></td>
            </tr>
            <tr>
                <th>TMT Pengangkatan</th>
                <td><?= $tgl($g, 'tmt_pengangkatan'); ?></td>
                <th>Lembaga Pengangkat</th>
                <td><?= $v($g, 'lembaga_pengangkat'); ?></td>
            </tr>
        </table>


        <!-- IV. SERTIFIKASI -->
        <div class="sec-head">IV. Sertifikasi</div>
        <table class="tbl-doc">
            <thead>
                <tr>
                    <th style="width:5%;">No</th>
                    <th style="width:20%;">Jenis Sertifikasi</th>
                    <th style="width:20%;">Nomor Sertifikat</th>
                    <th style="width:10%;">Tahun</th>
                    <th style="width:18%;">Bidang Studi</th>
                    <th style="width:13%;">NRG</th>
                    <th style="width:14%;">No. Peserta</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($sertifikasi)): ?>
                    <?php $no = 1;
                    foreach ($sertifikasi as $s): ?>
                        <tr>
                            <td style="text-align:center;"><?= $no++; ?></td>
                            <td><?= $v($s, 'jenis_sertifikasi'); ?></td>
                            <td><?= $v($s, 'nomor_sertifikasi'); ?></td>
                            <td style="text-align:center;"><?= $v($s, 'tahun_sertifikasi'); ?></td>
                            <td><?= $v($s, 'bidang_studi'); ?></td>
                            <td><?= $v($s, 'nrg'); ?></td>
                            <td><?= $v($s, 'nomor_peserta'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:#64748b;">Belum ada data sertifikasi.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- V. RIWAYAT PENDIDIKAN FORMAL -->
        <div class="sec-head">V. Riwayat Pendidikan Formal</div>
        <table class="tbl-doc">
            <thead>
                <tr>
                    <th style="width:5%;">No</th>
                    <th style="width:13%;">Jenjang</th>
                    <th style="width:22%;">Bidang Studi</th>
                    <th style="width:13%;">Gelar</th>
                    <th style="width:25%;">Satuan Pendidikan</th>
                    <th style="width:11%;">Thn Masuk</th>
                    <th style="width:11%;">Thn Lulus</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($pendidikan)): ?>
                    <?php $no = 1;
                    foreach ($pendidikan as $p): ?>
                        <tr>
                            <td style="text-align:center;"><?= $no++; ?></td>
                            <td><?= $v($p, 'jenjang_pendidikan'); ?></td>
                            <td><?= $v($p, 'bidang_studi'); ?></td>
                            <td><?= $v($p, 'gelar_akademik'); ?></td>
                            <td><?= $v($p, 'nama_sekolah'); ?></td>
                            <td style="text-align:center;"><?= $v($p, 'tahun_masuk'); ?></td>
                            <td style="text-align:center;"><?= $v($p, 'tahun_lulus'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="7" style="text-align:center;color:#64748b;">Belum ada data riwayat pendidikan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>



        <!-- VI. RIWAYAT DIKLAT -->
        <div class="sec-head">VI. Riwayat Diklat</div>
        <table class="tbl-doc">
            <thead>
                <tr>
                    <th style="width:5%;">No</th>
                    <th style="width:15%;">Jenis Diklat</th>
                    <th style="width:22%;">Nama Diklat</th>
                    <th style="width:18%;">Penyelenggara</th>
                    <th style="width:12%;">Peran</th>
                    <th style="width:12%;">Tingkat</th>
                    <th style="width:8%;">Tahun</th>
                    <th style="width:8%;">Jam (JP)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($diklat)): ?>
                    <?php $no = 1;
                    foreach ($diklat as $d): ?>
                        <tr>
                            <td style="text-align:center;"><?= $no++; ?></td>
                            <td><?= $v($d, 'jenis_diklat'); ?></td>
                            <td><?= $v($d, 'nama_diklat'); ?></td>
                            <td><?= $v($d, 'penyelenggara'); ?></td>
                            <td><?= $v($d, 'peran'); ?></td>
                            <td><?= $v($d, 'tingkat'); ?></td>
                            <td style="text-align:center;"><?= $v($d, 'tahun'); ?></td>
                            <td style="text-align:center;"><?= $v($d, 'berapa_jam'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center;color:#64748b;">Belum ada data diklat.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- VII. DATA ANAK -->
        <!-- VII. DATA ANAK -->
        <div class="sec-head">VII. Data Anak</div>
        <table class="tbl-doc">
            <thead>
                <tr>
                    <th style="width:5%;">No</th>
                    <th style="width:20%;">Nama Anak</th>
                    <th style="width:12%;">Status</th>
                    <th style="width:6%;">JK</th>
                    <th style="width:15%;">Tempat Lahir</th>
                    <th style="width:11%;">Tgl Lahir</th>
                    <th style="width:13%;">Jenjang</th>
                    <th style="width:9%;">Thn Masuk</th>
                    <th style="width:9%;">Thn Lulus</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($anak)): ?>
                    <?php $no = 1;
                    foreach ($anak as $a): ?>
                        <tr>
                            <td style="text-align:center;"><?= $no++; ?></td>
                            <td><?= $v($a, 'nama'); ?></td>
                            <td><?= $v($a, 'status'); ?></td>
                            <td style="text-align:center;"><?= $v($a, 'jenis_kelamin'); ?></td>
                            <td><?= $v($a, 'tempat_lahir'); ?></td>
                            <td style="text-align:center;"><?= $tgl($a, 'tanggal_lahir'); ?></td>
                            <td><?= $v($a, 'jenjang_pendidikan'); ?></td>
                            <td style="text-align:center;"><?= $v($a, 'tahun_masuk'); ?></td>
                            <td style="text-align:center;"><?= $v($a, 'tahun_lulus'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="9" style="text-align:center;color:#64748b;">Belum ada data anak.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- VIII. RIWAYAT PENUGASAN -->
        <div class="sec-head">VIII. Riwayat Penugasan</div>
        <table class="tbl-doc">
            <thead>
                <tr>
                    <th style="width:5%;">No</th>
                    <th style="width:19%;">No. Surat Tugas</th>
                    <th style="width:11%;">Tgl Surat</th>
                    <th style="width:11%;">TMT Tugas</th>
                    <th style="width:10%;">Status</th>
                    <th style="width:17%;">Tugas Tambahan</th>
                    <th style="width:16%;">Peran</th>
                    <th style="width:11%;">Tgl Keluar</th>
                </tr>
            </thead>
            <tbody>
                <?php if (!empty($penugasan)): ?>
                    <?php $no = 1;
                    foreach ($penugasan as $t): ?>
                        <tr>
                            <td style="text-align:center;"><?= $no++; ?></td>
                            <td><?= $v($t, 'no_surat_tugas'); ?></td>
                            <td style="text-align:center;"><?= $tgl($t, 'tanggal_surat_tugas'); ?></td>
                            <td style="text-align:center;"><?= $tgl($t, 'tmt_tugas'); ?></td>
                            <td style="text-align:center;"><?= $v($t, 'status_sekolah'); ?></td>
                            <td><?= htmlspecialchars((string) ($t->nama_tugas_tambahan ?? ($t->tugas_tambahan ?? ($t->tugas_tambahan_id ?? '-'))), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><?= htmlspecialchars((string) ($t->nama_peran ?? ($t->peran ?? ($t->peran_id ?? '-'))), ENT_QUOTES, 'UTF-8'); ?></td>
                            <td style="text-align:center;"><?= $tgl($t, 'tanggal_keluar'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php else: ?>
                    <tr>
                        <td colspan="8" style="text-align:center;color:#64748b;">Belum ada data penugasan.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>


        <?php
        $sts_profil = strtolower(trim((string) ($guru->status ?? '')));
        $tampil_keluar = !empty($is_nonaktif) || ($sts_profil === 'nonaktif');
        $alasan_keluar = $info_keluar['keluar_karena'] ?? ($guru->keluar_karena ?? '-');
        $tgl_keluar_raw = $info_keluar['tanggal_keluar'] ?? ($guru->tanggal_keluar ?? null);
        $tgl_keluar = (!empty($tgl_keluar_raw) && $tgl_keluar_raw !== '0000-00-00')
            ? date('d/m/Y', strtotime((string) $tgl_keluar_raw))
            : '-';
        ?>

        <?php if ($tampil_keluar) : ?>
            <div class="mt-6 border border-rose-200 rounded-lg overflow-hidden">
                <div class="bg-rose-50 px-4 py-2 border-b border-rose-200">
                    <h3 class="text-xs font-bold uppercase tracking-wider text-rose-800">
                        Informasi Registrasi Keluar
                    </h3>
                </div>
                <table class="w-full text-xs border-collapse">
                    <tbody>
                        <tr class="border-b border-gray-200">
                            <td class="p-2.5 w-48 font-semibold bg-gray-50 text-gray-700">Status</td>
                            <td class="p-2.5 text-rose-700 font-semibold">Nonaktif</td>
                        </tr>
                        <tr class="border-b border-gray-200">
                            <td class="p-2.5 w-48 font-semibold bg-gray-50 text-gray-700">Keluar Karena</td>
                            <td class="p-2.5 text-gray-900"><?= htmlspecialchars((string) ($alasan_keluar ?: '-'), ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                        <tr>
                            <td class="p-2.5 w-48 font-semibold bg-gray-50 text-gray-700">Tanggal Keluar</td>
                            <td class="p-2.5 text-gray-900"><?= htmlspecialchars($tgl_keluar, ENT_QUOTES, 'UTF-8'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
    (function() {
        function unlockScrollOnce() {
            const wrap = document.getElementById('profilGuruWrap');
            if (!wrap) return;

            // Lepas kunci overflow pada ancestor konten saja (bukan sidebar <aside>)
            let el = wrap.parentElement;
            let scrollTarget = null;

            while (el && el !== document.body && el !== document.documentElement) {
                if (el.tagName === 'ASIDE') {
                    el = el.parentElement;
                    continue;
                }
                const cs = window.getComputedStyle(el);
                const hasOverflow = cs.overflowY === 'hidden' || cs.overflowY === 'auto' || cs.overflowY === 'scroll';
                if (hasOverflow) {
                    el.style.maxHeight = 'none';
                    el.style.height = 'auto';
                    if (el.tagName === 'MAIN' || el.scrollHeight > el.clientHeight) {
                        el.style.overflowY = 'auto';
                        el.style.overflowX = 'hidden';
                        if (!scrollTarget) scrollTarget = el;
                    } else {
                        el.style.overflowY = 'visible';
                    }
                }
                el = el.parentElement;
            }

            // Pastikan html & body tidak mengunci scroll
            document.documentElement.style.overflowY = 'auto';
            document.documentElement.style.overflowX = 'hidden';
            document.documentElement.style.height = 'auto';
            document.body.style.overflowY = 'auto';
            document.body.style.overflowX = 'hidden';
            document.body.style.height = 'auto';

            // Jika ada lebih dari satu container yang punya scrollbar vertikal di luar sidebar,
            // matikan overflow-y pada container yang lebih dalam agar scrollbar hanya satu.
            const allNodes = Array.from(document.querySelectorAll('main, main *'));
            const scrollable = allNodes.filter((node) => {
                if (node.closest('aside')) return false;
                const s = window.getComputedStyle(node);
                return (s.overflowY === 'auto' || s.overflowY === 'scroll') && node.scrollHeight > node.clientHeight + 8;
            });

            if (scrollable.length > 1) {
                scrollable.slice(1).forEach((inner) => {
                    inner.style.overflowY = 'visible';
                    inner.style.maxHeight = 'none';
                });
            }
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', unlockScrollOnce);
        } else {
            unlockScrollOnce();
        }
        window.addEventListener('load', () => setTimeout(unlockScrollOnce, 150));
    })();
</script>