<div class="space-y-6 pb-12" x-data="{}" x-init="$nextTick(() => { if (window.renderKatex) window.renderKatex($el); })">
    <!-- Breadcrumb & Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-xl border border-neutral-200 shadow-sm">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-neutral-500 uppercase tracking-wider mb-1">
                <a href="{{ auth()->user()->isAdmin() ? route('admin.ujian.index') : route('guru.ujian.index') }}" class="hover:text-accent-700 transition">Jadwal Ujian</a>
                <span>/</span>
                <span class="text-neutral-800">{{ $ujianId ? 'Edit Ujian' : 'Tambah Baru' }}</span>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900 tracking-tight">
                {{ $ujianId ? 'Edit Ujian: ' . $judul : 'Buat Jadwal Ujian Baru' }}
            </h1>
            <p class="text-sm text-neutral-500 mt-1">Konfigurasi jadwal, token anti-cheat, kelas sasaran, dan butir soal ujian.</p>
        </div>
        <div class="flex items-center gap-3">
            <a
                href="{{ auth()->user()->isAdmin() ? route('admin.ujian.index') : route('guru.ujian.index') }}"
                class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-50 text-sm font-medium transition cursor-pointer"
            >
                Batal
            </a>
            <button
                type="button"
                wire:click="save"
                wire:loading.attr="disabled"
                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-accent-700 hover:bg-accent-800 text-white font-medium text-sm transition cursor-pointer shadow-sm disabled:opacity-50"
            >
                <span wire:loading.remove wire:target="save">Simpan Pengaturan Ujian</span>
                <span wire:loading wire:target="save">Menyimpan...</span>
            </button>
        </div>
    </div>

    @if ($errors->any())
        <div class="p-4 rounded-xl bg-danger-50 border border-danger-200 text-danger-900 text-sm">
            <div class="font-bold flex items-center gap-2 mb-1">
                <svg class="w-5 h-5 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                </svg>
                Terdapat beberapa kesalahan pengisian form:
            </div>
            <ul class="list-disc list-inside space-y-0.5 text-xs text-danger-700">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Kolom Kiri: Konfigurasi Ujian (5 cols) -->
        <div class="lg:col-span-5 space-y-6">
            <!-- Kartu Informasi Dasar & Jadwal -->
            <div class="bg-white p-5 rounded-xl border border-neutral-200 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-neutral-900 border-b border-neutral-100 pb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-accent-600"></span>
                    Informasi & Jadwal Ujian
                </h2>

                <!-- Mata Pelajaran -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 dark:text-neutral-300 mb-1">
                        Mata Pelajaran <span class="text-danger-600">*</span>
                    </label>

                    @if ($mapels->count() === 1)
                        @php $singleMapel = $mapels->first(); @endphp
                        <div class="flex items-center justify-between p-3 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800/80">
                            <div class="flex items-center space-x-2.5">
                                <span class="w-2.5 h-2.5 rounded-full bg-accent-600"></span>
                                <div>
                                    <span class="font-bold text-sm text-neutral-900 dark:text-white">{{ $singleMapel->nama }}</span>
                                    <span class="text-xs text-neutral-500 dark:text-neutral-400 ml-1">({{ $singleMapel->kode }})</span>
                                </div>
                            </div>
                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded text-xs font-semibold bg-accent-100 dark:bg-accent-950 text-accent-800 dark:text-accent-300 border border-accent-200 dark:border-accent-800">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/>
                                </svg>
                                <span>Terkunci (Mata Pelajaran Anda)</span>
                            </span>
                        </div>
                        <input type="hidden" wire:model="mata_pelajaran_id" value="{{ $singleMapel->id }}">
                    @else
                        <x-searchable-select
                            wire:model.live="mata_pelajaran_id"
                            placeholder="-- Pilih Mata Pelajaran --"
                        >
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach ($mapels as $mapel)
                                <option value="{{ $mapel->id }}">{{ $mapel->nama }} ({{ $mapel->kode }})</option>
                            @endforeach
                        </x-searchable-select>
                        <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-1">Hanya menampilkan mata pelajaran yang ditugaskan kepada Anda.</p>
                    @endif
                    @error('mata_pelajaran_id') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>

                <!-- Judul Ujian -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Judul Ujian <span class="text-danger-600">*</span></label>
                    <input
                        type="text"
                        wire:model="judul"
                        placeholder="Contoh: Penilaian Harian Fisika - Gelombang Elektromagnetik"
                        class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                    >
                </div>

                <!-- Kategori Ujian -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Kategori Ujian <span class="text-danger-600">*</span></label>
                    <select
                        wire:model="kategori_evaluasi"
                        class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 bg-white text-neutral-900 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                    >
                        @foreach ($kategoriEvaluasiOptions as $katOpt)
                            <option value="{{ $katOpt }}">{{ $katOpt }}</option>
                        @endforeach
                    </select>
                    @error('kategori_evaluasi') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>

                <!-- Deskripsi / Petunjuk -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Deskripsi / Petunjuk Pengerjaan</label>
                    <textarea
                        wire:model="deskripsi"
                        rows="2"
                        placeholder="Tuliskan petunjuk umum pengerjaan ujian bagi siswa..."
                        class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                    ></textarea>
                </div>

                <!-- Token Ujian -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Token Ujian <span class="text-danger-600">*</span></label>
                    <div class="flex items-center gap-2">
                        <input
                            type="text"
                            wire:model="token"
                            maxlength="10"
                            placeholder="TOKEN"
                            class="w-full px-3 py-2 text-sm font-mono font-bold tracking-widest uppercase rounded-lg border border-neutral-300 bg-neutral-50 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                        >
                        <button
                            type="button"
                            wire:click="generateNewToken"
                            title="Generate Token Baru"
                            class="px-3 py-2 text-xs font-medium rounded-lg bg-neutral-800 text-white hover:bg-neutral-900 transition shrink-0 cursor-pointer"
                        >
                            Acak Baru
                        </button>
                    </div>
                    <p class="text-[11px] text-neutral-400 mt-1">Siswa wajib memasukkan token ini sebelum memulai pengerjaan.</p>
                </div>

                <!-- Waktu Mulai & Waktu Selesai -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-2">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Waktu Mulai <span class="text-danger-600">*</span></label>
                        <input
                            type="datetime-local"
                            wire:model="waktu_mulai"
                            class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Waktu Selesai <span class="text-danger-600">*</span></label>
                        <input
                            type="datetime-local"
                            wire:model="waktu_selesai"
                            class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                        >
                    </div>
                </div>

                <!-- Durasi & KKM -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">Durasi Pengerjaan (Menit) <span class="text-danger-600">*</span></label>
                        <input
                            type="number"
                            wire:model="durasi_menit"
                            min="1"
                            max="600"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                        >
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-700 mb-1">KKM Kelulusan <span class="text-danger-600">*</span></label>
                        <input
                            type="number"
                            step="0.01"
                            wire:model="kkm"
                            min="0"
                            max="100"
                            class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                        >
                    </div>
                </div>

                <!-- Batas Minimal Submit -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-1">Batas Minimal Waktu Submit (Menit)</label>
                    <input
                        type="number"
                        wire:model="min_submit_minutes"
                        min="0"
                        max="600"
                        placeholder="0"
                        class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700"
                    >
                    <p class="text-[11px] text-neutral-500 mt-1">
                        Isi <strong>0</strong> jika siswa bebas submit kapan saja. Contoh: durasi 90 menit dan diisi <strong>75</strong>, maka tombol Selesai baru aktif setelah menit ke-75.
                    </p>
                    @error('min_submit_minutes') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                </div>
            </div>

            <!-- Kartu Kelas Target & Opsi Anti-Cheat/Ujian -->
            <div class="bg-white p-5 rounded-xl border border-neutral-200 shadow-sm space-y-4">
                <h2 class="text-base font-bold text-neutral-900 border-b border-neutral-100 pb-3 flex items-center gap-2">
                    <span class="w-2 h-2 rounded-full bg-accent-600"></span>
                    Kelas Sasaran & Opsi
                </h2>

                <!-- Target Kelas -->
                <div>
                    <label class="block text-xs font-semibold text-neutral-700 mb-2">Pilih Kelas yang Mengikuti Ujian <span class="text-danger-600">*</span></label>
                    <div class="grid grid-cols-2 gap-2 max-h-40 overflow-y-auto p-2 bg-neutral-50 rounded-lg border border-neutral-200">
                        @foreach ($kelasList as $kelas)
                            <label class="flex items-center gap-2 text-xs text-neutral-800 cursor-pointer select-none">
                                <input
                                    type="checkbox"
                                    value="{{ $kelas->id }}"
                                    wire:model="selectedKelasIds"
                                    class="rounded border-neutral-300 text-accent-700 focus:ring-accent-700"
                                >
                                <span>{{ $kelas->nama }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>

                <!-- Opsi Tambahan -->
                <div class="space-y-3 pt-2 border-t border-neutral-100">
                    <!-- Toggle Proteksi Anti-Cheat Browser -->
                    <div class="p-3 rounded-lg border transition-colors {{ $is_anti_cheat ? 'bg-amber-50/70 border-amber-200 dark:bg-amber-950/20 dark:border-amber-900/50' : 'bg-neutral-50 border-neutral-200 dark:bg-neutral-800/40 dark:border-neutral-700' }}">
                        <label class="flex items-start gap-2.5 cursor-pointer select-none">
                            <input
                                type="checkbox"
                                wire:model.live="is_anti_cheat"
                                class="mt-0.5 rounded border-neutral-300 text-amber-600 focus:ring-amber-600"
                            >
                            <div class="flex-1 min-w-0">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-bold text-neutral-900 dark:text-white flex items-center gap-1.5">
                                        <svg class="w-4 h-4 {{ $is_anti_cheat ? 'text-amber-600' : 'text-neutral-400' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
                                        </svg>
                                        Proteksi Anti-Cheat Browser
                                    </span>
                                    <span class="text-[10px] font-semibold px-2 py-0.5 rounded-full {{ $is_anti_cheat ? 'bg-amber-100 text-amber-800 dark:bg-amber-900/50 dark:text-amber-300' : 'bg-neutral-200 text-neutral-700 dark:bg-neutral-700 dark:text-neutral-300' }}">
                                        {{ $is_anti_cheat ? 'Aktif (Ketat)' : 'Nonaktif (Fleksibel)' }}
                                    </span>
                                </div>
                                <p class="text-[11px] text-neutral-500 dark:text-neutral-400 mt-1 leading-snug">
                                    {{ $is_anti_cheat ? 'Wajibkan fullscreen otomatis, blokir pindah tab / split screen, blokir klik kanan & inspect element, serta kunci sesi ujian.' : 'Ujian fleksibel tanpa fullscreen paksa atau pemblokiran tab (cocok untuk latihan mandiri, remedial santai, atau tugas rumah).' }}
                                </p>
                            </div>
                        </label>
                    </div>

                    <label class="flex items-center gap-2.5 text-xs text-neutral-800 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model="acak_soal"
                            class="rounded border-neutral-300 text-accent-700 focus:ring-accent-700"
                        >
                        <span><strong>Acak Urutan Soal</strong> (tiap siswa menerima urutan soal berbeda)</span>
                    </label>

                    <label class="flex items-center gap-2.5 text-xs text-neutral-800 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model="acak_opsi"
                            class="rounded border-neutral-300 text-accent-700 focus:ring-accent-700"
                        >
                        <span><strong>Acak Urutan Pilihan Ganda</strong> (opsi A-E diacak per siswa)</span>
                    </label>

                    <!-- Target Agama Otomatis dari Mata Pelajaran -->
                    @if ($selectedMapelAgama)
                        <div class="p-3 rounded-lg border border-emerald-200 bg-emerald-50/70">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold text-emerald-950">Mapel Agama Otomatis: {{ $selectedMapelAgama }}</span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-600 text-white">Filter Aktif</span>
                            </div>
                            <p class="text-[11px] text-emerald-800 leading-snug mt-1">
                                Ujian ini otomatis hanya tampil dan dapat dikerjakan oleh siswa beragama <strong>{{ $selectedMapelAgama }}</strong> sesuai pengaturan Mata Pelajaran.
                            </p>
                        </div>
                    @else
                        <div class="space-y-1.5">
                            <label class="block text-xs font-medium text-neutral-700">Target Agama Peserta (Opsional)</label>
                            <select
                                wire:model="target_agama"
                                class="w-full px-3 py-2 rounded-lg border border-neutral-200 bg-white text-xs text-neutral-900 focus:outline-none focus:border-neutral-900"
                            >
                                <option value="">Semua Agama (Ujian Umum)</option>
                                @foreach (\App\Models\User::AGAMA_OPTIONS as $ag)
                                    <option value="{{ $ag }}">Khusus Agama {{ $ag }}</option>
                                @endforeach
                            </select>
                            <p class="text-[11px] text-neutral-500">
                                Kosongkan untuk ujian umum. Untuk mapel agama resmi, target agama terdeteksi otomatis dari pengaturan Mata Pelajaran.
                            </p>
                            @error('target_agama') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <label class="flex items-center gap-2.5 text-xs text-neutral-800 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model.live="tampilkan_nilai"
                            class="rounded border-neutral-300 text-accent-700 focus:ring-accent-700"
                        >
                        <span><strong>Tampilkan Nilai</strong> kepada siswa (langsung atau sesuai jadwal rilis)</span>
                    </label>

                    @if ($tampilkan_nilai)
                        <div class="pl-6 space-y-1">
                            <label for="nilai_dirilis_pada" class="block text-[11px] font-semibold text-neutral-700">
                                Jadwal Rilis Nilai Otomatis <span class="text-neutral-400 font-normal">(Opsional)</span>
                            </label>
                            <input
                                type="datetime-local"
                                id="nilai_dirilis_pada"
                                wire:model="nilai_dirilis_pada"
                                class="w-full sm:w-72 px-3 py-1.5 text-xs rounded-lg border border-neutral-300 bg-white focus:outline-none focus:border-primary"
                            />
                            <p class="text-[11px] text-neutral-500">
                                Kosongkan jika nilai langsung tampil saat siswa selesai submit. Jika diisi, nilai otomatis tersembunyi sampai waktu tersebut tiba.
                            </p>
                            @error('nilai_dirilis_pada') <p class="text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>
                    @endif

                    <label class="flex items-center gap-2.5 text-xs text-neutral-800 cursor-pointer select-none">
                        <input
                            type="checkbox"
                            wire:model="is_active"
                            class="rounded border-neutral-300 text-accent-700 focus:ring-accent-700"
                        >
                        <span><strong>Status Aktif</strong> (ujian dapat diakses sesuai jadwal waktu mulai)</span>
                    </label>

                    @if ($is_remedial || $is_susulan)
                        <div class="p-3.5 rounded-xl border {{ $is_susulan ? 'border-sky-300 bg-sky-50/70' : 'border-amber-300 bg-amber-50/70' }} space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <span class="text-xs font-bold {{ $is_susulan ? 'text-sky-950' : 'text-amber-950' }}">
                                    {{ $is_susulan ? 'Peserta Khusus Ujian Susulan (Belum Pernah Ikut)' : 'Peserta Khusus Remidi (Di Bawah KKTP)' }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $is_susulan ? 'bg-sky-600' : 'bg-amber-600' }} text-white">
                                    {{ count($selectedTargetSiswaIds) }} Siswa Dipilih
                                </span>
                            </div>
                            <p class="text-[11px] {{ $is_susulan ? 'text-sky-800' : 'text-amber-800' }} leading-snug">
                                @if ($is_susulan)
                                    Hanya siswa yang dicentang di bawah ini yang dapat melihat &amp; mengerjakan ujian susulan. <strong>Siswa yang sudah mengikuti ujian utama tidak akan melihat ujian ini.</strong>
                                @else
                                    Hanya siswa yang dicentang di bawah ini yang dapat melihat &amp; mengerjakan ujian remidi. <strong>Nilai ujian asli sebelumnya tetap tersimpan aman dan tidak tertimpa.</strong>
                                @endif
                            </p>
                            <div class="max-h-44 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 p-2 rounded-lg border {{ $is_susulan ? 'border-sky-200' : 'border-amber-200' }} bg-white">
                                @forelse ($remedialStudents as $rs)
                                    <label class="flex items-center gap-2 text-xs text-neutral-800 p-1 rounded {{ $is_susulan ? 'hover:bg-sky-50' : 'hover:bg-amber-50' }} cursor-pointer">
                                        <input
                                            type="checkbox"
                                            value="{{ $rs->id }}"
                                            wire:model.live="selectedTargetSiswaIds"
                                            class="rounded border-neutral-300 {{ $is_susulan ? 'text-sky-600 focus:ring-sky-500' : 'text-amber-600 focus:ring-amber-500' }}"
                                        >
                                        <span class="truncate">{{ $rs->name }} ({{ $rs->kelas->nama ?? '-' }})</span>
                                    </label>
                                @empty
                                    <div class="col-span-2 text-[11px] text-neutral-500 py-2 text-center">Pilih kelas sasaran untuk menampilkan daftar siswa.</div>
                                @endforelse
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Kolom Kanan: Butir Soal & Bobot Poin (7 cols) -->
        <div class="lg:col-span-7 space-y-6">
            <div class="bg-white p-5 rounded-xl border border-neutral-200 shadow-sm space-y-4">
                <!-- Header Butir Soal & Summary Counter -->
                <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-neutral-100 pb-3">
                    <div>
                        <h2 class="text-base font-bold text-neutral-900 flex items-center gap-2">
                            <span class="w-2 h-2 rounded-full bg-accent-600"></span>
                            Butir Soal Ujian ({{ count($selectedSoalIds) }} Soal)
                        </h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Total Bobot Poin: <strong class="text-neutral-900">{{ number_format($totalPoin, 2) }}</strong> Poin</p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2">
                        @if (count($selectedSoalIds) > 0)
                            <button
                                type="button"
                                wire:click="clearSelectedSoals"
                                class="px-2.5 py-1.5 rounded-lg border border-rose-200 bg-rose-50 hover:bg-rose-100 text-rose-700 text-xs font-medium transition cursor-pointer"
                                title="Kosongkan semua soal terpilih untuk mengganti dengan soal remidi baru"
                            >
                                Kosongkan Soal
                            </button>
                        @endif
                        <button
                            type="button"
                            wire:click="selectAllBankSoal"
                            class="px-2.5 py-1.5 rounded-lg border border-neutral-200 bg-neutral-50 hover:bg-neutral-100 text-neutral-700 text-xs font-medium transition cursor-pointer"
                        >
                            Pilih Semua Mapel
                        </button>
                        <button
                            type="button"
                            wire:click="openSoalModal"
                            class="px-3 py-1.5 rounded-lg bg-accent-700 hover:bg-accent-800 text-white text-xs font-medium transition cursor-pointer flex items-center gap-1.5 shadow-sm"
                        >
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                            </svg>
                            Pilih dari Bank Soal
                        </button>
                    </div>
                </div>

                @if (! empty($qualityReport['missing_key']) || ! empty($qualityReport['missing_poin']) || ! empty($qualityReport['duplicates']))
                    <div class="rounded-xl border border-amber-300 bg-amber-50 p-3.5 text-xs text-amber-950 space-y-2">
                        <div class="font-bold flex items-center gap-2 text-amber-900">
                            <span>⚠</span>
                            <span>Peringatan Kualitas Soal Sebelum Ujian Diaktifkan</span>
                        </div>
                        @if (! empty($qualityReport['missing_key']))
                            <div>
                                <span class="font-semibold text-rose-700">Kunci jawaban kosong ({{ count($qualityReport['missing_key']) }}):</span>
                                <span class="text-amber-900">{{ implode(' • ', array_column($qualityReport['missing_key'], 'label')) }}</span>
                            </div>
                        @endif
                        @if (! empty($qualityReport['missing_poin']))
                            <div>
                                <span class="font-semibold text-rose-700">Bobot poin 0 ({{ count($qualityReport['missing_poin']) }}):</span>
                                <span class="text-amber-900">{{ implode(' • ', array_column($qualityReport['missing_poin'], 'label')) }}</span>
                            </div>
                        @endif
                        @if (! empty($qualityReport['duplicates']))
                            <div>
                                <span class="font-semibold text-amber-800">Teks soal duplikat ({{ count($qualityReport['duplicates']) }}):</span>
                                <span class="text-amber-900">{{ implode(' • ', $qualityReport['duplicates']) }}</span>
                            </div>
                        @endif
                    </div>
                @endif

                <!-- Daftar Soal Terpilih -->
                <div class="space-y-3">
                    @forelse ($selectedSoals as $index => $soal)
                        <div
                            wire:key="selected-soal-{{ $soal->id }}"
                            class="p-4 rounded-xl border border-neutral-200 bg-neutral-50/50 hover:bg-white transition-all space-y-3"
                        >
                            <div class="flex items-start justify-between gap-3">
                                <div class="flex items-center gap-2">
                                    <span class="w-6 h-6 rounded-full bg-neutral-900 text-white text-xs font-bold flex items-center justify-center shrink-0">
                                        {{ $index + 1 }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded text-[11px] font-semibold uppercase bg-neutral-200 text-neutral-800">
                                        {{ str_replace('_', ' ', $soal->tipe) }}
                                    </span>
                                    @if ($soal->kategoriSoal)
                                        <span class="text-xs text-neutral-500">• {{ $soal->kategoriSoal->nama }}</span>
                                    @endif
                                </div>

                                <!-- Kontrol Urutan & Hapus -->
                                <div class="flex items-center gap-1">
                                    <button
                                        type="button"
                                        wire:click="moveSoalUp({{ $index }})"
                                        @disabled($index === 0)
                                        title="Pindah ke Atas"
                                        class="p-1 rounded text-neutral-500 hover:text-neutral-900 hover:bg-neutral-200 disabled:opacity-30 cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="moveSoalDown({{ $index }})"
                                        @disabled($index === count($selectedSoalIds) - 1)
                                        title="Pindah ke Bawah"
                                        class="p-1 rounded text-neutral-500 hover:text-neutral-900 hover:bg-neutral-200 disabled:opacity-30 cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                        </svg>
                                    </button>
                                    <button
                                        type="button"
                                        wire:click="removeSelectedSoal({{ $soal->id }})"
                                        title="Hapus dari Ujian Ini"
                                        class="p-1 rounded text-danger-600 hover:bg-danger-50 transition cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                        </svg>
                                    </button>
                                </div>
                            </div>

                            <!-- Preview Cuplikan Pertanyaan (KaTeX Math) -->
                            <div class="text-xs text-neutral-800 line-clamp-2 math-content">
                                {!! nl2br(e(Str::limit($soal->pertanyaan, 180))) !!}
                            </div>

                            <!-- Input Bobot Poin Override -->
                            <div class="flex items-center justify-between pt-2 border-t border-neutral-100 text-xs">
                                <span class="text-neutral-500">Bobot Poin Soal Ini:</span>
                                <div class="flex items-center gap-1.5">
                                    <input
                                        type="text"
                                        inputmode="decimal"
                                        wire:model.live.debounce.300ms="soalOverrides.{{ $soal->id }}"
                                        class="w-20 px-2 py-1 text-xs text-right font-semibold rounded border border-neutral-300 focus:outline-none focus:border-accent-700 bg-white"
                                    >
                                    <span class="text-neutral-600 font-medium">Poin</span>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center border-2 border-dashed border-neutral-200 rounded-xl">
                            <svg class="w-10 h-10 mx-auto text-neutral-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                            </svg>
                            <p class="font-medium text-xs text-neutral-600">Belum ada butir soal yang ditambahkan ke ujian ini.</p>
                            <p class="text-[11px] text-neutral-400 mt-1">Klik tombol "Pilih dari Bank Soal" di atas untuk menambahkan butir soal.</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

    <!-- Modal Pemilih Soal dari Bank Soal -->
    @if ($isSoalModalOpen)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-neutral-950/60 flex items-center justify-center p-4"
            x-data
            @keydown.escape.window="$wire.closeSoalModal()"
        >
            <div class="bg-white w-full max-w-4xl rounded-2xl shadow-2xl border border-neutral-200 overflow-hidden flex flex-col max-h-[90vh]">
                <!-- Modal Header -->
                <div class="px-6 py-4 bg-neutral-900 text-white flex items-center justify-between shrink-0">
                    <div>
                        <h3 class="font-bold text-base">Pilih Butir Soal dari Bank Soal</h3>
                        <p class="text-xs text-neutral-300 mt-0.5">Centang butir soal yang ingin dimasukkan ke dalam jadwal ujian ini.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeSoalModal"
                        class="p-1 rounded text-neutral-400 hover:text-white transition cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <!-- Modal Filters -->
                <div class="p-4 bg-neutral-50 border-b border-neutral-200 shrink-0 space-y-2.5">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <input
                                type="text"
                                wire:model.live.debounce.300ms="modalSearch"
                                placeholder="Cari teks pertanyaan butir soal..."
                                class="w-full px-3 py-1.5 text-xs rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 bg-white"
                            >
                        </div>
                        <div>
                            <x-searchable-select
                                wire:model.live="modalFilterKategoriId"
                                placeholder="Semua Paket Bank Soal"
                            >
                                <option value="">Semua Paket Bank Soal</option>
                                @foreach ($kategoris as $kat)
                                    <option value="{{ $kat->id }}">{{ $kat->nama }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                        <div>
                            <x-searchable-select
                                wire:model.live="modalFilterTipe"
                                placeholder="Semua Tipe Soal"
                            >
                                <option value="">Semua Tipe Soal</option>
                                @foreach (\App\Models\Soal::typeLabels() as $typeKey => $typeLabel)
                                    <option value="{{ $typeKey }}">{{ $typeLabel }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                    </div>

                    @if ($modalFilterKategoriId)
                        <div class="flex items-center justify-between pt-1">
                            <span class="text-xs text-neutral-500">
                                Menyaring butir soal dari paket terpilih.
                            </span>
                            <button
                                type="button"
                                wire:click="selectAllFromKategori({{ $modalFilterKategoriId }})"
                                class="px-2.5 py-1 bg-accent-100 hover:bg-accent-200 text-accent-800 rounded text-xs font-semibold transition cursor-pointer"
                            >
                                + Pilih Semua Soal dari Paket Ini
                            </button>
                        </div>
                    @endif
                </div>

                <!-- Modal Question List -->
                <div class="p-4 overflow-y-auto space-y-2 flex-1">
                    @forelse ($bankSoals as $bSoal)
                        @php
                            $isSelected = in_array($bSoal->id, $selectedSoalIds);
                        @endphp
                        <div
                            wire:key="modal-bsoal-{{ $bSoal->id }}"
                            wire:click="toggleSelectSoal({{ $bSoal->id }})"
                            class="p-3 rounded-lg border cursor-pointer transition select-none flex items-start gap-3 {{ $isSelected ? 'bg-accent-50/60 border-accent-300' : 'bg-white border-neutral-200 hover:bg-neutral-50' }}"
                        >
                            <input
                                type="checkbox"
                                @checked($isSelected)
                                class="mt-0.5 rounded border-neutral-300 text-accent-700 focus:ring-accent-700 pointer-events-none"
                            >
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2 mb-1">
                                    <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-neutral-200 text-neutral-800">
                                        {{ \App\Models\Soal::typeLabel($bSoal->tipe) }}
                                    </span>
                                    @if ($bSoal->wacana)
                                        <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200">
                                            Wacana: {{ \Illuminate\Support\Str::limit($bSoal->wacana->judul, 28) }}
                                        </span>
                                        <button
                                            type="button"
                                            wire:click.stop="selectAllFromWacana({{ $bSoal->wacana->id }})"
                                            class="px-2 py-0.5 rounded text-[10px] font-bold bg-sky-600 text-white hover:bg-sky-700 cursor-pointer"
                                        >
                                            + Semua Soal Wacana Ini
                                        </button>
                                    @endif
                                    <span class="text-[11px] font-semibold text-neutral-600">
                                        {{ $bSoal->poin }} Poin
                                    </span>
                                    @if ($bSoal->kategoriSoal)
                                        <span class="text-[11px] text-neutral-400">• {{ $bSoal->kategoriSoal->nama }}</span>
                                    @endif
                                </div>
                                <div class="text-xs text-neutral-800 line-clamp-2 math-content">
                                    {!! nl2br(e(Str::limit($bSoal->pertanyaan, 200))) !!}
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="py-12 text-center text-neutral-400">
                            <p class="text-xs font-medium text-neutral-600">Tidak ada butir soal yang sesuai filter.</p>
                            <p class="text-[11px] text-neutral-400 mt-1">Pastikan sudah membuat butir soal di menu Bank Soal dengan mata pelajaran terkait.</p>
                        </div>
                    @endforelse
                </div>

                <!-- Modal Footer -->
                <div class="px-6 py-3 bg-neutral-50 border-t border-neutral-200 flex items-center justify-between shrink-0">
                    <span class="text-xs font-medium text-neutral-600">
                        {{ count($selectedSoalIds) }} butir soal terpilih
                    </span>
                    <button
                        type="button"
                        wire:click="closeSoalModal"
                        class="px-4 py-2 rounded-lg bg-neutral-900 text-white text-xs font-medium hover:bg-black transition cursor-pointer"
                    >
                        Selesai Memilih
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>
