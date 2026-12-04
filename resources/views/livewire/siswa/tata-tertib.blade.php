<div>
    <!-- Header Halaman -->
    <div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Tata Tertib & Panduan Asesmen CBT</h1>
            <p class="text-sm text-neutral-500 mt-1">Pedoman pelaksanaan ujian berbasis komputer untuk menjamin integritas dan kelancaran evaluasi belajar.</p>
        </div>
        <div>
            <a
                href="{{ route('siswa.ujian.index') }}"
                class="inline-flex items-center space-x-2 px-4 py-2.5 bg-primary text-white rounded-lg text-sm font-semibold hover:bg-primary-700 transition shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3"/>
                </svg>
                <span>Lihat Ujian Tersedia</span>
            </a>
        </div>
    </div>

    <!-- Grid Poin Tata Tertib Utama -->
    <div class="grid grid-cols-1 md:grid-cols-2 gap-5 mb-8">
        <!-- 1. Mode Fullscreen -->
        <div class="cbt-card-lift group relative overflow-hidden bg-gradient-to-br from-white via-white to-primary-50/50 dark:from-neutral-900 dark:via-neutral-900 dark:to-primary-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl shadow-xs">
            <div class="h-1 w-full bg-gradient-to-r from-primary-500 to-indigo-500 opacity-85"></div>
            <div class="pointer-events-none absolute -bottom-3 -right-3 w-24 h-24 text-primary-500 opacity-[0.06] -rotate-12 group-hover:rotate-0 group-hover:scale-110 transition-all duration-300">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                </svg>
            </div>
            <div class="relative p-5 flex items-start space-x-3.5">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-primary-500 to-blue-600 text-white shadow-md shadow-primary-500/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8V4m0 0h4M4 4l5 5m11-5h-4m4 0v4m0-4l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">1. Wajib Mode Layar Penuh (Fullscreen)</h3>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1.5 leading-relaxed">
                        Saat tombol "Mulai Ujian" ditekan, browser akan otomatis beralih ke mode layar penuh. Keluar dari mode layar penuh baik sengaja maupun tidak sengaja akan dicatat sebagai pelanggaran anti-cheat.
                    </p>
                </div>
            </div>
        </div>

        <!-- 2. Larangan Pindah Tab/Aplikasi -->
        <div class="cbt-card-lift group relative overflow-hidden bg-gradient-to-br from-white via-white to-danger-50/50 dark:from-neutral-900 dark:via-neutral-900 dark:to-danger-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl shadow-xs">
            <div class="h-1 w-full bg-gradient-to-r from-danger-500 to-rose-500 opacity-85"></div>
            <div class="pointer-events-none absolute -bottom-3 -right-3 w-24 h-24 text-danger-500 opacity-[0.06] -rotate-12 group-hover:rotate-0 group-hover:scale-110 transition-all duration-300">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
            </div>
            <div class="relative p-5 flex items-start space-x-3.5">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-danger-500 to-rose-600 text-white shadow-md shadow-danger-500/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">2. Larangan Pindah Tab / Aplikasi</h3>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1.5 leading-relaxed">
                        Sistem mendeteksi perpindahan fokus jendela (<code class="bg-neutral-100 dark:bg-neutral-800 px-1 py-0.5 rounded font-mono text-[11px]">blur</code>) dan tab disembunyikan (<code class="bg-neutral-100 dark:bg-neutral-800 px-1 py-0.5 rounded font-mono text-[11px]">visibilitychange</code>). Membuka aplikasi lain akan langsung menghentikan ujian Anda di server.
                    </p>
                </div>
            </div>
        </div>

        <!-- 3. Pemblokiran Tombol & Clipboard -->
        <div class="cbt-card-lift group relative overflow-hidden bg-gradient-to-br from-white via-white to-warning-50/50 dark:from-neutral-900 dark:via-neutral-900 dark:to-warning-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl shadow-xs">
            <div class="h-1 w-full bg-gradient-to-r from-warning-500 to-amber-500 opacity-85"></div>
            <div class="pointer-events-none absolute -bottom-3 -right-3 w-24 h-24 text-warning-500 opacity-[0.06] -rotate-12 group-hover:rotate-0 group-hover:scale-110 transition-all duration-300">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                </svg>
            </div>
            <div class="relative p-5 flex items-start space-x-3.5">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-warning-500 to-amber-600 text-white shadow-md shadow-warning-500/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">3. Pemblokiran Tombol Pintas & Salin</h3>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1.5 leading-relaxed">
                        Fitur klik kanan (context menu), salin-tempel (Ctrl+C, Ctrl+V), tangkapan layar (PrintScreen), serta fungsi Developer Tools (F12, Ctrl+Shift+I) dinonaktifkan secara otomatis selama ujian berlangsung.
                    </p>
                </div>
            </div>
        </div>

        <!-- 4. Penanganan Pelanggaran & Token Baru -->
        <div class="cbt-card-lift group relative overflow-hidden bg-gradient-to-br from-white via-white to-accent-50/50 dark:from-neutral-900 dark:via-neutral-900 dark:to-accent-950/20 border border-neutral-200/80 dark:border-neutral-800 rounded-2xl shadow-xs">
            <div class="h-1 w-full bg-gradient-to-r from-accent-500 to-teal-500 opacity-85"></div>
            <div class="pointer-events-none absolute -bottom-3 -right-3 w-24 h-24 text-accent-500 opacity-[0.06] -rotate-12 group-hover:rotate-0 group-hover:scale-110 transition-all duration-300">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-full h-full">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                </svg>
            </div>
            <div class="relative p-5 flex items-start space-x-3.5">
                <div class="w-11 h-11 rounded-2xl bg-gradient-to-br from-accent-500 to-teal-600 text-white shadow-md shadow-accent-500/20 flex items-center justify-center shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                    </svg>
                </div>
                <div>
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">4. Kebijakan Sanksi & Token Baru</h3>
                    <p class="text-xs text-neutral-600 dark:text-neutral-400 mt-1.5 leading-relaxed">
                        Jika terjadi pelanggaran, sesi Anda langsung dihentikan di server (<strong class="text-danger">status: dilanggar</strong>). Siswa hanya dapat mengikuti ujian kembali jika Guru pengawas memberikan token baru yang telah diregenerasi.
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Panduan Teknis Pengerjaan -->
    <div class="bg-white border border-neutral-200 rounded-xl p-6 shadow-xs mb-8">
        <h2 class="text-base font-bold text-neutral-900 mb-4 pb-2 border-b border-neutral-100 flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
            <span>Panduan Teknis Selama Pengerjaan Ujian</span>
        </h2>

        <div class="space-y-4 text-xs text-neutral-700 leading-relaxed">
            <div class="flex items-start space-x-3">
                <span class="w-5 h-5 rounded-full bg-neutral-100 text-neutral-800 font-bold flex items-center justify-center shrink-0">A</span>
                <div>
                    <strong class="text-neutral-900 block font-semibold mb-0.5">Penyimpanan Jawaban Otomatis (Autosave):</strong>
                    Setiap pilihan yang Anda klik langsung disimpan ke database server secara instan. Jika koneksi terputus sesaat atau halaman termuat ulang tanpa sengaja, jawaban terakhir Anda tetap tersimpan aman.
                </div>
            </div>

            <div class="flex items-start space-x-3">
                <span class="w-5 h-5 rounded-full bg-neutral-100 text-neutral-800 font-bold flex items-center justify-center shrink-0">B</span>
                <div>
                    <strong class="text-neutral-900 block font-semibold mb-0.5">Penanda Soal Ragu-Ragu:</strong>
                    Gunakan centang "Ragu-Ragu" untuk menandai butir soal yang belum Anda yakini jawabannya. Tombol nomor soal akan berubah warna menjadi kuning agar Anda dapat memeriksanya kembali sebelum mengumpulkan.
                </div>
            </div>

            <div class="flex items-start space-x-3">
                <span class="w-5 h-5 rounded-full bg-neutral-100 text-neutral-800 font-bold flex items-center justify-center shrink-0">C</span>
                <div>
                    <strong class="text-neutral-900 block font-semibold mb-0.5">Penulisan Rumus Matematika, Fisika, dan Kimia:</strong>
                    Soal sains dirender menggunakan mesin KaTeX dan mhchem. Pastikan koneksi internet stabil agar seluruh simbol matematika seperti pecahan, akar kuadrat, serta reaksi kimia tampil dengan jelas.
                </div>
            </div>

            <div class="flex items-start space-x-3">
                <span class="w-5 h-5 rounded-full bg-neutral-100 text-neutral-800 font-bold flex items-center justify-center shrink-0">D</span>
                <div>
                    <strong class="text-neutral-900 block font-semibold mb-0.5">Pengumpulan Jawaban (Submit):</strong>
                    Saat Anda selesai menjawab semua pertanyaan, tekan tombol "Kumpulkan Ujian" dan konfirmasi pada dialog pop-up. Setelah ujian dikumpulkan, Anda tidak dapat mengubah jawaban kembali.
                </div>
            </div>
        </div>
    </div>
</div>
