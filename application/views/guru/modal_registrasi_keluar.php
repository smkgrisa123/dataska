<!-- MODAL REGISTRASI KELUAR PTK -->
<div x-show="openModalKeluar" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-sm p-4">
    <div @click.away="openModalKeluar = false" class="bg-white dark:bg-gray-800 rounded-2xl w-full max-w-lg overflow-hidden shadow-xl border border-gray-200 dark:border-gray-700 max-h-[90vh] flex flex-col">

        <!-- Header Modal -->
        <div class="px-6 py-4 border-b border-gray-200 dark:border-gray-700 flex justify-between items-center bg-[#1b2a47]">
            <h3 class="font-bold text-white text-sm flex items-center gap-2">
                <i class="fa-solid fa-right-from-bracket text-rose-400"></i> Registrasi Keluar PTK
            </h3>
            <button @click="openModalKeluar = false" class="text-gray-300 hover:text-white">
                <i class="fa-solid fa-xmark text-lg"></i>
            </button>
        </div>

        <!-- Body Form -->
        <div class="p-6 overflow-y-auto space-y-4 text-xs">
            <form :action="'<?= site_url('guru/registrasi_keluar/'); ?>' + guruIdKeluar" method="POST" class="space-y-4" autocomplete="off">

                <!-- KELOMPOK 4: Keluar -->
                <div class="p-4 bg-rose-50/60 dark:bg-rose-900/10 rounded-xl border border-rose-200 dark:border-rose-900/30 space-y-3">
                    <span class="font-bold text-rose-600 dark:text-rose-400 block text-[11px] uppercase tracking-wider">Informasi Keluar PTK</span>
                    <div>
                        <label class="block font-semibold mb-1 text-gray-600 dark:text-gray-300">Keluar Karena *</label>
                        <select name="keluar_karena" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                            <option value="">-- Pilih Alasan Keluar --</option>
                            <option value="Mutasi">Mutasi</option>
                            <option value="Resign / Mengundurkan Diri">Resign / Mengundurkan Diri</option>
                            <option value="Pensiun">Pensiun</option>
                            <option value="Wafat">Wafat</option>
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold mb-1 text-gray-600 dark:text-gray-300">Tanggal Keluar *</label>
                        <input type="date" name="tanggal_keluar" required class="w-full px-3 py-2 border rounded-lg dark:bg-gray-700 dark:border-gray-600 dark:text-white">
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex justify-end gap-2 pt-4 border-t border-gray-200 dark:border-gray-700">
                    <button type="button" @click="openModalKeluar = false" class="px-4 py-2 bg-gray-200 dark:bg-gray-700 text-gray-700 dark:text-gray-300 rounded-lg">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-rose-600 hover:bg-rose-700 text-white rounded-lg shadow-sm">Simpan Registrasi Keluar</button>
                </div>
            </form>
        </div>

    </div>
</div>