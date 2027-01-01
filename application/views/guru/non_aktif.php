<?php
$role_bersih = strtolower(trim((string) ($role ?? $this->session->userdata('role'))));
$is_staf     = ($role_bersih === 'staf');
?>

<link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.tailwindcss.min.css">
<script src="https://code.jquery.com/jquery-3.7.0.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
<script src="https://cdn.datatables.net/1.13.6/js/dataTables.tailwindcss.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<div class="p-6" x-data="ptkNonAktifApp()">

    <?php if ($this->session->flashdata('success')): ?>
        <script>
            document.addEventListener('DOMContentLoaded', function() {
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: '<?= $this->session->flashdata('success'); ?>',
                    showConfirmButton: false,
                    timer: 3000,
                    timerProgressBar: true
                });
            });
        </script>
    <?php endif; ?>

    <!-- Header & Toolbar -->
    <div class="bg-white dark:bg-gray-800 p-4 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 mb-4 flex flex-col gap-4">
        <div class="flex items-center justify-between pb-3 border-b border-gray-200 dark:border-gray-700">
            <div class="flex items-center gap-2">
                <div class="p-2 bg-rose-50 dark:bg-rose-900/30 text-rose-600 dark:text-rose-400 rounded-lg">
                    <i class="fa-solid fa-user-slash text-base"></i>
                </div>
                <div>
                    <h2 class="text-xs font-bold text-gray-800 dark:text-white uppercase tracking-wider">Data PTK Non Aktif</h2>
                    <span class="text-[11px] text-gray-500 dark:text-gray-400">Arsip Pendidik & Tenaga Kependidikan yang Sudah Keluar</span>
                </div>
            </div>
            <a href="<?= site_url('guru'); ?>" class="px-3 py-1.5 bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-semibold rounded-lg transition">
                <i class="fa-solid fa-arrow-left mr-1"></i> Kembali ke Aktif
            </a>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <?php if (!$is_staf) : ?>
                <button :disabled="selectedIds.length !== 1"
                    @click="aktifkanKembali()"
                    :class="selectedIds.length === 1 ? 'bg-emerald-600 hover:bg-emerald-700 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-400 cursor-not-allowed'"
                    class="px-4 py-2 text-xs font-semibold rounded-lg flex items-center shadow-sm transition">
                    <i class="fa-solid fa-rotate-left mr-2"></i> Aktifkan Kembali
                </button>

                <button :disabled="selectedIds.length === 0"
                    @click="hapusData()"
                    :class="selectedIds.length > 0 ? 'bg-rose-500 hover:bg-rose-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-400 cursor-not-allowed'"
                    class="px-4 py-2 text-xs font-semibold rounded-lg flex items-center shadow-sm transition">
                    <i class="fa-solid fa-trash-can mr-2"></i> Hapus
                </button>
            <?php endif; ?>

            <button :disabled="selectedIds.length !== 1"
                @click="profilGuru()"
                :class="selectedIds.length === 1 ? 'bg-slate-700 hover:bg-slate-800 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-400 cursor-not-allowed'"
                class="px-4 py-2 text-xs font-semibold rounded-lg flex items-center shadow-sm transition">
                <i class="fa-solid fa-user mr-2"></i> Profil Guru
            </button>
        </div>
    </div>

    <!-- Tabel -->
    <div class="bg-white dark:bg-gray-800 rounded-xl shadow-sm border border-gray-200 dark:border-gray-700 p-4">
        <table id="tabelGuruNonAktif" class="w-full text-left border-collapse text-xs whitespace-nowrap">
            <thead>
                <tr class="bg-gray-50 dark:bg-gray-700/50 text-gray-600 dark:text-gray-300 border-b border-gray-200 dark:border-gray-700">
                    <th class="p-3 text-center w-10 no-sort">
                        <input type="checkbox" @change="toggleSelectAll" x-model="selectAll" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                    </th>
                    <th class="p-3">Sts</th>
                    <th class="p-3">Nama Lengkap</th>
                    <th class="p-3">JK</th>
                    <th class="p-3">Tmp. Lahir</th>
                    <th class="p-3">Tgl Lahir</th>
                    <th class="p-3">NIK</th>
                    <th class="p-3">NUPTK</th>
                    <th class="p-3">Jenis PTK</th>
                    <th class="p-3">Keluar Karena</th>
                    <th class="p-3">Tanggal Keluar</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700 text-gray-700 dark:text-gray-300">
                <?php if (!empty($guru)) : ?>
                    <?php foreach ($guru as $row) : ?>
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/30 transition">
                            <td class="p-3 text-center">
                                <input type="checkbox" value="<?= $row->id; ?>" x-model="selectedIds" class="rounded border-gray-300 text-blue-600 focus:ring-blue-500">
                            </td>
                            <td class="p-3">
                                <span class="px-2 py-1 bg-rose-100 text-rose-700 rounded text-xs font-semibold">Nonaktif</span>
                            </td>
                            <td class="p-3 font-medium text-gray-900 dark:text-white"><?= htmlspecialchars($row->nama_lengkap, ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= htmlspecialchars($row->jk ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= htmlspecialchars($row->tmp_lahir ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= !empty($row->tgl_lahir) && $row->tgl_lahir !== '0000-00-00' ? date('d/m/Y', strtotime($row->tgl_lahir)) : '-'; ?></td>
                            <td class="p-3"><?= htmlspecialchars($row->nik ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= htmlspecialchars($row->nuptk ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= htmlspecialchars($row->jenis_ptk ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= htmlspecialchars($row->keluar_karena ?? '-', ENT_QUOTES, 'UTF-8'); ?></td>
                            <td class="p-3"><?= !empty($row->tanggal_keluar) && $row->tanggal_keluar !== '0000-00-00' ? date('d/m/Y', strtotime($row->tanggal_keluar)) : '-'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    $(document).ready(function() {
        var table = $('#tabelGuruNonAktif').DataTable({
            "scrollY": "350px",
            "scrollX": true,
            "scrollCollapse": true,
            "paging": true,
            "autoWidth": false,
            "order": [
                [2, "asc"]
            ],
            "columnDefs": [{
                "orderable": false,
                "targets": [0, 1]
            }]
        });
        setTimeout(function() {
            table.columns.adjust();
        }, 200);
        $(window).on('resize', function() {
            table.columns.adjust();
        });
    });

    function ptkNonAktifApp() {
        return {
            selectedIds: [],
            selectAll: false,
            toggleSelectAll() {
                if (this.selectAll) {
                    this.selectedIds = [...document.querySelectorAll('#tabelGuruNonAktif tbody input[type="checkbox"]')].map(el => el.value);
                } else {
                    this.selectedIds = [];
                }
            },
            profilGuru() {
                if (this.selectedIds.length !== 1) return;
                window.location.href = '<?= base_url('guru/profil/'); ?>' + this.selectedIds[0];
            },
            aktifkanKembali() {
                if (this.selectedIds.length !== 1) return;
                window.location.href = '<?= base_url('guru/aktifkan_kembali/'); ?>' + this.selectedIds[0];
            },
            hapusData() {
                if (this.selectedIds.length === 0) return;
                Swal.fire({
                    title: 'Apakah Anda yakin?',
                    text: 'Data PTK non-aktif yang dipilih akan dihapus secara permanen!',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#e11d48',
                    cancelButtonColor: '#6b7280',
                    confirmButtonText: 'Ya, Hapus!',
                    cancelButtonText: 'Batal'
                }).then((result) => {
                    if (result.isConfirmed) {
                        let form = document.createElement('form');
                        form.method = 'POST';
                        form.action = '<?= base_url('guru/hapus_bulk') ?>';
                        this.selectedIds.forEach(id => {
                            let input = document.createElement('input');
                            input.type = 'hidden';
                            input.name = 'ids[]';
                            input.value = id;
                            form.appendChild(input);
                        });
                        document.body.appendChild(form);
                        form.submit();
                    }
                });
            }
        }
    }
</script>