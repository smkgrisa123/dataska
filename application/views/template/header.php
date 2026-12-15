<?php
$ci_hdr       = &get_instance();
$role_hdr     = strtolower(trim((string) $ci_hdr->session->userdata('role')));
$is_admin_hdr = ($role_hdr === 'administrator');
$log_staf_hdr = [];
$jml_log_hdr  = 0;

if ($is_admin_hdr && $ci_hdr->db->table_exists('log_aktivitas_staf')) {
    $log_staf_hdr = $ci_hdr->db
        ->order_by('created_at', 'DESC')
        ->limit(15)
        ->get('log_aktivitas_staf')
        ->result();

    $jml_log_hdr = $ci_hdr->db
        ->where('dibaca_admin', 0)
        ->count_all_results('log_aktivitas_staf');
}
?>
<!DOCTYPE html>
<html lang="id" x-data="{ darkMode: localStorage.getItem('darkMode') === 'true', sidebarOpen: true }" :class="{ 'dark': darkMode }">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($title) ? $title : 'Dashboard' ?></title>
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            darkMode: 'class',
        }
    </script>
    <!-- FontAwesome untuk Icon -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Alpine.js untuk Interaksi -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.x.x/dist/cdn.min.js"></script>
</head>

<body class="bg-gray-100 dark:bg-gray-900 text-gray-800 dark:text-gray-100 font-sans transition-colors duration-300">
    <div class="flex h-screen overflow-hidden">

        <!-- Panggil Sidebar di sini -->
        <?php $this->load->view('template/sidebar'); ?>

        <!-- Main Content Area Wrapper -->
        <div class="flex-1 flex flex-col overflow-hidden">

            <!-- Top Navbar -->
            <header class="h-16 bg-white dark:bg-gray-800 border-b border-gray-200 dark:border-gray-700 flex items-center justify-between px-6 transition-colors duration-300 shrink-0">
                <!-- Info Satuan Pendidikan / Selamat Pagi -->
                <div class="flex items-center space-x-3">
                    <span class="text-xl">☀️</span>
                    <div>
                        <p class="text-xs text-gray-500 dark:text-gray-400"
                            x-data="{
                   salam: '',
                   init() {
                       const jam = new Date().getHours();
                       if (jam >= 4 && jam < 11) this.salam = 'Selamat pagi';
                       else if (jam >= 11 && jam < 15) this.salam = 'Selamat siang';
                       else if (jam >= 15 && jam < 18) this.salam = 'Selamat sore';
                       else this.salam = 'Selamat malam';
                   }
                }">
                            <span x-text="salam">Selamat pagi</span>,
                            <span class="font-bold text-gray-800 dark:text-gray-200 uppercase">
                                <?= htmlspecialchars($this->session->userdata('nama') ?? 'PENGGUNA'); ?>
                            </span>
                        </p>
                        <p class="text-[11px] text-gray-400 dark:text-gray-500">WALI KELAS SMK GRISA</p>
                    </div>
                </div>

                <!-- Right Nav: Location, Bell Notification (Admin), Dark Mode Toggle, Profile Dropdown -->
                <div class="flex items-center space-x-3 sm:space-x-4">
                    <!-- Wilayah Badge -->
                    <div class="hidden md:flex items-center text-xs bg-gray-100 dark:bg-gray-700 px-3 py-1.5 rounded-full text-gray-600 dark:text-gray-300"
                        x-data="{
         lokasi: 'MEMUAT LOKASI...',
         init() {
             if (navigator.geolocation) {
                 navigator.geolocation.getCurrentPosition(
                     position => {
                         const lat = position.coords.latitude;
                         const lon = position.coords.longitude;
                         
                         fetch(`https://nominatim.openstreetmap.org/reverse?format=json&lat=${lat}&lon=${lon}&zoom=14&addressdetails=1`)
                             .then(res => res.json())
                             .then(data => {
                                 if (data && data.address) {
                                     const addr = data.address;
                                     const desa = addr.village || addr.suburb || addr.hamlet || addr.neighborhood || '';
                                     const kecamatan = addr.town || addr.city_district || addr.subdistrict || '';
                                     const kabupaten = addr.city || addr.county || addr.municipality || 'BANYUWANGI';
                                     const provinsi = addr.state || 'JAWA TIMUR';
                                     
                                     let wilayahUtama = [];
                                     if (desa) wilayahUtama.push(desa.toUpperCase());
                                     if (kecamatan) wilayahUtama.push(kecamatan.toUpperCase());
                                     
                                     let textUtama = wilayahUtama.length > 0 ? wilayahUtama.join(', ') : provinsi.toUpperCase();
                                     let textKab = kabupaten.replace(/Kabupaten|Kota/gi, '').trim().toUpperCase();
                                     
                                     this.lokasi = `${textUtama} <span class='text-gray-400'>| KAB. ${textKab}</span>`;
                                 } else {
                                     this.lokasi = 'JAWA TIMUR <span class=\'text-gray-400\'>| KAB. BANYUWANGI</span>';
                                 }
                             })
                             .catch(() => {
                                 this.lokasi = 'JAWA TIMUR <span class=\'text-gray-400\'>| KAB. BANYUWANGI</span>';
                             });
                     },
                     () => {
                         // Fallback default jika GPS tidak diizinkan
                         this.lokasi = 'JAWA TIMUR <span class=\'text-gray-400\'>| KAB. BANYUWANGI</span>';
                     },
                     { timeout: 10000 }
                 );
             } else {
                 this.lokasi = 'JAWA TIMUR <span class=\'text-gray-400\'>| KAB. BANYUWANGI</span>';
             }
         }
     }">
                        <i class="fa-solid fa-location-dot text-red-500 mr-1.5"></i>
                        <span x-html="lokasi">JAWA TIMUR <span class="text-gray-400">| KAB. BANYUWANGI</span></span>
                    </div>

                    <?php if ($is_admin_hdr): ?>
                        <!-- Tombol Lonceng Notifikasi Edit Staf di Sebelah Lokasi -->
                        <div class="relative" x-data="{ bellOpen: false }">
                            <button type="button"
                                @click="bellOpen = !bellOpen"
                                @click.outside="bellOpen = false"
                                title="Pemberitahuan Edit Data Staf"
                                class="relative p-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none transition-colors cursor-pointer">
                                <i class="fa-solid fa-bell text-amber-500"></i>
                                <?php if ($jml_log_hdr > 0): ?>
                                    <span class="absolute -top-0.5 -right-0.5 min-w-[18px] h-[18px] px-1 rounded-full bg-rose-600 text-white text-[10px] font-bold flex items-center justify-center leading-none shadow">
                                        <?= (int) $jml_log_hdr; ?>
                                    </span>
                                <?php endif; ?>
                            </button>

                            <!-- Dropdown Daftar Pesan Edit Staf -->
                            <div x-show="bellOpen"
                                x-transition:enter="transition ease-out duration-100"
                                x-transition:enter-start="transform opacity-0 scale-95"
                                x-transition:enter-end="transform opacity-100 scale-100"
                                x-transition:leave="transition ease-in duration-75"
                                x-transition:leave-start="transform opacity-100 scale-100"
                                x-transition:leave-end="transform opacity-0 scale-95"
                                style="display: none;"
                                class="fixed sm:absolute right-4 sm:right-0 mt-2 w-80 sm:w-96 bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 z-50 overflow-hidden text-left">

                                <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900/60 border-b border-gray-100 dark:border-gray-700 flex items-center justify-between gap-2">
                                    <div>
                                        <p class="text-xs font-bold text-gray-800 dark:text-white">Pemberitahuan Edit Staf</p>
                                        <p class="text-[10px] text-gray-500 dark:text-gray-400">
                                            <?= $jml_log_hdr > 0 ? (int) $jml_log_hdr . ' perubahan belum dibaca' : 'Semua sudah dibaca'; ?>
                                        </p>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <?php if ($jml_log_hdr > 0): ?>
                                            <a href="<?= site_url('dashboard/tandai_log_dibaca'); ?>"
                                                class="text-[11px] font-semibold text-blue-600 hover:text-blue-700 dark:text-blue-400">
                                                Tandai dibaca
                                            </a>
                                        <?php endif; ?>
                                        <?php if (!empty($log_staf_hdr)): ?>
                                            <a href="<?= site_url('dashboard/bersihkan_log_dibaca'); ?>"
                                                onclick="return confirm('Hapus semua pemberitahuan yang sudah dibaca?');"
                                                title="Bersihkan yang sudah dibaca"
                                                class="text-[11px] font-semibold text-amber-600 hover:text-amber-700 dark:text-amber-400">
                                                Bersihkan
                                            </a>
                                            <a href="<?= site_url('dashboard/hapus_semua_log'); ?>"
                                                onclick="return confirm('Yakin ingin menghapus semua pemberitahuan edit staf?');"
                                                title="Hapus semua pemberitahuan"
                                                class="text-[11px] font-semibold text-rose-600 hover:text-rose-700 dark:text-rose-400">
                                                Hapus semua
                                            </a>
                                        <?php endif; ?>
                                    </div>
                                </div>

                                <div class="max-h-80 overflow-y-auto divide-y divide-gray-100 dark:divide-gray-700/70">
                                    <?php if (!empty($log_staf_hdr)): ?>
                                        <?php foreach ($log_staf_hdr as $log): ?>
                                            <?php
                                            $waktu        = strtotime($log->created_at);
                                            $tanggal_indo = date('d-m-Y', $waktu);
                                            $jam_indo     = date('H:i', $waktu);
                                            $belum_dibaca = ((int) ($log->dibaca_admin ?? 0) === 0);
                                            ?>
                                            <div class="p-3 text-xs flex items-start justify-between gap-2 <?= $belum_dibaca ? 'bg-amber-50/70 dark:bg-amber-950/20' : ''; ?>">
                                                <div class="flex-1 min-w-0">
                                                    <div class="flex items-center justify-between gap-2 mb-1">
                                                        <span class="font-semibold text-gray-800 dark:text-white">
                                                            <?= htmlspecialchars($log->nama_staf); ?> (Staf)
                                                        </span>
                                                        <span class="text-[10px] text-gray-400 whitespace-nowrap">
                                                            <?= $jam_indo; ?> WIB &bull; <?= $tanggal_indo; ?>
                                                        </span>
                                                    </div>
                                                    <p class="text-gray-700 dark:text-gray-300 leading-snug">
                                                        Mengedit data <span class="font-semibold"><?= htmlspecialchars($log->modul); ?></span> atas nama
                                                        <span class="font-semibold text-sky-700 dark:text-sky-400"><?= htmlspecialchars($log->target_nama); ?></span>
                                                        &mdash; <span class="font-medium"><?= htmlspecialchars($log->perubahan_detail); ?></span>.
                                                    </p>
                                                </div>
                                                <a href="<?= site_url('dashboard/hapus_log/' . (int) $log->id); ?>"
                                                    onclick="return confirm('Hapus pemberitahuan ini?');"
                                                    title="Hapus pemberitahuan"
                                                    class="p-1.5 text-gray-400 hover:text-rose-600 hover:bg-rose-50 dark:hover:bg-rose-950/40 rounded-lg transition-colors shrink-0">
                                                    <i class="fa-solid fa-trash-can text-[11px]"></i>
                                                </a>
                                            </div>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <p class="p-4 text-xs text-gray-400 italic text-center">Belum ada perubahan data dari staf.</p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Dark Mode Toggle Button -->
                    <button onclick="toggleDarkMode()" class="p-2 rounded-lg text-gray-600 dark:text-gray-300 hover:bg-gray-100 dark:hover:bg-gray-700 focus:outline-none transition-colors">
                        <i class="fa-solid fa-sun hidden dark:block text-yellow-400"></i>
                        <i class="fa-solid fa-moon block dark:hidden text-gray-600"></i>
                    </button>

                    <!-- User Profile Dropdown with Alpine.js -->
                    <div class="relative" x-data="{ profileOpen: false }">
                        <?php
                        $nama_user = $this->session->userdata('nama') ?? 'Pengguna';
                        // Membuat inisial otomatis dari 2 kata pertama
                        $words = explode(' ', trim($nama_user));
                        $inisial = strtoupper(substr($words[0], 0, 1) . (isset($words[1]) ? substr($words[1], 0, 1) : ''));
                        ?>

                        <button @click="profileOpen = !profileOpen" @click.away="profileOpen = false" class="flex items-center space-x-2 bg-blue-600 hover:bg-blue-700 text-white pl-2 pr-4 py-1.5 rounded-full text-xs font-medium focus:outline-none transition-colors cursor-pointer">
                            <span class="bg-blue-800 w-6 h-6 flex items-center justify-center rounded-full font-bold"><?= htmlspecialchars($inisial); ?></span>
                            <span><?= htmlspecialchars($nama_user); ?></span>
                            <i class="fa-solid fa-chevron-down text-[10px] ml-1 transition-transform" :class="{ 'rotate-180': profileOpen }"></i>
                        </button>

                        <!-- Box Dropdown Menu -->
                        <div x-show="profileOpen"
                            x-transition:enter="transition ease-out duration-100"
                            x-transition:enter-start="transform opacity-0 scale-95"
                            x-transition:enter-end="transform opacity-100 scale-100"
                            x-transition:leave="transition ease-in duration-75"
                            x-transition:leave-start="transform opacity-100 scale-100"
                            x-transition:leave-end="transform opacity-0 scale-95"
                            class="absolute right-0 mt-2 w-64 bg-white dark:bg-gray-800 rounded-2xl shadow-xl border border-gray-200 dark:border-gray-700 py-3 px-3 z-50 text-gray-800 dark:text-gray-100">

                            <div class="flex items-center space-x-3 px-3 py-2 border-b border-gray-100 dark:border-gray-700">
                                <div class="bg-blue-600 text-white w-8 h-8 flex items-center justify-center rounded-full font-bold text-xs shrink-0">GRISA</div>
                                <div class="overflow-hidden">
                                    <p class="font-bold text-xs truncate">SMKS PGRI PESANGGARAN</p>
                                    <p class="text-[10px] text-gray-400 truncate">Satuan Pendidikan SMK</p>
                                </div>
                            </div>

                            <a href="#" class="flex items-center px-3 py-2.5 mt-2 text-xs font-medium rounded-xl hover:bg-gray-100 dark:hover:bg-gray-700/60 transition-colors">
                                <span class="w-7 h-7 bg-blue-50 dark:bg-blue-900/40 text-blue-600 dark:text-blue-400 rounded-lg flex items-center justify-center mr-2.5">
                                    <i class="fa-regular fa-user text-xs"></i>
                                </span>
                                <div>
                                    <p class="font-semibold leading-tight">Profile</p>
                                    <p class="text-[10px] text-gray-400">Kelola akun saya</p>
                                </div>
                            </a>

                            <a href="<?= site_url('auth/logout'); ?>" class="flex items-center px-3 py-2.5 text-xs font-medium rounded-xl hover:bg-red-50 dark:hover:bg-red-900/20 text-red-600 dark:text-red-400 transition-colors">
                                <span class="w-7 h-7 bg-red-50 dark:bg-red-900/40 text-red-600 dark:text-red-400 rounded-lg flex items-center justify-center mr-2.5">
                                    <i class="fa-solid fa-right-from-bracket text-xs"></i>
                                </span>
                                <div>
                                    <p class="font-semibold leading-tight">Logout</p>
                                    <p class="text-[10px] text-gray-400">Keluar dari sesi ini</p>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
            </header>