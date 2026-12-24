<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-white p-6 rounded-xl border border-neutral-200 shadow-sm">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 tracking-tight">Jadwal & Token Ujian</h1>
            <p class="text-sm text-neutral-500 mt-1">Kelola jadwal pelaksanaan ujian, buat token, dan pantau status pengerjaan siswa.</p>
        </div>
        <div class="flex items-center gap-3">
            @if (auth()->user()?->canModule('ujian', 'create'))
                <a
                    href="{{ auth()->user()->isAdmin() ? route('admin.ujian.create') : route('guru.ujian.create') }}"
                    class="inline-flex items-center gap-2 px-4 py-2.5 rounded-lg bg-accent-700 hover:bg-accent-800 text-white font-medium text-sm transition-colors cursor-pointer shadow-sm"
                >
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                    </svg>
                    Buat Ujian Baru
                </a>
            @endif
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm grid grid-cols-1 md:grid-cols-4 gap-3">
        <!-- Search Input -->
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Judul / Token</label>
            <div class="relative">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="search"
                    placeholder="Ketik judul ujian atau token..."
                    class="w-full pl-9 pr-3 py-2 text-sm rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700 focus:ring-1 focus:ring-accent-700 transition"
                >
                <svg class="w-4 h-4 text-neutral-400 absolute left-3 top-2.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/>
                </svg>
            </div>
        </div>

        <!-- Filter Mapel -->
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Mata Pelajaran</label>
            <x-searchable-select
                wire:model.live="filterMapelId"
                placeholder="Semua Mata Pelajaran"
            >
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapels as $mapel)
                    <option value="{{ $mapel->id }}">{{ $mapel->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>

        <!-- Filter Status -->
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Status Pelaksanaan</label>
            <x-searchable-select
                wire:model.live="filterStatus"
                placeholder="Semua Status"
            >
                <option value="">Semua Status</option>
                <option value="berjalan">Sedang Berlangsung</option>
                <option value="akan_datang">Akan Datang</option>
                <option value="selesai">Sudah Selesai</option>
                <option value="aktif">Status Aktif</option>
                <option value="nonaktif">Status Non-Aktif</option>
            </x-searchable-select>
        </div>

        <!-- Filter Kategori Evaluasi -->
        <div>
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Kategori Ujian</label>
            <select
                wire:model.live="filterKategoriEvaluasi"
                class="w-full px-3 py-2 text-sm rounded-lg border border-neutral-300 bg-white text-neutral-900 focus:outline-none focus:border-accent-700"
            >
                <option value="">Semua Kategori</option>
                @foreach ($kategoriEvaluasiOptions as $katOpt)
                    <option value="{{ $katOpt }}">{{ $katOpt }}</option>
                @endforeach
            </select>
        </div>
    </div>

    <!-- Tabel Daftar Ujian -->
    <div class="bg-white dark:bg-neutral-900 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm overflow-hidden">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$ujians" />
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-neutral-200 text-left text-sm">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5">Informasi Ujian</th>
                        <th class="px-5 py-3.5">Jadwal & Durasi</th>
                        <th class="px-5 py-3.5">Token Ujian</th>
                        <th class="px-5 py-3.5">Target Kelas</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 font-normal text-neutral-700">
                    @forelse ($ujians as $ujian)
                        @php
                            $isBerjalan = $ujian->isBerjalan();
                            $isSelesai = $ujian->isSelesai();
                            $isAkanDatang = Carbon\Carbon::now()->isBefore($ujian->waktu_mulai);
                        @endphp
                        <tr class="hover:bg-neutral-50/80 transition-colors">
                            <!-- Informasi Ujian -->
                            <td class="px-5 py-4">
                                <div class="font-bold text-neutral-900 flex flex-wrap items-center gap-1.5">
                                    <span>{{ $ujian->judul }}</span>
                                    @if ($ujian->is_remedial)
                                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-300">REMIDI</span>
                                    @endif
                                </div>
                                <div class="text-xs text-neutral-500 flex flex-wrap items-center gap-2 mt-1">
                                    <span class="inline-block px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 border border-indigo-200 font-bold text-[11px]">
                                        {{ $ujian->kategori_evaluasi ?? 'LAIN-LAIN' }}
                                    </span>
                                    <span class="inline-block px-2 py-0.5 rounded bg-neutral-100 text-neutral-700 font-medium">
                                        {{ $ujian->mataPelajaran->nama ?? '-' }}
                                    </span>
                                    <span>•</span>
                                    <span>{{ $ujian->soals->count() }} Soal ({{ $ujian->totalPoin() }} Poin)</span>
                                    <span>•</span>
                                    <span>KKM: {{ number_format($ujian->kkm, 0) }}</span>
                                    <span>•</span>
                                    @if ($ujian->is_anti_cheat)
                                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-amber-50 text-amber-700 border border-amber-200">
                                            <svg class="w-3 h-3 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                            Anti-Cheat Aktif
                                        </span>
                                    @else
                                        <span class="inline-flex items-center gap-1 text-[10px] font-semibold px-2 py-0.5 rounded-full bg-neutral-100 text-neutral-600 border border-neutral-200">
                                            Mode Fleksibel
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Jadwal & Durasi -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="text-xs font-semibold text-neutral-900">
                                    {{ $ujian->waktu_mulai->format('d M Y, H:i') }}
                                </div>
                                <div class="text-xs text-neutral-500">
                                    s/d {{ $ujian->waktu_selesai->format('d M Y, H:i') }}
                                </div>
                                <div class="text-[11px] font-medium text-accent-700 mt-1">
                                    Durasi: {{ $ujian->durasi_menit }} Menit
                                </div>
                            </td>

                            <!-- Token Ujian -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    <div class="px-2.5 py-1 rounded bg-neutral-900 text-white font-mono font-bold tracking-widest text-sm select-all">
                                        {{ $ujian->token ?? '------' }}
                                    </div>
                                    <button
                                        type="button"
                                        title="Regenerate Token Baru"
                                        wire:click="regenerateToken({{ $ujian->id }})"
                                        class="p-1 rounded text-neutral-500 hover:text-accent-700 hover:bg-neutral-100 transition cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                                        </svg>
                                    </button>
                                </div>
                                <span class="text-[10px] text-neutral-400 mt-0.5 block">Klik ikon untuk ganti token</span>
                            </td>

                            <!-- Target Kelas -->
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1 max-w-xs">
                                    @forelse ($ujian->kelas as $k)
                                        <span class="inline-block px-2 py-0.5 rounded text-[11px] font-medium bg-neutral-100 text-neutral-800 border border-neutral-200">
                                            {{ $k->nama }}
                                        </span>
                                    @empty
                                        <span class="text-xs text-neutral-400 italic">Belum ada kelas</span>
                                    @endforelse
                                </div>
                            </td>

                            <!-- Status -->
                            <td class="px-5 py-4 whitespace-nowrap">
                                @if (! $ujian->is_active)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-neutral-200 text-neutral-700">
                                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-500"></span>
                                        Nonaktif
                                    </span>
                                @elseif ($isBerjalan)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-success-100 text-success-800 border border-success-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-success-600 animate-pulse"></span>
                                        Berlangsung
                                    </span>
                                @elseif ($isAkanDatang)
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-primary-100 text-primary-800 border border-primary-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-primary-600"></span>
                                        Akan Datang
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-semibold bg-neutral-100 text-neutral-600 border border-neutral-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-neutral-400"></span>
                                        Selesai
                                    </span>
                                @endif
                            </td>

                            <!-- Aksi -->
                            <td class="px-5 py-4 whitespace-nowrap text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <!-- Monitoring -->
                                    <a
                                        href="{{ auth()->user()->isAdmin() ? route('admin.monitoring') : route('guru.ujian.monitoring', $ujian) }}"
                                        title="Monitoring Pelaksanaan & Siswa"
                                        class="inline-flex items-center gap-1 px-2.5 py-1 rounded bg-primary-700 hover:bg-primary-800 text-white text-xs font-medium transition cursor-pointer"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/>
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/>
                                        </svg>
                                        Monitor
                                    </a>

                                    <!-- Edit -->
                                    @if (auth()->user()?->canModule('ujian', 'update'))
                                        <a
                                            href="{{ auth()->user()->isAdmin() ? route('admin.ujian.edit', $ujian) : route('guru.ujian.edit', $ujian) }}"
                                            title="Edit Ujian"
                                            class="p-1.5 rounded text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                            </svg>
                                        </a>
                                    @endif

                                    <!-- Salin / Duplikasi Ujian -->
                                    @if (auth()->user()?->canModule('ujian', 'create'))
                                        <button
                                            type="button"
                                            wire:click="duplicateUjian({{ $ujian->id }})"
                                            wire:confirm="Salin ujian '{{ addslashes($ujian->judul) }}' beserta seluruh soal & bobotnya?"
                                            title="Salin / Duplikasi Ujian (1-Klik)"
                                            class="p-1.5 rounded text-indigo-600 hover:text-indigo-800 hover:bg-indigo-50 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>
                                            </svg>
                                        </button>
                                    @endif

                                    <!-- Cetak Soal -->
                                    <a
                                        href="{{ auth()->user()->isAdmin() ? route('admin.ujian.cetak-soal', $ujian) : route('guru.ujian.cetak-soal', $ujian) }}"
                                        target="_blank"
                                        title="Cetak Naskah Soal (A4 1/2 Kolom)"
                                        class="p-1.5 rounded text-neutral-600 hover:text-neutral-900 hover:bg-neutral-100 transition cursor-pointer"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                                        </svg>
                                    </a>

                                    <!-- Toggle Active -->
                                    @if (auth()->user()?->canModule('ujian', 'update'))
                                        <button
                                            type="button"
                                            wire:click="toggleStatus({{ $ujian->id }})"
                                            title="{{ $ujian->is_active ? 'Nonaktifkan Ujian' : 'Aktifkan Ujian' }}"
                                            class="p-1.5 rounded {{ $ujian->is_active ? 'text-success-700 hover:bg-success-50' : 'text-neutral-400 hover:bg-neutral-100' }} transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                            </svg>
                                        </button>
                                    @endif

                                    <!-- Hapus -->
                                    @if (auth()->user()?->canModule('ujian', 'delete'))
                                        <button
                                            type="button"
                                            x-data
                                            @click="
                                                window.swalConfirm({
                                                    title: 'Hapus Ujian?',
                                                    message: 'Ujian {{ addslashes($ujian->judul) }} beserta data kaitannya akan dihapus permanen.',
                                                    confirmText: 'Ya, Hapus Ujian',
                                                    danger: true
                                                }).then(confirmed => {
                                                    if (confirmed) {
                                                        $wire.delete({{ $ujian->id }});
                                                    }
                                                })
                                            "
                                            title="Hapus Ujian"
                                            class="p-1.5 rounded text-danger-600 hover:bg-danger-50 transition cursor-pointer"
                                        >
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                            </svg>
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-12 text-center text-neutral-400">
                                <svg class="w-12 h-12 mx-auto text-neutral-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                </svg>
                                <p class="font-medium text-neutral-600">Belum ada jadwal ujian ditemukan.</p>
                                <p class="text-xs text-neutral-400 mt-1">Buat ujian baru untuk mulai menjadwalkan dan membagikan token ke siswa.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($ujians->hasPages())
            <div class="px-5 py-4 border-t border-neutral-200 bg-neutral-50">
                {{ $ujians->links() }}
            </div>
        @endif
    </div>
</div>
