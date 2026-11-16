<div>
    <!-- Header Halaman -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-900">Kenaikan Kelas & Tahun Ajaran Baru</h1>
        <p class="text-sm text-neutral-500 mt-1">
            Pindahkan rombongan belajar siswa ke tingkat kelas berikutnya atau proses kelulusan tanpa mengubah profil, kredensial, maupun riwayat ujian siswa terdahulu.
        </p>
    </div>

    <!-- Alert Edukasi / Keamanan Data -->
    <div class="mb-6 p-4 bg-primary-50 border border-primary-200 rounded-lg flex items-start space-x-3.5">
        <div class="w-8 h-8 rounded-full bg-primary-100 flex items-center justify-center shrink-0 mt-0.5 text-primary">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </div>
        <div class="flex-1 text-xs leading-relaxed text-neutral-700">
            <strong class="font-bold text-neutral-900 block mb-0.5">Keamanan Integritas Data Siswa Terjamin</strong>
            Modul kenaikan kelas hanya memperbarui referensi kelas siswa (<code class="bg-primary-100/60 text-primary-900 px-1 py-0.5 rounded font-mono">kelas_id</code>). Seluruh akun pengguna, NISN, email, password, serta seluruh rekam jejak pengerjaan ujian dan nilai rapor di masa lalu tetap utuh dan tersimpan secara permanen.
        </div>
    </div>

    <!-- Konfigurasi Alur Kenaikan Kelas -->
    <div class="bg-white border border-neutral-200 rounded-lg p-5 mb-6 shadow-xs">
        <h2 class="text-base font-bold text-neutral-900 mb-4 pb-2 border-b border-neutral-100 flex items-center space-x-2">
            <span class="w-2.5 h-2.5 rounded-full bg-primary"></span>
            <span>Konfigurasi Perpindahan Rombel</span>
        </h2>

        <div class="grid grid-cols-1 md:grid-cols-12 gap-5 items-end">
            <!-- 1. Kelas Asal (5 cols) -->
            <div class="md:col-span-5">
                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">
                    1. Pilih Kelas Asal <span class="text-danger">*</span>
                </label>
                <x-searchable-select
                    wire:model.live="kelasAsalId"
                    placeholder="-- Pilih Kelas Asal --"
                >
                    <option value="">-- Pilih Kelas Asal --</option>
                    @foreach ($kelasList as $k)
                        <option value="{{ $k->id }}">
                            {{ $k->nama }} (Tingkat {{ $k->tingkat }}) - {{ $k->siswas_count ?? $k->siswas()->count() }} Siswa
                        </option>
                    @endforeach
                </x-searchable-select>
            </div>

            <!-- 2. Aksi: Naik Kelas atau Kelulusan (3 cols) -->
            <div class="md:col-span-3">
                <label class="block text-xs font-semibold text-neutral-700 mb-1.5">
                    2. Jenis Proses <span class="text-danger">*</span>
                </label>
                <x-searchable-select
                    wire:model.live="aksi"
                    placeholder="Pilih Jenis Proses"
                >
                    <option value="naik_kelas">Naik ke Kelas Lain</option>
                    <option value="lulus">Luluskan (Tingkat Akhir / Alumni)</option>
                </x-searchable-select>
            </div>

            <!-- 3. Target: Kelas Tujuan atau Status Alumni (4 cols) -->
            <div class="md:col-span-4">
                @if ($aksi === 'naik_kelas')
                    <label class="block text-xs font-semibold text-neutral-700 mb-1.5">
                        3. Pilih Kelas Tujuan <span class="text-danger">*</span>
                    </label>
                    <x-searchable-select
                        wire:model.live="kelasTujuanId"
                        placeholder="-- Pilih Kelas Tujuan --"
                    >
                        <option value="">-- Pilih Kelas Tujuan --</option>
                        @foreach ($kelasList as $k)
                            @if ($k->id !== (int) $kelasAsalId)
                                <option value="{{ $k->id }}">
                                    {{ $k->nama }} (Tingkat {{ $k->tingkat }})
                                </option>
                            @endif
                        @endforeach
                    </x-searchable-select>
                @else
                    <label class="block text-xs font-semibold text-neutral-700 mb-1.5">
                        3. Status Akun Alumni <span class="text-danger">*</span>
                    </label>
                    <x-searchable-select
                        wire:model.live="statusKelulusan"
                        placeholder="Status Akun Alumni"
                    >
                        <option value="tetap_aktif">Tetap Aktif (Bisa login lihat riwayat)</option>
                        <option value="nonaktif">Nonaktifkan Akun (Arsip)</option>
                    </x-searchable-select>
                @endif
            </div>
        </div>
    </div>

    <!-- Panel Siswa & Eksekusi Kenaikan -->
    @if ($kelasAsalId)
        <div class="bg-white border border-neutral-200 rounded-lg shadow-xs overflow-hidden">
            <!-- Header Panel Siswa -->
            <div class="p-4 sm:p-5 border-b border-neutral-200 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 bg-neutral-50">
                <div>
                    <h3 class="text-base font-bold text-neutral-900">
                        Daftar Siswa Kelas {{ $kelasAsal->nama ?? '' }}
                    </h3>
                    <p class="text-xs text-neutral-500 mt-0.5">
                        Centang siswa yang naik kelas. Jika ada siswa yang <strong class="text-danger font-semibold">Tinggal Kelas</strong>, cukup hilangkan centangnya.
                    </p>
                </div>

                <!-- Pencarian Siswa -->
                <div class="w-full sm:w-64">
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Cari nama / NISN siswa..."
                        class="w-full px-3 py-1.5 text-xs rounded-md border border-neutral-300 focus:outline-none focus:border-primary bg-white text-neutral-900"
                    />
                </div>
            </div>

            <!-- Toolbar Ringkasan & Seleksi -->
            <div class="px-5 py-3 bg-neutral-100 border-b border-neutral-200 flex flex-wrap items-center justify-between gap-3 text-xs">
                <div class="flex items-center space-x-3">
                    <button
                        type="button"
                        wire:click="toggleSelectAll"
                        class="font-semibold text-primary hover:underline cursor-pointer"
                    >
                        {{ count($selectedSiswaIds) === $totalSiswaKelasAsal && $totalSiswaKelasAsal > 0 ? 'Batalkan Pilih Semua' : 'Pilih Semua Siswa' }}
                    </button>
                    <span class="text-neutral-400">|</span>
                    <span class="text-neutral-600">
                        Terpilih: <strong class="text-neutral-900 font-bold">{{ count($selectedSiswaIds) }}</strong> dari {{ $totalSiswaKelasAsal }} siswa
                    </span>
                </div>

                <div class="flex items-center space-x-2 text-[11px]">
                    <span class="inline-flex items-center px-2 py-0.5 rounded font-semibold bg-success-100 text-success-800">
                        {{ $aksi === 'naik_kelas' ? 'Naik Kelas: ' . count($selectedSiswaIds) : 'Lulus: ' . count($selectedSiswaIds) }}
                    </span>
                    @php
                        $tinggalCount = max(0, $totalSiswaKelasAsal - count($selectedSiswaIds));
                    @endphp
                    @if ($tinggalCount > 0)
                        <span class="inline-flex items-center px-2 py-0.5 rounded font-semibold bg-danger-100 text-danger-700">
                            Tinggal Kelas: {{ $tinggalCount }}
                        </span>
                    @endif
                </div>
            </div>

            <!-- Tabel Siswa -->
            <div class="overflow-x-auto">
                <table class="w-full text-left border-collapse text-xs">
                    <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                        <tr>
                            <th class="py-3 px-4 w-12 text-center">Pilih</th>
                            <th class="py-3 px-4 w-12 text-center">No</th>
                            <th class="py-3 px-4">Nama Siswa</th>
                            <th class="py-3 px-4">NISN / Nomor Induk</th>
                            <th class="py-3 px-4">Email</th>
                            <th class="py-3 px-4 text-center">Status Keputusan</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-200">
                        @forelse ($siswaList as $index => $s)
                            @php
                                $isTerpilih = in_array($s->id, $selectedSiswaIds);
                            @endphp
                            <tr
                                wire:key="siswa-row-{{ $s->id }}"
                                class="transition {{ $isTerpilih ? 'bg-primary-50/20 hover:bg-primary-50/40' : 'bg-danger-50/30 hover:bg-danger-50/50' }}"
                            >
                                <td class="py-3 px-4 text-center">
                                    <input
                                        type="checkbox"
                                        @checked($isTerpilih)
                                        wire:click="toggleSiswa({{ $s->id }})"
                                        class="rounded border-neutral-300 text-primary focus:ring-primary cursor-pointer w-4 h-4"
                                    />
                                </td>
                                <td class="py-3 px-4 text-center font-mono text-neutral-400">
                                    {{ $siswaList->firstItem() + $index }}
                                </td>
                                <td class="py-3 px-4">
                                    <div class="font-bold text-neutral-900 text-sm">{{ $s->name }}</div>
                                    @if (!$s->is_active)
                                        <span class="text-[10px] text-danger font-medium">(Akun Nonaktif)</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 font-mono text-neutral-700">
                                    {{ $s->nomor_induk ?? '-' }}
                                </td>
                                <td class="py-3 px-4 text-neutral-600">
                                    {{ $s->email }}
                                </td>
                                <td class="py-3 px-4 text-center">
                                    @if ($isTerpilih)
                                        @if ($aksi === 'naik_kelas')
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full font-bold text-[11px] bg-success-100 text-success-700 border border-success-200">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 10l7-7m0 0l7 7m-7-7v18"/>
                                                </svg>
                                                <span>Naik ke {{ $kelasTujuan->nama ?? '[Pilih Kelas Tujuan]' }}</span>
                                            </span>
                                        @else
                                            <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full font-bold text-[11px] bg-accent-100 text-accent-700 border border-accent-200">
                                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 14l9-5-9-5-9 5 9 5z"/>
                                                </svg>
                                                <span>Lulus (Alumni)</span>
                                            </span>
                                        @endif
                                    @else
                                        <span class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full font-bold text-[11px] bg-danger-100 text-danger-700 border border-danger-200">
                                            <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                                            </svg>
                                            <span>Tinggal di {{ $kelasAsal->nama }}</span>
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-10 text-center text-neutral-400">
                                    <p class="font-medium text-sm">Tidak ada siswa di kelas {{ $kelasAsal->nama ?? '' }}.</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Navigasi Pagination -->
            @if ($siswaList->hasPages())
                <div class="px-5 py-3.5 border-t border-neutral-200 bg-neutral-50/70">
                    {{ $siswaList->links() }}
                </div>
            @endif

            <!-- Footer Eksekusi Aksi -->
            <div class="p-4 sm:p-5 bg-neutral-50 border-t border-neutral-200 flex flex-col sm:flex-row items-center justify-between gap-4">
                <div class="text-xs text-neutral-600">
                    Pastikan keputusan kenaikan kelas telah sesuai sebelum menekan tombol proses.
                </div>

                <button
                    type="button"
                    x-data
                    @click="
                        if (window.notify && window.notify.confirm) {
                            window.notify.confirm({
                                title: 'Konfirmasi Kenaikan Kelas',
                                text: 'Apakah Anda yakin ingin memproses data siswa terpilih? Data akun dan riwayat nilai siswa tetap aman.',
                                confirmText: 'Ya, Proses Sekarang',
                                confirmColor: '#1d4ed8'
                            }).then(result => {
                                if (result.isConfirmed) {
                                    $wire.prosesKenaikan();
                                }
                            });
                        } else {
                            $wire.prosesKenaikan();
                        }
                    "
                    wire:loading.attr="disabled"
                    @disabled(empty($selectedSiswaIds) || ($aksi === 'naik_kelas' && !$kelasTujuanId))
                    class="w-full sm:w-auto px-6 py-2.5 bg-primary hover:bg-primary-700 disabled:opacity-50 text-white rounded-md text-sm font-bold transition shadow-xs flex items-center justify-center space-x-2 cursor-pointer"
                >
                    <span wire:loading.remove wire:target="prosesKenaikan">
                        {{ $aksi === 'naik_kelas' ? 'Proses Kenaikan Kelas Sekarang' : 'Proses Kelulusan Siswa Sekarang' }}
                    </span>
                    <span wire:loading wire:target="prosesKenaikan">
                        Sedang Memproses...
                    </span>
                </button>
            </div>
        </div>
    @else
        <div class="bg-white border border-neutral-200 rounded-lg p-12 text-center shadow-xs">
            <svg class="w-12 h-12 text-neutral-300 mx-auto mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>
            </svg>
            <h3 class="text-base font-semibold text-neutral-800">Pilih Kelas Asal Terlebih Dahulu</h3>
            <p class="text-xs text-neutral-500 mt-1">Pilih salah satu kelas di bagian atas untuk memuat daftar siswa yang akan diproses.</p>
        </div>
    @endif
</div>
