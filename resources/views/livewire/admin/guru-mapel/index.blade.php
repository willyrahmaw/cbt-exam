<div>
    <!-- Header Halaman -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900">Penugasan Guru &amp; Koordinator Ujian</h1>
            <p class="text-sm text-neutral-500 mt-1">Atur SK mengajar (mapel &amp; kelas), Koordinator MGMP, serta Koordinator Utama (semua mapel) dalam satu halaman.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button type="button" wire:click="exportExcel" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-success hover:bg-success-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs">
                <span>Export Excel</span>
            </button>
            <button type="button" wire:click="openImportModal" class="inline-flex items-center gap-1.5 px-3.5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs">
                <span>Import Excel</span>
            </button>
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center space-x-2 px-4 py-2.5 bg-primary hover:bg-primary-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Penugasan</span>
            </button>
        </div>
    </div>

    <!-- Panel Koordinator Utama (Semua Mapel & Jenjang) -->
    <div class="bg-indigo-50/70 border border-indigo-200 rounded-lg p-4 mb-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-indigo-950">Koordinator Utama / Admin Ujian (Akses Semua Mapel &amp; Jenjang)</h2>
                <p class="text-xs text-indigo-700 mt-0.5">Akun guru yang ditunjuk di sini dapat membuat &amp; upload bank soal ujian bersama (ASAS, ASAT, US, Tryout) untuk seluruh mapel tanpa harus di-assign per kelas.</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <div class="w-64">
                    <x-searchable-select wire:model="quickCoordinatorGuruId" placeholder="Pilih Guru Koordinator...">
                        <option value="">Pilih Guru...</option>
                        @foreach ($gurus as $g)
                            <option value="{{ $g->id }}">{{ $g->name }}</option>
                        @endforeach
                    </x-searchable-select>
                </div>
                <button
                    type="button"
                    x-data
                    @click="
                        window.swalConfirm({
                            title: 'Tetapkan Koordinator Utama?',
                            message: 'Guru yang dipilih akan mendapat akses penuh untuk membuat & mengunggah bank soal Ujian Bersama (ASAS, ASAT, US, Tryout) di semua mata pelajaran dan jenjang.',
                            confirmText: 'Ya, Tetapkan'
                        }).then(confirmed => {
                            if (confirmed) {
                                $wire.appointMainCoordinator();
                            }
                        })
                    "
                    class="px-3.5 py-2 rounded-md bg-indigo-600 hover:bg-indigo-700 text-white text-xs font-bold transition cursor-pointer"
                >
                    Tetapkan
                </button>
            </div>
        </div>
        @if ($mainCoordinators->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-indigo-200/70">
                <span class="text-xs font-semibold text-indigo-900">Aktif saat ini:</span>
                @foreach ($mainCoordinators as $mc)
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-white text-indigo-800 border border-indigo-300">
                        <span>{{ $mc->name }}</span>
                        <button
                            type="button"
                            x-data
                            @click="
                                window.swalConfirm({
                                    title: 'Cabut Koordinator Utama?',
                                    message: @js('Akses Koordinator Utama (semua mapel & jenjang) untuk '.$mc->name.' akan dicabut.'),
                                    confirmText: 'Ya, Cabut'
                                }).then(confirmed => {
                                    if (confirmed) {
                                        $wire.revokeMainCoordinator({{ $mc->id }});
                                    }
                                })
                            "
                            class="text-indigo-400 hover:text-danger font-bold cursor-pointer"
                            title="Cabut akses semua mapel"
                        >
                            &times;
                        </button>
                    </span>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Panel Tugas Tambahan Guru -->
    <div class="bg-sky-50/70 border border-sky-200 rounded-lg p-4 mb-6 shadow-xs">
        <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-sky-950">Tugas Tambahan Guru (Multi-Peran)</h2>
                <p class="text-xs text-sky-700 mt-0.5">Tetapkan guru mapel yang merangkap tugas tambahan (mis. Guru Mapel + Waka Akademik atau Waka Kesiswaan) agar tetap bisa mengajar sekaligus mengakses portal tugasnya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 shrink-0">
                <div class="w-56">
                    <x-searchable-select wire:model="quickDutyGuruId" placeholder="Pilih Guru...">
                        <option value="">Pilih Guru...</option>
                        @foreach ($gurus as $g)
                            <option value="{{ $g->id }}">{{ $g->name }}</option>
                        @endforeach
                    </x-searchable-select>
                </div>
                <select wire:model="quickDutyKey" class="px-3 py-2 rounded-md border border-sky-300 bg-white text-xs font-semibold text-neutral-800">
                    @foreach ($dutyOptions as $dutyKey => $dutyLabel)
                        <option value="{{ $dutyKey }}">{{ $dutyLabel }}</option>
                    @endforeach
                </select>
                <button
                    type="button"
                    x-data
                    @click="
                        window.swalConfirm({
                            title: 'Tetapkan Tugas Tambahan?',
                            message: 'Guru yang dipilih akan merangkap tugas tambahan ini sekaligus tetap bertugas sebagai Guru Mapel.',
                            confirmText: 'Ya, Tetapkan'
                        }).then(confirmed => {
                            if (confirmed) {
                                $wire.assignStructuralDuty();
                            }
                        })
                    "
                    class="px-3.5 py-2 rounded-md bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer"
                >
                    Tetapkan
                </button>
            </div>
        </div>
        @if ($structuralOfficers->isNotEmpty())
            <div class="flex flex-wrap items-center gap-2 mt-3 pt-3 border-t border-sky-200/70">
                <span class="text-xs font-semibold text-sky-900">Aktif saat ini:</span>
                @foreach ($structuralOfficers as $officer)
                    @foreach ($dutyOptions as $dutyKey => $dutyLabel)
                        @if ($officer->{$dutyKey})
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-xs font-bold bg-white text-sky-900 border border-sky-300">
                                <span>{{ $officer->name }} &bull; <span class="text-sky-600">{{ $dutyLabel }}</span></span>
                                <button
                                    type="button"
                                    x-data
                                    @click="
                                        window.swalConfirm({
                                            title: 'Cabut Tugas Tambahan?',
                                            message: @js('Tugas '.$dutyLabel.' untuk '.$officer->name.' akan dicabut.'),
                                            confirmText: 'Ya, Cabut'
                                        }).then(confirmed => {
                                            if (confirmed) {
                                                $wire.revokeStructuralDuty({{ $officer->id }}, @js($dutyKey));
                                            }
                                        })
                                    "
                                    class="text-sky-400 hover:text-danger font-bold cursor-pointer"
                                    title="Cabut {{ $dutyLabel }}"
                                >
                                    &times;
                                </button>
                            </span>
                        @endif
                    @endforeach
                @endforeach
            </div>
        @endif
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3">
        <div class="flex-1">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama guru atau mata pelajaran..."
                class="w-full px-3.5 py-2 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-neutral-900 placeholder-neutral-400"
            />
        </div>
        <div class="w-full md:w-56">
            <x-searchable-select
                wire:model.live="filterGuruId"
                placeholder="Semua Guru"
            >
                <option value="">Semua Guru</option>
                @foreach ($gurus as $g)
                    <option value="{{ $g->id }}">{{ $g->name }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-56">
            <x-searchable-select
                wire:model.live="filterMapelId"
                placeholder="Semua Mapel"
            >
                <option value="">Semua Mapel</option>
                @foreach ($mapels as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-52">
            <select wire:model.live="filterDuty" class="w-full px-3 py-2 rounded-md border border-neutral-300 text-sm bg-white text-neutral-800 focus:outline-none focus:border-primary">
                <option value="">Semua Tugas Tambahan</option>
                <option value="is_kepala_sekolah">Kepala Sekolah</option>
                <option value="is_waka_akademik">Waka Akademik</option>
                <option value="is_waka_kesiswaan">Waka Kesiswaan</option>
                <option value="is_panitia_pemilos">Panitia Pemilos</option>
                <option value="is_bk">Guru BK</option>
                <option value="is_sekretaris_akademik">Sekretaris Akademik</option>
                <option value="is_anggota_kesiswaan">Anggota Kesiswaan</option>
                <option value="can_access_all_mapel">Koordinator Utama</option>
                <option value="can_manage_central_exam">Koordinator MGMP</option>
            </select>
        </div>
    </div>

    <!-- Tabel Penugasan -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-5 py-3.5 w-16">No</th>
                        <th class="px-5 py-3.5">Nama Guru</th>
                        <th class="px-5 py-3.5">Mata Pelajaran</th>
                        <th class="px-5 py-3.5">Kelas Ditugaskan</th>
                        <th class="px-5 py-3.5 text-right w-28">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200">
                    @forelse ($assignments as $index => $group)
                        <tr class="hover:bg-neutral-50/75 transition-colors">
                            <td class="px-5 py-3.5 font-medium text-neutral-500 align-top">
                                {{ $assignments->firstItem() + $index }}
                            </td>
                            <td class="px-5 py-3.5 align-top">
                                <div class="font-semibold text-neutral-900">{{ $group->guru->name ?? '-' }}</div>
                                <div class="text-xs text-neutral-500">NIP: {{ $group->guru->nomor_induk ?? '-' }}</div>
                                <div class="mt-1.5 flex flex-wrap items-center gap-1.5">
                                    @if ($group->guru?->can_access_all_mapel)
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-indigo-100 text-indigo-800 border border-indigo-200">
                                            Koordinator Semua Mapel
                                        </span>
                                    @endif
                                    @php
                                        $isMgmpCoord = (bool) $group->guru?->can_manage_central_exam;
                                        $guruNameLabel = $group->guru?->name ?? 'Guru ini';
                                        $coordTitle = $isMgmpCoord ? 'Nonaktifkan Koordinator MGMP?' : 'Jadikan Koordinator MGMP?';
                                        $coordMsg = $isMgmpCoord
                                            ? "Izin buat soal Ujian Bersama (ASAS/ASAT/US/Tryout) untuk {$guruNameLabel} akan dinonaktifkan."
                                            : "{$guruNameLabel} akan ditunjuk sebagai Koordinator MGMP dengan izin membuat soal Ujian Bersama (ASAS/ASAT/US/Tryout).";
                                        $coordBtn = $isMgmpCoord ? 'Ya, Nonaktifkan' : 'Ya, Jadikan Koordinator';
                                    @endphp
                                    <button
                                        type="button"
                                        x-data
                                        @click="
                                            window.swalConfirm({
                                                title: @js($coordTitle),
                                                message: @js($coordMsg),
                                                confirmText: @js($coordBtn)
                                            }).then(confirmed => {
                                                if (confirmed) {
                                                    $wire.toggleCentralExam({{ $group->guru_id }});
                                                }
                                            })
                                        "
                                        class="px-2 py-0.5 rounded text-[10px] font-bold border transition cursor-pointer {{ $isMgmpCoord ? 'bg-emerald-50 text-emerald-700 border-emerald-300 hover:bg-emerald-100' : 'bg-neutral-50 text-neutral-500 border-neutral-200 hover:bg-neutral-100' }}"
                                        title="Klik untuk aktif/nonaktifkan izin buat soal Ujian Bersama (ASAS/ASAT/US/Tryout)"
                                    >
                                        {{ $isMgmpCoord ? '✓ Koordinator MGMP' : '+ Jadikan Koordinator MGMP' }}
                                    </button>
                                    @foreach ($group->guru?->structuralDutyLabels() ?? [] as $dutyBadge)
                                        <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200">
                                            {{ $dutyBadge }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-3.5 align-top">
                                <span class="font-medium text-neutral-900">{{ $group->mataPelajaran->nama ?? '-' }}</span>
                                <span class="ml-1 text-xs px-2 py-0.5 rounded bg-primary-50 text-primary-700 font-mono">{{ $group->mataPelajaran->kode ?? '-' }}</span>
                            </td>
                            <td class="px-5 py-3.5 align-top">
                                @if ($group->is_all_kelas)
                                    <span class="inline-block px-2.5 py-0.5 rounded text-xs font-semibold bg-accent-50 text-accent-700">
                                        Semua Kelas
                                    </span>
                                @else
                                    <div class="flex flex-wrap gap-1.5">
                                        @foreach ($group->items as $row)
                                            @if ($row->kelas)
                                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded text-xs font-semibold bg-neutral-100 text-neutral-800 border border-neutral-200">
                                                    <span>{{ $row->kelas->nama }}</span>
                                                    <button
                                                        type="button"
                                                        wire:click="removeKelas({{ $row->id }})"
                                                        class="text-neutral-400 hover:text-danger transition cursor-pointer font-bold leading-none"
                                                        title="Lepas kelas {{ $row->kelas->nama }}"
                                                    >
                                                        &times;
                                                    </button>
                                                </span>
                                            @endif
                                        @endforeach
                                    </div>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right align-top whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="openEditGroup({{ $group->guru_id }}, {{ $group->mata_pelajaran_id }})"
                                    class="p-1.5 text-primary hover:text-primary-800 hover:bg-primary-50 rounded transition cursor-pointer"
                                    title="Edit Daftar Kelas"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    onclick="confirmDeletePenugasan({{ $group->guru_id }}, {{ $group->mata_pelajaran_id }})"
                                    class="p-1.5 text-danger hover:text-danger-800 hover:bg-danger-50 rounded transition cursor-pointer"
                                    title="Hapus Penugasan"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                    </svg>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-neutral-500">
                                Belum ada data penugasan guru yang tercatat.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($assignments->hasPages())
            <div class="px-5 py-3 border-t border-neutral-200 bg-neutral-50">
                {{ $assignments->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Penugasan -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white rounded-xl shadow-xl border border-neutral-200 w-full max-w-xl max-h-[90vh] flex flex-col overflow-hidden">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-neutral-900">
                        {{ $editingGuruId ? 'Edit Penugasan Kelas Guru' : 'Tambah Penugasan Guru' }}
                    </h3>
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="text-neutral-400 hover:text-neutral-700 cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <form wire:submit.prevent="save" class="flex-1 flex flex-col min-h-0">
                    <div class="p-6 space-y-4 overflow-y-auto flex-1">
                    <div>
                        <label for="guru_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Pilih Guru Pengampu <span class="text-danger">*</span>
                        </label>
                        <x-searchable-select
                            id="guru_id"
                            wire:model="guru_id"
                            placeholder="-- Pilih Guru --"
                        >
                            <option value="">-- Pilih Guru --</option>
                            @foreach ($gurus as $g)
                                <option value="{{ $g->id }}">{{ $g->name }} (NIP: {{ $g->nomor_induk ?? '-' }})</option>
                            @endforeach
                        </x-searchable-select>
                        @error('guru_id')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <label for="mata_pelajaran_id" class="block text-sm font-medium text-neutral-700 mb-1">
                            Mata Pelajaran <span class="text-danger">*</span>
                        </label>
                        <x-searchable-select
                            id="mata_pelajaran_id"
                            wire:model="mata_pelajaran_id"
                            placeholder="-- Pilih Mata Pelajaran --"
                        >
                            <option value="">-- Pilih Mata Pelajaran --</option>
                            @foreach ($mapels as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                            @endforeach
                        </x-searchable-select>
                        @error('mata_pelajaran_id')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-1.5">
                            <label class="block text-sm font-medium text-neutral-700">
                                Kelas Ditugaskan <span class="text-danger">*</span>
                            </label>
                            <div class="flex items-center gap-2 text-xs">
                                <button type="button" wire:click="selectAllKelasInForm" class="text-primary hover:underline font-semibold cursor-pointer">Pilih Semua</button>
                                <span class="text-neutral-300">|</span>
                                <button type="button" wire:click="clearSelectedKelasInForm" class="text-neutral-500 hover:underline cursor-pointer">Reset</button>
                            </div>
                        </div>

                        <label class="flex items-center gap-2 p-2.5 mb-2 rounded-lg border border-accent-200 bg-accent-50/60 text-xs font-semibold text-accent-900 cursor-pointer">
                            <input type="checkbox" wire:model.live="assignAllKelas" class="rounded border-neutral-300 text-accent-600 focus:ring-accent-500 h-4 w-4">
                            <span>Semua Kelas (Global di semua tingkatan)</span>
                        </label>

                        @if (! $assignAllKelas)
                            <div class="grid grid-cols-2 sm:grid-cols-3 gap-2 max-h-48 overflow-y-auto p-2.5 rounded-lg border border-neutral-200 bg-neutral-50/60">
                                @foreach ($kelasList as $k)
                                    <label class="flex items-center gap-2 text-xs text-neutral-800 cursor-pointer p-1 rounded hover:bg-white">
                                        <input
                                            type="checkbox"
                                            value="{{ $k->id }}"
                                            wire:model="selectedKelasIds"
                                            class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4"
                                        >
                                        <span>{{ $k->nama }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endif
                        @error('selectedKelasIds')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="rounded-lg border border-indigo-200 bg-indigo-50/70 p-3 space-y-2">
                        <div class="text-xs font-bold text-indigo-900">Izin Ujian Bersama (ASAS, ASAT, US, Tryout)</div>
                        <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                            <input type="checkbox" wire:model="can_manage_central_exam" class="rounded border-neutral-300 text-indigo-600 h-4 w-4">
                            <span><strong>Koordinator MGMP</strong> — Boleh buat bank soal kategori ujian bersama.</span>
                        </label>
                        <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                            <input type="checkbox" wire:model="can_access_all_mapel" class="rounded border-neutral-300 text-indigo-600 h-4 w-4">
                            <span><strong>Koordinator Utama</strong> — Akses buat &amp; upload soal semua mapel &amp; jenjang.</span>
                        </label>
                    </div>

                    <div class="rounded-lg border border-sky-200 bg-sky-50/70 p-3 space-y-2">
                        <div class="text-xs font-bold text-sky-900">Tugas Tambahan (Multi-Peran)</div>
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                            @foreach ($dutyOptions as $dutyKey => $dutyLabel)
                                <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                                    <input type="checkbox" wire:model="{{ $dutyKey }}" class="rounded border-neutral-300 text-sky-600 h-4 w-4">
                                    <span>{{ $dutyLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                    </div>

                    <div class="px-6 py-3.5 flex items-center justify-end space-x-3 border-t border-neutral-200 bg-neutral-50/70 shrink-0">
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="px-4 py-2 border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-sm font-medium rounded-md transition cursor-pointer"
                        >
                            Batal
                        </button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-sm font-medium rounded-md transition cursor-pointer flex items-center space-x-2"
                        >
                            <span wire:loading.remove wire:target="save">Simpan Penugasan</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if ($isImportModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white rounded-xl border border-neutral-200 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900">Import Penugasan Guru (.xlsx)</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Mencocokkan otomatis berdasarkan <strong>email guru</strong>, <strong>kode mapel</strong>, dan <strong>nama kelas</strong>.</p>
                    </div>
                    <button type="button" wire:click="closeImportModal" class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>
                <form wire:submit.prevent="importExcel" class="p-5 space-y-4 text-xs">
                    <div class="p-3 rounded-lg bg-sky-50 border border-sky-200 text-sky-900 space-y-1">
                        <p>Kolom: <code>GURU_EMAIL</code>, <code>MAPEL_KODE</code>, <code>KELAS_NAMA</code> (isi <code>*</code> untuk semua kelas).</p>
                        <button type="button" wire:click="exportExcel" class="font-bold text-sky-700 hover:underline cursor-pointer">Download Template (.xlsx) &rarr;</button>
                    </div>
                    <input type="file" wire:model="importFile" accept=".xlsx,.xls,.csv" class="block w-full text-xs border border-neutral-300 rounded-lg p-2 bg-white cursor-pointer">
                    @error('importFile') <p class="text-rose-600 font-semibold">{{ $message }}</p> @enderror
                    <div class="flex justify-end gap-2 pt-2 border-t border-neutral-100">
                        <button type="button" wire:click="closeImportModal" class="px-4 py-2 rounded-lg border border-neutral-300 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" wire:loading.attr="disabled" class="px-4 py-2 rounded-lg bg-primary text-white font-bold cursor-pointer disabled:opacity-50">Import Sekarang</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>

<script>
function confirmDeletePenugasan(guruId, mapelId) {
    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Hapus Penugasan Guru?',
            text: 'Apakah Anda yakin ingin membatalkan seluruh penugasan kelas guru untuk mata pelajaran ini?',
            icon: 'warning',
            confirmText: 'Ya, Hapus',
            cancelText: 'Batal',
            confirmColor: '#dc2626',
        }).then((result) => {
            if (result.isConfirmed) {
                @this.call('deleteGroup', guruId, mapelId);
            }
        });
    } else {
        if (confirm('Hapus penugasan ini?')) {
            @this.call('deleteGroup', guruId, mapelId);
        }
    }
}
</script>
