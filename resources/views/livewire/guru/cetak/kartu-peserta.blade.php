@php
    $isPengawasPortal = auth()->check() && auth()->user()->isPengawas();
    $dashRouteName = $isPengawasPortal ? 'pengawas.dashboard' : 'guru.dashboard';
    $printRouteName = $isPengawasPortal ? 'pengawas.cetak.kartu-peserta.print' : 'guru.cetak.kartu-peserta.print';
@endphp
<div class="space-y-6">
    <!-- Header Halaman & Breadcrumb -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs text-neutral-500 dark:text-neutral-400 mb-1">
                <a href="{{ route($dashRouteName) }}" class="hover:text-primary transition">Dashboard</a>
                <span>/</span>
                <span class="text-neutral-700 dark:text-neutral-200 font-medium">Cetak Dokumen</span>
                <span>/</span>
                <span class="text-primary font-semibold">Kartu Peserta Ujian</span>
            </div>
            <h1 class="text-2xl font-black text-neutral-900 dark:text-white tracking-tight">Cetak Kartu Peserta Ujian</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">Pilih kelas atau peserta didik tertentu untuk mencetak kartu fisik ujian CBT format A4 siap cetak.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <!-- Tombol Generate Nomor Peserta Massal -->
            <button
                type="button"
                wire:click="openGenerateModal"
                class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-700 text-neutral-800 dark:text-neutral-200 font-bold text-sm shadow-xs transition cursor-pointer"
                title="Generate Nomor Peserta Ujian Otomatis / Massal"
            >
                <svg class="w-4 h-4 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 20l4-16m2 16l4-16M6 9h14M4 15h14"/>
                </svg>
                <span>Generate No. Peserta</span>
            </button>

            <!-- Tombol Cetak Semua Siswa Kelas Ini -->
            @if ($selectedKelasId)
                <a
                    href="{{ route($printRouteName, ['kelas_id' => $selectedKelasId, 'show_password' => $showPassword ? 1 : 0, 'show_nomor_induk' => $showNomorInduk ? 1 : 0]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white font-bold text-sm shadow-xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                    <span>Cetak Semua (Kelas {{ $selectedKelas->nama ?? '' }})</span>
                </a>
            @endif

            <!-- Tombol Cetak Terpilih -->
            @if (count($selectedStudentIds) > 0)
                <a
                    href="{{ route($printRouteName, ['kelas_id' => $selectedKelasId, 'student_ids' => implode(',', $selectedStudentIds), 'show_password' => $showPassword ? 1 : 0, 'show_nomor_induk' => $showNomorInduk ? 1 : 0]) }}"
                    target="_blank"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-accent-700 hover:bg-accent-800 text-white font-bold text-sm shadow-xs transition cursor-pointer"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>Cetak Terpilih ({{ count($selectedStudentIds) }} Siswa)</span>
                </a>
            @endif
        </div>
    </div>

    <!-- Filter & Opsi Kontrol -->
    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 shadow-xs">
        <div class="grid grid-cols-1 md:grid-cols-12 gap-4 items-center">
            <!-- Filter Kelas -->
            <div class="md:col-span-4">
                <label class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 mb-1.5 uppercase tracking-wider">
                    Pilih Kelas Peserta
                </label>
                <x-searchable-select
                    wire:model.live="selectedKelasId"
                    placeholder="Pilih Kelas Peserta"
                    searchPlaceholder="Cari nama kelas..."
                    buttonClass="w-full px-3.5 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm font-semibold focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary flex items-center justify-between text-left transition cursor-pointer"
                >
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}">Kelas {{ $k->nama }} ({{ $k->users_count }} Siswa)</option>
                    @endforeach
                </x-searchable-select>
            </div>

            <!-- Pencarian Siswa -->
            <div class="md:col-span-4">
                <label class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 mb-1.5 uppercase tracking-wider">
                    Cari Peserta
                </label>
                <div class="relative">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Nama, No Peserta, NISN..."
                        class="w-full pl-10 pr-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary transition placeholder-neutral-400"
                    />
                    <svg class="w-4 h-4 text-neutral-400 absolute left-3.5 top-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                    </svg>
                </div>
            </div>

            <!-- Switch Tampilkan No Induk & Password -->
            <div class="md:col-span-4 flex flex-wrap items-center justify-start md:justify-end gap-4 pt-2 md:pt-5">
                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        wire:model.live="showNomorInduk"
                        class="w-4 h-4 rounded text-primary focus:ring-primary border-neutral-300 dark:border-neutral-700"
                    />
                    <span class="text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Tampilkan No. Induk
                    </span>
                </label>

                <label class="inline-flex items-center gap-2 cursor-pointer select-none">
                    <input
                        type="checkbox"
                        wire:model.live="showPassword"
                        class="w-4 h-4 rounded text-primary focus:ring-primary border-neutral-300 dark:border-neutral-700"
                    />
                    <span class="text-xs font-bold text-neutral-700 dark:text-neutral-300">
                        Cetak Password
                    </span>
                </label>
            </div>
        </div>
    </div>

    <!-- Informasi Pemilihan & Keterangan -->
    <div class="flex flex-wrap items-center justify-between gap-3 text-xs text-neutral-500 dark:text-neutral-400 px-1">
        <div class="flex items-center gap-2">
            <span class="font-bold text-neutral-800 dark:text-neutral-200">{{ $students->total() }}</span> siswa ditemukan
            @if (count($selectedStudentIds) > 0)
                <span class="px-2 py-0.5 rounded-full bg-primary-50 dark:bg-primary-950/60 text-primary font-bold">
                    {{ count($selectedStudentIds) }} siswa dipilih
                </span>
            @endif
        </div>
        <div class="flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-success"></span>
            <span>Standar Layout A4 Grid (2 kolom, siap potong & cetak)</span>
        </div>
    </div>

    <!-- Tabel Daftar Siswa -->
    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-neutral-50 dark:bg-neutral-800/60 border-b border-neutral-200 dark:border-neutral-800 text-[11px] font-bold uppercase tracking-wider text-neutral-600 dark:text-neutral-400">
                    <tr>
                        <th class="py-3.5 px-4 w-12 text-center">
                            <input
                                type="checkbox"
                                wire:model.live="selectAll"
                                class="w-4 h-4 rounded text-primary focus:ring-primary border-neutral-300 dark:border-neutral-700"
                                title="Pilih Semua di Halaman Ini"
                            />
                        </th>
                        <th class="py-3.5 px-4 w-12 text-center">No</th>
                        <th class="py-3.5 px-4">Nama Lengkap & NISN</th>
                        <th class="py-3.5 px-4">Kelas</th>
                        <th class="py-3.5 px-4">Username Login</th>
                        <th class="py-3.5 px-4">Password Awal</th>
                        <th class="py-3.5 px-4 text-center w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800 text-neutral-800 dark:text-neutral-200">
                    @forelse ($students as $index => $student)
                        <tr class="hover:bg-neutral-50/80 dark:hover:bg-neutral-800/40 transition {{ in_array($student->id, $selectedStudentIds) ? 'bg-primary-50/40 dark:bg-primary-950/20' : '' }}">
                            <td class="py-3 px-4 text-center">
                                <input
                                    type="checkbox"
                                    wire:model.live="selectedStudentIds"
                                    value="{{ $student->id }}"
                                    class="w-4 h-4 rounded text-primary focus:ring-primary border-neutral-300 dark:border-neutral-700"
                                />
                            </td>
                            <td class="py-3 px-4 text-center text-xs font-mono text-neutral-400">
                                {{ $students->firstItem() + $index }}
                            </td>
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-3">
                                    <div class="w-8 h-8 rounded-full bg-neutral-200 dark:bg-neutral-700 flex items-center justify-center font-bold text-xs text-neutral-600 dark:text-neutral-300 shrink-0">
                                        {{ substr($student->name, 0, 2) }}
                                    </div>
                                    <div>
                                        <div class="font-bold text-neutral-900 dark:text-white">{{ $student->name }}</div>
                                        <div class="flex items-center gap-2 text-xs text-neutral-500 font-mono">
                                            @if ($student->nomor_peserta)
                                                <span class="px-1.5 py-0.5 rounded bg-primary-50 dark:bg-primary-950/60 text-primary font-bold">No. Peserta: {{ $student->nomor_peserta }}</span>
                                            @endif
                                            <span>NISN: {{ $student->nomor_induk ?? '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="py-3 px-4 font-semibold text-xs">
                                <span class="px-2.5 py-1 rounded-md bg-neutral-100 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 text-neutral-700 dark:text-neutral-300">
                                    {{ $student->kelas->nama ?? '-' }}
                                </span>
                            </td>
                            <td class="py-3 px-4 font-mono font-bold text-xs text-primary">
                                {{ $student->nomor_induk ?: $student->email }}
                            </td>
                            <td class="py-3 px-4 font-mono text-xs text-neutral-600 dark:text-neutral-400">
                                @if ($showPassword)
                                    <span class="px-2 py-0.5 rounded bg-neutral-100 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-300 font-semibold">
                                        {{ $student->nomor_induk ?? 'password123' }}
                                    </span>
                                @else
                                    <span class="text-neutral-400">••••••••</span>
                                @endif
                            </td>
                            <td class="py-3 px-4 text-center">
                                <a
                                    href="{{ route($printRouteName, ['kelas_id' => $selectedKelasId, 'student_ids' => $student->id, 'show_password' => $showPassword ? 1 : 0, 'show_nomor_induk' => $showNomorInduk ? 1 : 0]) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-xs font-semibold text-neutral-700 dark:text-neutral-300 transition cursor-pointer"
                                    title="Cetak kartu untuk {{ $student->name }}"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    <span>Cetak</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-neutral-500">
                                Tidak ada data siswa di kelas ini atau sesuai pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($students->hasPages())
            <div class="p-4 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-800/40">
                {{ $students->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Generate Nomor Peserta Massal -->
    @if ($isGenerateModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-900/60 overflow-y-auto">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl shadow-xl max-w-lg w-full overflow-hidden border border-neutral-200 dark:border-neutral-800 my-8">
                <div class="px-6 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900 dark:text-white">Generate Nomor Peserta Massal</h3>
                        <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">Buat nomor peserta ujian otomatis dengan format kustom & fleksibel.</p>
                    </div>
                    <button
                        type="button"
                        wire:click="closeGenerateModal"
                        class="text-neutral-400 hover:text-neutral-600 dark:hover:text-neutral-300 cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit="processGenerateNomorPeserta" class="p-6 space-y-4">
                    <!-- Opsi Target Generate -->
                    <div>
                        <label class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 uppercase tracking-wider mb-2">
                            Sasaran Peserta
                        </label>
                        <div class="space-y-2">
                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 cursor-pointer hover:bg-neutral-50 dark:hover:bg-neutral-800/50">
                                <input
                                    type="radio"
                                    wire:model.live="generateTarget"
                                    value="kelas"
                                    class="text-primary focus:ring-primary"
                                />
                                <div class="text-xs">
                                    <span class="font-bold text-neutral-800 dark:text-neutral-200">Seluruh Siswa di Kelas Ini (Kelas {{ $selectedKelas->nama ?? '-' }})</span>
                                    <p class="text-neutral-500 text-[11px]">Generate untuk siswa pada kelas yang sedang aktif dipilih.</p>
                                </div>
                            </label>

                            @if (count($selectedStudentIds) > 0)
                                <label class="flex items-center gap-2.5 p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 cursor-pointer hover:bg-neutral-50 dark:hover:bg-neutral-800/50">
                                    <input
                                        type="radio"
                                        wire:model.live="generateTarget"
                                        value="selected"
                                        class="text-primary focus:ring-primary"
                                    />
                                    <div class="text-xs">
                                        <span class="font-bold text-neutral-800 dark:text-neutral-200">Hanya Siswa Terpilih ({{ count($selectedStudentIds) }} Siswa)</span>
                                        <p class="text-neutral-500 text-[11px]">Generate hanya untuk siswa yang Anda centang pada tabel.</p>
                                    </div>
                                </label>
                            @endif

                            <label class="flex items-center gap-2.5 p-3 rounded-xl border border-neutral-200 dark:border-neutral-700 cursor-pointer hover:bg-neutral-50 dark:hover:bg-neutral-800/50">
                                <input
                                    type="radio"
                                    wire:model.live="generateTarget"
                                    value="semua"
                                    class="text-primary focus:ring-primary"
                                />
                                <div class="text-xs">
                                    <span class="font-bold text-neutral-800 dark:text-neutral-200">Seluruh Siswa Sekolah (Semua Kelas)</span>
                                    <p class="text-neutral-500 text-[11px]">Generate berurutan untuk semua siswa yang terdaftar di sistem.</p>
                                </div>
                            </label>
                        </div>
                    </div>

                    <!-- Pengaturan Format Kode & Digit -->
                    <div class="grid grid-cols-3 gap-3">
                        <div class="col-span-1">
                            <label class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 uppercase tracking-wider mb-1">
                                Prefix Kode <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                wire:model.live="generatePrefix"
                                placeholder="Contoh: SAT967-"
                                class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm font-mono focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            @error('generatePrefix') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="col-span-1">
                            <label class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 uppercase tracking-wider mb-1">
                                Mulai Nomor
                            </label>
                            <input
                                type="number"
                                wire:model.live="generateStartNumber"
                                min="1"
                                class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm font-mono focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            @error('generateStartNumber') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="col-span-1">
                            <label class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 uppercase tracking-wider mb-1">
                                Jumlah Digit
                            </label>
                            <input
                                type="number"
                                wire:model.live="generateDigits"
                                min="1"
                                max="8"
                                class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-neutral-900 dark:text-white text-sm font-mono focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary"
                            />
                            @error('generateDigits') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <!-- Contoh Format Hasil -->
                    @php
                        $safeDigits = max(1, min(8, (int) ($generateDigits ?: 3)));
                        $safeStart = max(1, (int) ($generateStartNumber ?: 1));
                    @endphp
                    <div class="p-3 bg-neutral-50 dark:bg-neutral-800/60 rounded-xl border border-neutral-200 dark:border-neutral-700 text-xs">
                        <span class="font-bold text-neutral-700 dark:text-neutral-300">Contoh Hasil:</span>
                        @if (trim($generatePrefix) !== '')
                            <span class="font-mono font-bold text-primary ml-2">{{ sprintf('%s%0'.$safeDigits.'d', $generatePrefix, $safeStart) }}</span>,
                            <span class="font-mono text-neutral-600 dark:text-neutral-400 ml-1">{{ sprintf('%s%0'.$safeDigits.'d', $generatePrefix, $safeStart + 1) }}</span>,
                            <span class="font-mono text-neutral-600 dark:text-neutral-400 ml-1">{{ sprintf('%s%0'.$safeDigits.'d', $generatePrefix, $safeStart + 2) }}</span>, ...
                        @else
                            <span class="italic text-neutral-400 ml-2">Ketik prefix kode terlebih dahulu untuk melihat contoh hasil...</span>
                        @endif
                    </div>

                    <!-- Checkbox Timpa Nomor Lama -->
                    <div class="flex items-center gap-2 pt-1">
                        <input
                            type="checkbox"
                            id="generateOverwrite"
                            wire:model="generateOverwrite"
                            class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4"
                        />
                        <label for="generateOverwrite" class="text-xs text-neutral-700 dark:text-neutral-300 cursor-pointer select-none">
                            Timpa (overwrite) nomor peserta siswa yang sudah memiliki nomor peserta sebelumnya
                        </label>
                    </div>

                    <div class="pt-4 border-t border-neutral-200 dark:border-neutral-800 flex items-center justify-end gap-3">
                        <button
                            type="button"
                            wire:click="closeGenerateModal"
                            class="px-4 py-2 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-300 text-sm font-medium rounded-xl transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-sm font-bold rounded-xl transition cursor-pointer flex items-center gap-2"
                        >
                            <span wire:loading.remove wire:target="processGenerateNomorPeserta">Generate Sekarang</span>
                            <span wire:loading wire:target="processGenerateNomorPeserta">Memproses...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
