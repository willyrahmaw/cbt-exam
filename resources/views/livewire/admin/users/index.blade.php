<div>
    <!-- Header Halaman & Aksi -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 mb-6">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Manajemen Data Pengguna</h1>
            <p class="text-sm text-neutral-500 dark:text-neutral-400 mt-1">Kelola akun Administrator, Guru Pengampu, dan Siswa Peserta Ujian.</p>
        </div>
        <div class="flex items-center space-x-3 shrink-0">
            <a
                href="{{ route('admin.cetak.kartu-peserta') }}"
                class="inline-flex items-center space-x-2 px-3.5 py-2.5 bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-200 rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
                title="Kelola & Cetak Kartu Peserta Ujian Siswa (A4)"
            >
                <svg class="w-4 h-4 text-neutral-500 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"/>
                </svg>
                <span>Cetak Kartu</span>
            </a>
            <button
                type="button"
                wire:click="openImportModal"
                class="inline-flex items-center space-x-2 px-3.5 py-2.5 bg-white dark:bg-neutral-900 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-200 rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
            >
                <svg class="w-4 h-4 text-neutral-500 dark:text-neutral-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                </svg>
                <span>Import Excel/CSV</span>
            </button>
            <button
                type="button"
                wire:click="openCreateModal"
                class="inline-flex items-center space-x-2 px-4 py-2.5 bg-primary hover:bg-primary-700 text-white rounded-md text-sm font-medium transition cursor-pointer shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/>
                </svg>
                <span>Tambah Pengguna</span>
            </button>
        </div>
    </div>

    <!-- Filter & Pencarian -->
    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3">
        <div class="flex-1">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama, email, nomor induk, atau no peserta..."
                class="w-full px-3.5 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:outline-none focus:border-primary focus:ring-1 focus:ring-primary text-neutral-900 dark:text-white placeholder-neutral-400"
            />
        </div>
        <div class="w-full md:w-44">
            <x-searchable-select
                wire:model.live="filterRole"
                placeholder="Semua Role"
            >
                <option value="">Semua Role</option>
                <option value="admin">Admin</option>
                <option value="waka_akademik">Waka Akademik</option>
                <option value="kesiswaan">Kesiswaan</option>
                <option value="kepala_sekolah">Kepala Sekolah</option>
                <option value="pengawas_pembina">Pengawas Pembina</option>
                <option value="wali_kelas">Wali Kelas</option>
                <option value="guru">Guru</option>
                <option value="pengawas">Pengawas Ujian</option>
                <option value="siswa">Siswa</option>
            </x-searchable-select>
        </div>
        <div class="w-full md:w-48">
            <x-searchable-select
                wire:model.live="filterKelasId"
                placeholder="Semua Kelas"
            >
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-44">
            <x-searchable-select
                wire:model.live="filterAgama"
                placeholder="Semua Agama"
            >
                <option value="">Semua Agama</option>
                @foreach (\App\Models\User::AGAMA_OPTIONS as $ag)
                    <option value="{{ $ag }}">{{ $ag }}</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-52">
            <select wire:model.live="filterDuty" class="w-full px-3 py-2 rounded-md border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm focus:outline-none focus:border-primary">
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

    <!-- Tabel Pengguna -->
    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-lg overflow-hidden shadow-xs">
        <div class="px-4 py-2.5 border-b border-neutral-100 dark:border-neutral-800 bg-neutral-50/50 dark:bg-neutral-800/30">
            <x-livewire-per-page :paginator="$users" />
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700 dark:text-neutral-200">
                <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 font-semibold border-b border-neutral-200 dark:border-neutral-800 text-xs uppercase tracking-wider whitespace-nowrap">
                    <tr>
                        <th class="px-3 py-3.5 w-10 text-center"></th>
                        <th class="px-4 py-3.5 w-12 text-center">No</th>
                        <th class="px-4 py-3.5">
                            <button type="button" wire:click="sortBy('name')" class="inline-flex items-center gap-1 hover:text-primary cursor-pointer uppercase tracking-wider">
                                <span>Nama</span>
                                <span class="text-[10px] {{ $sortField === 'name' ? 'text-primary' : 'text-neutral-400' }}">{{ $sortField === 'name' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' }}</span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5">
                            <button type="button" wire:click="sortBy('nis')" class="inline-flex items-center gap-1 hover:text-primary cursor-pointer uppercase tracking-wider">
                                <span>NIS</span>
                                <span class="text-[10px] {{ $sortField === 'nis' ? 'text-primary' : 'text-neutral-400' }}">{{ $sortField === 'nis' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' }}</span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5">
                            <button type="button" wire:click="sortBy('nomor_induk')" class="inline-flex items-center gap-1 hover:text-primary cursor-pointer uppercase tracking-wider">
                                <span>NISN</span>
                                <span class="text-[10px] {{ $sortField === 'nomor_induk' ? 'text-primary' : 'text-neutral-400' }}">{{ $sortField === 'nomor_induk' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' }}</span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5">
                            <button type="button" wire:click="sortBy('nomor_induk')" class="inline-flex items-center gap-1 hover:text-primary cursor-pointer uppercase tracking-wider">
                                <span>NIP</span>
                                <span class="text-[10px] {{ $sortField === 'nomor_induk' ? 'text-primary' : 'text-neutral-400' }}">{{ $sortField === 'nomor_induk' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' }}</span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 text-center w-28">
                            <button type="button" wire:click="sortBy('is_active')" class="inline-flex items-center justify-center gap-1 hover:text-primary cursor-pointer uppercase tracking-wider">
                                <span>Status</span>
                                <span class="text-[10px] {{ $sortField === 'is_active' ? 'text-primary' : 'text-neutral-400' }}">{{ $sortField === 'is_active' ? ($sortDirection === 'asc' ? '▲' : '▼') : '↕' }}</span>
                            </button>
                        </th>
                        <th class="px-4 py-3.5 text-right w-36">Aksi</th>
                    </tr>
                </thead>
                @forelse ($users as $index => $u)
                    @php
                        $roleBadge = match ($u->role) {
                            'admin' => ['label' => 'ADMIN', 'class' => 'bg-primary-100 text-primary-800 dark:bg-primary-950/50 dark:text-primary-300'],
                            'guru' => ['label' => 'GURU', 'class' => 'bg-accent-100 text-accent-800 dark:bg-accent-950/50 dark:text-accent-300'],
                            'pengawas' => ['label' => 'PENGAWAS', 'class' => 'bg-amber-100 text-amber-800 dark:bg-amber-950/50 dark:text-amber-300'],
                            'wali_kelas' => ['label' => 'WALI KELAS', 'class' => 'bg-sky-100 text-sky-800 dark:bg-sky-950/50 dark:text-sky-300'],
                            'waka_akademik' => ['label' => 'WAKA AKADEMIK', 'class' => 'bg-indigo-100 text-indigo-800 dark:bg-indigo-950/50 dark:text-indigo-300'],
                            'kepala_sekolah' => ['label' => 'KEPALA SEKOLAH', 'class' => 'bg-purple-100 text-purple-800 dark:bg-purple-950/50 dark:text-purple-300'],
                            'pengawas_pembina' => ['label' => 'PENGAWAS PEMBINA', 'class' => 'bg-teal-100 text-teal-800 dark:bg-teal-950/50 dark:text-teal-300'],
                            default => ['label' => 'SISWA', 'class' => 'bg-neutral-100 text-neutral-800 dark:bg-neutral-800 dark:text-neutral-200'],
                        };
                    @endphp
                    <tbody x-data="{ open: false }" wire:key="user-row-{{ $u->id }}" class="divide-y divide-neutral-200 dark:divide-neutral-800 border-b border-neutral-200 dark:border-neutral-800">
                        <tr class="hover:bg-neutral-50/75 dark:hover:bg-neutral-800/40 transition-colors">
                            <td class="px-3 py-3.5 text-center">
                                <button
                                    type="button"
                                    @click="open = !open"
                                    class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-black transition cursor-pointer"
                                    :class="open ? 'bg-rose-600 text-white' : 'bg-emerald-600 text-white'"
                                    :title="open ? 'Tutup Detail' : 'Lihat Detail (No. Peserta, Email, Role, Kelas, Agama)'"
                                >
                                    <span x-text="open ? '−' : '+'">+</span>
                                </button>
                            </td>
                            <td class="px-4 py-3.5 font-medium text-neutral-500 dark:text-neutral-400 text-center">
                                {{ $users->firstItem() + $index }}
                            </td>
                            <td class="px-4 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if ($u->foto)
                                        <img src="{{ asset('storage/' . $u->foto) }}" alt="{{ $u->name }}" class="w-8 h-8 rounded-xl object-cover border border-neutral-300 dark:border-neutral-700 shrink-0">
                                    @else
                                        <div class="w-8 h-8 rounded-xl bg-neutral-100 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 text-neutral-600 dark:text-neutral-400 font-bold text-xs flex items-center justify-center shrink-0">
                                            {{ strtoupper(substr($u->name, 0, 1)) }}
                                        </div>
                                    @endif
                                    <span class="font-semibold text-neutral-900 dark:text-white whitespace-nowrap">{{ $u->name }}</span>
                                </div>
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-neutral-700 dark:text-neutral-300 whitespace-nowrap">
                                {{ $u->role === 'siswa' && $u->nis ? $u->nis : '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-neutral-700 dark:text-neutral-300 whitespace-nowrap">
                                {{ $u->role === 'siswa' && $u->nomor_induk ? $u->nomor_induk : '-' }}
                            </td>
                            <td class="px-4 py-3.5 font-mono text-xs text-neutral-700 dark:text-neutral-300 whitespace-nowrap">
                                {{ $u->role !== 'siswa' && $u->nomor_induk ? $u->nomor_induk : '-' }}
                            </td>
                            <td class="px-4 py-3.5 text-center whitespace-nowrap">
                                <button
                                    type="button"
                                    wire:click="toggleActive({{ $u->id }})"
                                    class="inline-flex items-center space-x-1 px-2.5 py-1 rounded-full text-xs font-medium cursor-pointer transition {{ $u->is_active ? 'bg-success-50 text-success-700 hover:bg-success-100' : 'bg-danger-50 text-danger-700 hover:bg-danger-100' }}"
                                    title="Klik untuk ubah status"
                                >
                                    <span class="w-1.5 h-1.5 rounded-full {{ $u->is_active ? 'bg-success' : 'bg-danger' }}"></span>
                                    <span>{{ $u->is_active ? 'Aktif' : 'Non-aktif' }}</span>
                                </button>
                            </td>
                            <td class="px-5 py-3.5 text-right space-x-1.5 whitespace-nowrap">
                                @if ($u->role === 'siswa' && ! empty($u->active_session_id))
                                    <button
                                        type="button"
                                        wire:click="resetLoginSession({{ $u->id }})"
                                        class="p-1.5 text-sky-600 hover:text-sky-800 hover:bg-sky-50 rounded transition cursor-pointer"
                                        title="Reset Sesi Login (Lepas kunci perangkat siswa)"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 11V7a4 4 0 118 0m-4 8v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2z"/>
                                        </svg>
                                    </button>
                                @endif
                                <button
                                    type="button"
                                    data-id="{{ $u->id }}"
                                    data-name="{{ $u->name }}"
                                    data-default-pass="{{ $defaultPassword }}"
                                    onclick="handleResetPassword(this)"
                                    class="p-1.5 text-warning hover:text-warning-800 hover:bg-warning-50 rounded transition cursor-pointer"
                                    title="Reset Password 1-Klik (ke default: {{ $defaultPassword }})"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/>
                                    </svg>
                                </button>
                                <button
                                    type="button"
                                    wire:click="edit({{ $u->id }})"
                                    class="p-1.5 text-primary hover:text-primary-800 hover:bg-primary-50 rounded transition cursor-pointer"
                                    title="Edit Pengguna"
                                >
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
                                    </svg>
                                </button>
                                @if ($u->id !== auth()->id())
                                    <button
                                        type="button"
                                        data-id="{{ $u->id }}"
                                        data-name="{{ $u->name }}"
                                        onclick="handleDeleteUser(this)"
                                        class="p-1.5 text-danger hover:text-danger-800 hover:bg-danger-50 rounded transition cursor-pointer"
                                        title="Hapus Pengguna"
                                    >
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>
                                        </svg>
                                    </button>
                                @endif
                            </td>
                        </tr>
                        <tr x-show="open" x-cloak class="bg-neutral-50/70 dark:bg-neutral-800/30">
                            <td colspan="8" class="px-6 py-3">
                                <ul class="divide-y divide-neutral-200/80 dark:divide-neutral-700/70 text-xs max-w-xl">
                                    <li class="py-2 flex items-center justify-between gap-4">
                                        <span class="font-bold text-neutral-600 dark:text-neutral-400">No. Peserta</span>
                                        @if ($u->nomor_peserta)
                                            <span class="px-2 py-0.5 rounded bg-primary-50 dark:bg-primary-950/40 text-primary dark:text-primary-300 font-mono font-bold">{{ $u->nomor_peserta }}</span>
                                        @else
                                            <span class="text-neutral-400">-</span>
                                        @endif
                                    </li>
                                    <li class="py-2 flex items-center justify-between gap-4">
                                        <span class="font-bold text-neutral-600 dark:text-neutral-400">Email</span>
                                        <span class="text-neutral-800 dark:text-neutral-200">{{ $u->email }}</span>
                                    </li>
                                    <li class="py-2 flex items-center justify-between gap-4">
                                        <span class="font-bold text-neutral-600 dark:text-neutral-400">Role</span>
                                        <div class="flex flex-wrap justify-end gap-1.5">
                                            <span class="inline-block px-2.5 py-0.5 rounded text-[11px] font-semibold {{ $roleBadge['class'] }}">
                                                {{ $roleBadge['label'] }}
                                            </span>
                                            @foreach ($u->structuralDutyLabels() as $dutyLabel)
                                                <span class="inline-block px-2 py-0.5 rounded text-[10px] font-bold bg-sky-100 text-sky-800 border border-sky-200 dark:bg-sky-950/50 dark:text-sky-300 dark:border-sky-800">
                                                    {{ $dutyLabel }}
                                                </span>
                                            @endforeach
                                        </div>
                                    </li>
                                    <li class="py-2 flex items-center justify-between gap-4">
                                        <span class="font-bold text-neutral-600 dark:text-neutral-400">Kelas</span>
                                        <span class="font-medium text-neutral-800 dark:text-neutral-200">{{ $u->kelas?->nama ?: '-' }}</span>
                                    </li>
                                    <li class="py-2 flex items-center justify-between gap-4">
                                        <span class="font-bold text-neutral-600 dark:text-neutral-400">Jenis Kelamin</span>
                                        <span class="text-neutral-800 dark:text-neutral-200 font-semibold">
                                            {{ \App\Models\User::JENIS_KELAMIN_OPTIONS[$u->jenis_kelamin] ?? '-' }}
                                        </span>
                                    </li>
                                    <li class="py-2 flex items-center justify-between gap-4">
                                        <span class="font-bold text-neutral-600 dark:text-neutral-400">Agama</span>
                                        @if ($u->agama)
                                            <span class="inline-block px-2 py-0.5 rounded text-[11px] font-semibold bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300">
                                                {{ $u->agama }}
                                            </span>
                                        @else
                                            <span class="text-neutral-400">-</span>
                                        @endif
                                    </li>
                                </ul>
                            </td>
                        </tr>
                    </tbody>
                @empty
                    <tbody>
                        <tr>
                            <td colspan="8" class="px-5 py-10 text-center text-neutral-500">
                                Tidak ada data pengguna yang sesuai dengan filter.
                            </td>
                        </tr>
                    </tbody>
                @endforelse
            </table>
        </div>

        @if ($users->hasPages())
            <div class="px-5 py-3 border-t border-neutral-200 dark:border-neutral-800 bg-neutral-50 dark:bg-neutral-900/60">
                {{ $users->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Form Tambah / Edit Pengguna -->
    @if ($isModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white rounded-xl shadow-lg border border-neutral-200 w-full max-w-lg overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-neutral-900">
                        {{ $userId ? 'Edit Data Pengguna' : 'Tambah Pengguna Baru' }}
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

                <form wire:submit.prevent="save" class="p-6 space-y-4 overflow-y-auto flex-1">
                    <!-- Upload Foto Pengguna / Siswa -->
                    <div class="p-3.5 rounded-xl border border-neutral-200 bg-neutral-50 space-y-2.5">
                        <div class="flex items-center justify-between">
                            <label class="block text-xs font-bold uppercase tracking-wider text-neutral-700">
                                Foto Pengguna / Pas Foto Siswa (Kartu Ujian)
                            </label>
                            @if ($current_foto)
                                <button
                                    type="button"
                                    wire:click="deleteFoto"
                                    wire:confirm="Hapus foto saat ini?"
                                    class="text-xs text-danger-600 hover:underline font-semibold flex items-center gap-1 cursor-pointer"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    <span>Hapus Foto</span>
                                </button>
                            @endif
                        </div>

                        <div class="flex items-center gap-3.5">
                            <div class="relative shrink-0">
                                @if ($foto)
                                    <img src="{{ $foto->temporaryUrl() }}" alt="Preview" class="w-16 h-20 object-cover rounded-lg border-2 border-primary shadow-xs">
                                @elseif ($current_foto)
                                    <img src="{{ asset('storage/' . $current_foto) }}" alt="Foto" class="w-16 h-20 object-cover rounded-lg border border-neutral-300 shadow-xs">
                                @else
                                    <div class="w-16 h-20 rounded-lg bg-neutral-200 border border-dashed border-neutral-300 flex flex-col items-center justify-center text-neutral-400">
                                        <svg class="w-6 h-6 mb-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                        <span class="text-[8px] font-bold">3x4</span>
                                    </div>
                                @endif
                            </div>

                            <div class="flex-1 space-y-1.5">
                                <input
                                    type="file"
                                    wire:model="foto"
                                    accept="image/jpeg,image/png,image/webp"
                                    class="w-full text-xs text-neutral-500 file:mr-2 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white hover:file:bg-primary-700 file:cursor-pointer cursor-pointer transition"
                                />
                                <div wire:loading wire:target="foto" class="text-xs text-primary font-semibold flex items-center gap-1">
                                    <svg class="animate-spin w-3 h-3" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                                    <span>Mengunggah...</span>
                                </div>
                                @error('foto') <p class="text-xs text-danger-600 font-medium">{{ $message }}</p> @enderror
                                <p class="text-[10px] text-neutral-400">JPG, PNG, WebP maks 2 MB. Otomatis tampil pada Kartu Peserta Ujian.</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label for="name" class="block text-sm font-medium text-neutral-700 mb-1">
                            Nama Lengkap <span class="text-danger">*</span>
                        </label>
                        <input
                            type="text"
                            id="name"
                            wire:model="name"
                            placeholder="Nama lengkap pengguna"
                            class="w-full px-3 py-2 rounded-md border text-sm @error('name') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                        @error('name') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="email" class="block text-sm font-medium text-neutral-700 mb-1">
                            Alamat Email <span class="text-danger">*</span>
                        </label>
                        <input
                            type="email"
                            id="email"
                            wire:model="email"
                            placeholder="nama@sekolah.sch.id"
                            class="w-full px-3 py-2 rounded-md border text-sm @error('email') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                        @error('email') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label for="role" class="block text-sm font-medium text-neutral-700 mb-1">
                                Peran (Role) <span class="text-danger">*</span>
                            </label>
                            <x-searchable-select
                                id="role"
                                wire:model.live="role"
                                placeholder="Pilih Peran"
                            >
                                <option value="siswa">Siswa</option>
                                <option value="guru">Guru</option>
                                <option value="wali_kelas">Wali Kelas</option>
                                <option value="pengawas">Pengawas Ujian</option>
                                <option value="waka_akademik">Waka Akademik</option>
                                <option value="kesiswaan">Kesiswaan</option>
                                <option value="kepala_sekolah">Kepala Sekolah</option>
                                <option value="pengawas_pembina">Pengawas Pembina</option>
                                <option value="admin">Administrator</option>
                            </x-searchable-select>
                        </div>
                        <div>
                            <label for="nomor_induk" class="block text-sm font-medium text-neutral-700 mb-1">
                                {{ $role === 'siswa' ? 'NISN (Nomor Induk Siswa Nasional)' : 'NIP / NUPTK (Pegawai)' }}
                            </label>
                            <input
                                type="text"
                                id="nomor_induk"
                                wire:model="nomor_induk"
                                placeholder="{{ $role === 'siswa' ? 'Contoh: 0107787196' : 'Contoh: 198001012009031001' }}"
                                class="w-full px-3 py-2 rounded-md border text-sm border-neutral-300 text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                            />
                            @error('nomor_induk') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    @if ($role === 'siswa')
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="nis" class="block text-sm font-medium text-neutral-700 mb-1">
                                    NIS <span class="text-xs text-neutral-400 font-normal">(Nomor Induk Siswa)</span>
                                </label>
                                <input
                                    type="text"
                                    id="nis"
                                    wire:model="nis"
                                    placeholder="Contoh: 10354"
                                    class="w-full px-3 py-2 rounded-md border text-sm @error('nis') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary font-mono"
                                />
                                @error('nis') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="nomor_peserta" class="block text-sm font-medium text-neutral-700 mb-1">
                                    Nomor Peserta <span class="text-xs text-neutral-400 font-normal">(Opsional)</span>
                                </label>
                                <input
                                    type="text"
                                    id="nomor_peserta"
                                    wire:model="nomor_peserta"
                                    placeholder="Contoh: SAT967-001"
                                    class="w-full px-3 py-2 rounded-md border text-sm @error('nomor_peserta') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary font-mono"
                                />
                                @error('nomor_peserta') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="kelas_id" class="block text-sm font-medium text-neutral-700 mb-1">
                                    Kelas
                                </label>
                                <x-searchable-select
                                    id="kelas_id"
                                    wire:model="kelas_id"
                                    placeholder="-- Pilih Kelas --"
                                >
                                    <option value="">-- Pilih Kelas --</option>
                                    @foreach ($kelasList as $k)
                                        <option value="{{ $k->id }}">{{ $k->nama }}</option>
                                    @endforeach
                                </x-searchable-select>
                            </div>
                            <div>
                                <label for="agama" class="block text-sm font-medium text-neutral-700 mb-1">
                                    Agama Siswa
                                </label>
                                <select
                                    id="agama"
                                    wire:model="agama"
                                    class="w-full px-3 py-2 rounded-md border border-neutral-300 text-sm text-neutral-900 bg-white focus:outline-none focus:ring-1 focus:ring-primary"
                                >
                                    <option value="">-- Pilih Agama --</option>
                                    @foreach (\App\Models\User::AGAMA_OPTIONS as $ag)
                                        <option value="{{ $ag }}">{{ $ag }}</option>
                                    @endforeach
                                </select>
                                @error('agama') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                            </div>
                        </div>
                    @endif

                    <div>
                        <label for="jenis_kelamin" class="block text-sm font-medium text-neutral-700 mb-1">
                            Jenis Kelamin
                        </label>
                        <select
                            id="jenis_kelamin"
                            wire:model="jenis_kelamin"
                            class="w-full px-3 py-2 rounded-md border border-neutral-300 text-sm text-neutral-900 bg-white focus:outline-none focus:ring-1 focus:ring-primary"
                        >
                            <option value="">-- Pilih Jenis Kelamin --</option>
                            @foreach (\App\Models\User::JENIS_KELAMIN_OPTIONS as $jkKey => $jkLabel)
                                <option value="{{ $jkKey }}">{{ $jkLabel }} ({{ $jkKey }})</option>
                            @endforeach
                        </select>
                        @error('jenis_kelamin') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="telepon" class="block text-sm font-medium text-neutral-700 mb-1">
                            No. Telepon / WhatsApp
                        </label>
                        <input
                            type="text"
                            id="telepon"
                            wire:model="telepon"
                            placeholder="08123456789"
                            class="w-full px-3 py-2 rounded-md border text-sm border-neutral-300 text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                    </div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-neutral-700 mb-1">
                            Kata Sandi {{ $userId ? '(Kosongkan jika tidak diubah)' : '*' }}
                        </label>
                        <input
                            type="password"
                            id="password"
                            wire:model="password"
                            placeholder="Minimal 6 karakter"
                            class="w-full px-3 py-2 rounded-md border text-sm @error('password') border-danger-500 @else border-neutral-300 @enderror text-neutral-900 focus:outline-none focus:ring-1 focus:ring-primary"
                        />
                        @error('password') <p class="mt-1 text-xs text-danger-600">{{ $message }}</p> @enderror
                    </div>

                    @if ($role === 'guru')
                        <div class="rounded-lg border border-indigo-200 bg-indigo-50/70 p-3.5 space-y-2.5">
                            <div class="text-xs font-bold text-indigo-900">Izin Tugas Khusus Guru (Ujian Bersama: ASAS, ASAT, US, Tryout)</div>
                            <label class="flex items-start gap-2 text-xs text-neutral-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model="can_manage_central_exam"
                                    class="mt-0.5 rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4"
                                />
                                <span>
                                    <strong>Koordinator MGMP / Ujian Bersama</strong> — Boleh membuat bank soal &amp; jadwal untuk kategori ASAS, ASAT, Ujian Sekolah, dan Tryout (ujian harian tetap bisa dibuat semua guru).
                                </span>
                            </label>
                            <label class="flex items-start gap-2 text-xs text-neutral-700 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model="can_access_all_mapel"
                                    class="mt-0.5 rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4"
                                />
                                <span>
                                    <strong>Koordinator Utama / Admin Ujian (Semua Mapel &amp; Jenjang)</strong> — Membuka akses buat &amp; upload bank soal di seluruh mata pelajaran dan seluruh kelas tanpa terikat SK mengajar.
                                </span>
                            </label>
                            <label class="flex items-start gap-2 text-xs text-neutral-700 cursor-pointer pt-1 border-t border-indigo-200/70">
                                <input
                                    type="checkbox"
                                    wire:model="is_bk"
                                    class="mt-0.5 rounded border-neutral-300 text-emerald-600 focus:ring-emerald-500 h-4 w-4"
                                />
                                <span>
                                    <strong>Guru BK (Bimbingan Konseling)</strong> — Selain mengajar &amp; asesmen biasa, mengaktifkan menu <em>Bimbingan Konseling</em> untuk mencatat layanan konseling anak.
                                </span>
                            </label>
                            <label class="flex items-start gap-2 text-xs text-neutral-700 cursor-pointer pt-1 border-t border-indigo-200/70">
                                <input
                                    type="checkbox"
                                    wire:model="is_sekretaris_akademik"
                                    class="mt-0.5 rounded border-neutral-300 text-sky-600 focus:ring-sky-500 h-4 w-4"
                                />
                                <span>
                                    <strong>Sekretaris Akademik</strong> — Mencetak seluruh administrasi ujian (kartu login, daftar hadir, berita acara), rekap nilai rapor semester 1&ndash;6, serta <em>mengedit &amp; mencetak</em> Nilai Ijazah/SKL.
                                </span>
                            </label>
                            <label class="flex items-start gap-2.5 text-xs text-neutral-800 dark:text-neutral-200 cursor-pointer">
                                <input
                                    type="checkbox"
                                    wire:model="is_anggota_kesiswaan"
                                    class="mt-0.5 rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4"
                                />
                                <span>
                                    <strong>Anggota Kesiswaan</strong> — Mengaktifkan hak akses input &amp; kelola <em>Data Anak Berprestasi</em> (OSN, O2SN, FLSN, FL2SN &amp; lomba luar dinas) bersama Guru BK.
                                </span>
                            </label>
                            <div class="pt-2 border-t border-indigo-200/70 space-y-1.5">
                                <div class="text-[11px] font-bold text-indigo-900">Tugas Tambahan (Multi-Peran — sinkron dengan Penugasan Guru)</div>
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                    <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                                        <input type="checkbox" wire:model="is_kepala_sekolah" class="rounded border-neutral-300 text-sky-600 focus:ring-sky-500 h-4 w-4" />
                                        <span><strong>Kepala Sekolah</strong></span>
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                                        <input type="checkbox" wire:model="is_waka_akademik" class="rounded border-neutral-300 text-sky-600 focus:ring-sky-500 h-4 w-4" />
                                        <span><strong>Waka Akademik</strong></span>
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                                        <input type="checkbox" wire:model="is_waka_kesiswaan" class="rounded border-neutral-300 text-sky-600 focus:ring-sky-500 h-4 w-4" />
                                        <span><strong>Waka Kesiswaan</strong></span>
                                    </label>
                                    <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                                        <input type="checkbox" wire:model="is_panitia_pemilos" class="rounded border-neutral-300 text-sky-600 focus:ring-sky-500 h-4 w-4" />
                                        <span><strong>Panitia Pemilos</strong></span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    @endif

                    @if ($role === 'siswa')
                        <div class="p-3 rounded-lg bg-indigo-50/70 border border-indigo-200 space-y-1.5">
                            <div class="text-[11px] font-bold text-indigo-900">Tugas Tambahan OSIS / MPK</div>
                            <label class="flex items-center gap-2 text-xs text-neutral-700 cursor-pointer">
                                <input type="checkbox" wire:model="is_panitia_pemilos" class="rounded border-neutral-300 text-indigo-600 focus:ring-indigo-500 h-4 w-4" />
                                <span><strong>Panitia Pemilos (E-Voting OSIS)</strong> — bisa kelola event &amp; token, tetap hanya memilih 1x.</span>
                            </label>
                        </div>
                    @endif

                    <div class="flex items-center space-x-2 pt-1">
                        <input
                            type="checkbox"
                            id="is_active"
                            wire:model="is_active"
                            class="rounded border-neutral-300 text-primary focus:ring-primary h-4 w-4"
                        />
                        <label for="is_active" class="text-sm text-neutral-700 cursor-pointer">
                            Akun Aktif (Dapat masuk ke sistem)
                        </label>
                    </div>

                    <div class="flex items-center justify-end space-x-3 pt-4 border-t border-neutral-200">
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
                            <span wire:loading.remove wire:target="save">Simpan Pengguna</span>
                            <span wire:loading wire:target="save">Menyimpan...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Import Excel/CSV -->
    @if ($isImportModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-neutral-950/50">
            <div class="bg-white rounded-xl shadow-lg border border-neutral-200 w-full max-w-xl overflow-hidden max-h-[90vh] flex flex-col">
                <div class="px-6 py-4 border-b border-neutral-200 flex items-center justify-between shrink-0">
                    <h3 class="text-base font-bold text-neutral-900">
                        Import Data Pengguna (Siswa / Guru)
                    </h3>
                    <button
                        type="button"
                        wire:click="closeImportModal"
                        class="text-neutral-400 hover:text-neutral-700 cursor-pointer"
                    >
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                <div class="p-6 overflow-y-auto flex-1 space-y-5">
                    <!-- Petunjuk & Unduh Template -->
                    <div class="p-4 bg-primary-50 rounded-lg border border-primary-200">
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <h4 class="text-sm font-bold text-primary-900">Format Berkas Import Excel</h4>
                                <p class="text-xs text-primary-700 mt-1">
                                    Gunakan template Excel (.xlsx) resmi. Kolom tersusun rapi otomatis (nama, email, nomor induk/NISN, nomor peserta, kelas, agama, jenis kelamin L/P, telepon, password) tanpa pemisah koma manual.
                                </p>
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a
                                    href="{{ route('admin.users.template', ['role' => 'siswa', 'format' => 'xlsx']) }}"
                                    class="inline-flex items-center space-x-1.5 px-3 py-1.5 bg-primary text-white text-xs font-semibold rounded hover:bg-primary-700 transition shadow-xs"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"/>
                                    </svg>
                                    <span>Unduh Template Excel (.xlsx)</span>
                                </a>
                            </div>
                        </div>
                    </div>

                    <!-- Input Upload File -->
                    <div>
                        <label class="block text-sm font-medium text-neutral-700 mb-1">
                            Pilih Berkas Excel (.xlsx, .xls) atau .csv
                        </label>
                        <input
                            type="file"
                            wire:model="importFile"
                            accept=".xlsx,.xls,.csv"
                            class="block w-full text-sm text-neutral-500 file:mr-4 file:py-2 file:px-4 file:rounded-md file:border-0 file:text-sm file:font-semibold file:bg-primary-50 file:text-primary-700 hover:file:bg-primary-100 cursor-pointer border border-neutral-300 rounded-md p-1"
                        />
                        @error('importFile')
                            <p class="mt-1 text-xs text-danger-600">{{ $message }}</p>
                        @enderror
                    </div>

                    <div wire:loading wire:target="importFile" class="text-xs text-primary-600">
                        Mengunggah berkas...
                    </div>

                    <!-- Laporan Baris Gagal (Validasi per Baris) -->
                    @if (!empty($importErrors))
                        <div class="p-4 bg-danger-50 border border-danger-200 rounded-lg">
                            <h4 class="text-xs font-bold uppercase tracking-wide text-danger-800 mb-2">
                                Laporan Baris Gagal ({{ count($importErrors) }} baris tidak masuk)
                            </h4>
                            <div class="max-h-48 overflow-y-auto space-y-2 text-xs">
                                @foreach ($importErrors as $err)
                                    <div class="p-2 bg-white rounded border border-danger-100 text-danger-900">
                                        <div class="font-semibold">Baris {{ $err['row'] }}: {{ $err['name'] }}</div>
                                        <ul class="list-disc list-inside mt-0.5 text-danger-700 space-y-0.5">
                                            @foreach ($err['errors'] as $msg)
                                                <li>{{ $msg }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endif
                </div>

                <div class="px-6 py-4 border-t border-neutral-200 flex items-center justify-end space-x-3 shrink-0">
                    <button
                        type="button"
                        wire:click="closeImportModal"
                        class="px-4 py-2 border border-neutral-300 hover:bg-neutral-100 text-neutral-700 text-sm font-medium rounded-md transition cursor-pointer"
                    >
                        Tutup
                    </button>
                    <button
                        type="button"
                        wire:click="processImport"
                        wire:loading.attr="disabled"
                        class="px-4 py-2 bg-primary hover:bg-primary-700 text-white text-sm font-medium rounded-md transition cursor-pointer flex items-center space-x-2"
                    >
                        <span wire:loading.remove wire:target="processImport">Mulai Import</span>
                        <span wire:loading wire:target="processImport">Memproses...</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
</div>

<script>
function getLivewireComponent(el) {
    var root = el ? el.closest('[wire\\:id]') : document.querySelector('[wire\\:id]');
    var id = root ? root.getAttribute('wire:id') : null;
    return id && window.Livewire ? window.Livewire.find(id) : null;
}

function handleResetPassword(button) {
    var id = button.getAttribute('data-id');
    var name = button.getAttribute('data-name');
    var defaultPass = button.getAttribute('data-default-pass');

    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Reset Password 1-Klik?',
            text: 'Password untuk akun "' + name + '" akan langsung direset ke password default: "' + defaultPass + '". Lanjutkan?',
            icon: 'question',
            confirmText: 'Ya, Reset Password',
            cancelText: 'Batal',
            confirmColor: '#d97706',
        }).then(function(result) {
            if (result.isConfirmed) {
                var component = getLivewireComponent(button);
                if (component) {
                    component.call('resetPassword', id);
                }
            }
        });
    } else {
        if (confirm('Reset password untuk "' + name + '" ke password default: "' + defaultPass + '"?')) {
            var component = getLivewireComponent(button);
            if (component) {
                component.call('resetPassword', id);
            }
        }
    }
}

function handleDeleteUser(button) {
    var id = button.getAttribute('data-id');
    var name = button.getAttribute('data-name');

    if (window.notify && window.notify.confirm) {
        window.notify.confirm({
            title: 'Hapus Pengguna?',
            text: 'Apakah Anda yakin ingin menghapus akun "' + name + '"? Tindakan ini tidak dapat dibatalkan.',
            icon: 'warning',
            confirmText: 'Ya, Hapus',
            cancelText: 'Batal',
            confirmColor: '#dc2626',
        }).then(function(result) {
            if (result.isConfirmed) {
                var component = getLivewireComponent(button);
                if (component) {
                    component.call('delete', id);
                }
            }
        });
    } else {
        if (confirm('Hapus pengguna "' + name + '"?')) {
            var component = getLivewireComponent(button);
            if (component) {
                component.call('delete', id);
            }
        }
    }
}
</script>
