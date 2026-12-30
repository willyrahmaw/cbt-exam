<div class="space-y-6">
    <!-- Header Halaman -->
    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 shadow-xs">
        <div>
            <h1 class="text-lg sm:text-xl font-black text-neutral-900 dark:text-white">
                @if ($activeTab === 'kandidat')
                    Paslon / Kandidat
                @elseif ($activeTab === 'dpt')
                    DPT &amp; Token Pemilih
                @elseif ($activeTab === 'hasil')
                    Rekap &amp; Arsip Hasil Pemilihan
                @elseif ($activeTab === 'tampilan')
                    Tampilan Bilik Suara
                @elseif ($activeTab === 'audit')
                    Log Aktivitas Panitia
                @else
                    Event Pemilihan (Pemilos)
                @endif
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                @if ($activeTab === 'kandidat')
                    Kelola nomor urut, foto, tagline, visi, dan misi pasangan calon.
                @elseif ($activeTab === 'dpt')
                    Tarik daftar pemilih otomatis, buat token unik 6 karakter, dan cetak kartu pemilih.
                @elseif ($activeTab === 'hasil')
                    Lihat rekap perolehan suara, partisipasi per kelas, unduh Excel, dan cetak Berita Acara resmi.
                @elseif ($activeTab === 'tampilan')
                    Ganti gambar ilustrasi pada halaman masuk bilik suara (/evoting).
                @elseif ($activeTab === 'audit')
                    Riwayat lengkap aktivitas panitia &amp; admin di portal E-Voting OSIS (tanpa menampilkan pilihan pemilih).
                @else
                    Kelola jadwal pemilihan, target pemilih, mode login (Token / SSO), dan status hasil.
                @endif
            </p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            @if ($activeTab === 'kandidat')
                <button type="button" wire:click="openCreateKandidat" class="px-4 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                    + Tambah Paslon
                </button>
            @elseif ($activeTab === 'hasil' && $selectedEvent)
                <button type="button" wire:click="exportBackupJson" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                    Backup (.json)
                </button>
                <button type="button" wire:click="exportHasilExcel" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-bold cursor-pointer">
                    Export Hasil (.xlsx)
                </button>
                <a href="{{ route('evoting.panitia.berita-acara', $selectedEvent->id) }}" target="_blank" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs">
                    Cetak Berita Acara
                </a>
            @elseif ($activeTab === 'events')
                <button type="button" wire:click="openImportBackupModal" class="px-3.5 py-2 rounded-xl border border-sky-300 dark:border-sky-700 bg-sky-50 dark:bg-sky-950/40 text-sky-800 dark:text-sky-200 hover:bg-sky-100 text-xs font-bold cursor-pointer">
                    Import Backup (.json)
                </button>
                @if ($selectedEvent)
                    <button type="button" wire:click="exportBackupJson" class="px-3.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                        Backup (.json)
                    </button>
                @endif
                <button type="button" wire:click="openCreateEvent" class="px-4 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer shadow-xs">
                    + Buat Event Pemilos
                </button>
            @endif
        </div>
    </div>

    <!-- Pemilih Event Aktif (untuk Tab Paslon, DPT & Hasil) -->
    @if (! in_array($activeTab, ['events', 'tampilan', 'audit'], true) && $events->isNotEmpty())
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="flex items-center gap-3 flex-1 min-w-0">
                <label class="text-xs font-bold text-neutral-600 dark:text-neutral-300 shrink-0">Event Aktif:</label>
                <div class="flex-1 min-w-0">
                    <x-searchable-select wire:model.live="selectedEventId" placeholder="Pilih Event Pemilihan">
                        @foreach ($events as $ev)
                            <option value="{{ $ev->id }}">
                                {{ $ev->judul }} ({{ $statusOptions[$ev->status] ?? $ev->status }})
                            </option>
                        @endforeach
                    </x-searchable-select>
                </div>
            </div>
            @if ($selectedEvent)
                <div class="flex flex-wrap items-center gap-2 text-[11px] font-bold">
                    <span class="px-2.5 py-1 rounded-full {{ $selectedEvent->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : ($selectedEvent->status === 'selesai' ? 'bg-neutral-200 text-neutral-700' : 'bg-amber-100 text-amber-700') }}">
                        {{ $statusOptions[$selectedEvent->status] ?? $selectedEvent->status }}
                    </span>
                    <span class="px-2.5 py-1 rounded-full bg-indigo-50 text-indigo-700 border border-indigo-200">
                        {{ $loginModeOptions[$selectedEvent->login_mode] ?? $selectedEvent->login_mode }}
                    </span>
                </div>
            @endif
        </div>
    @endif

    <!-- TAB 1: EVENT PEMILIHAN -->
    @if ($activeTab === 'events')
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @forelse ($events as $ev)
                <div class="bg-white dark:bg-neutral-900 border {{ $selectedEventId === $ev->id ? 'border-primary ring-1 ring-primary/30' : 'border-neutral-200 dark:border-neutral-800' }} rounded-2xl p-5 flex flex-col justify-between gap-4 shadow-xs">
                    <div class="space-y-2.5">
                        <div class="flex items-start justify-between gap-2">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $ev->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : ($ev->status === 'selesai' ? 'bg-neutral-200 text-neutral-700' : 'bg-amber-100 text-amber-700') }}">
                                    {{ $statusOptions[$ev->status] ?? $ev->status }}
                                </span>
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300">
                                    TP {{ $ev->tahun_pelajaran }}
                                </span>
                            </div>
                            <span class="text-[11px] font-semibold text-neutral-500">
                                {{ $ev->tampilkan_hasil_live ? 'Hasil Live: ON' : 'Hasil Dikunci' }}
                            </span>
                        </div>

                        <div>
                            <h2 class="text-base font-black text-neutral-900 dark:text-white leading-snug">{{ $ev->judul }}</h2>
                            @if ($ev->deskripsi)
                                <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1 line-clamp-2">{{ $ev->deskripsi }}</p>
                            @endif
                        </div>

                        <div class="text-xs text-neutral-600 dark:text-neutral-300 space-y-1">
                            <div>
                                <strong>Jadwal:</strong>
                                @if ($ev->waktu_mulai)
                                    {{ $ev->waktu_mulai->translatedFormat('d M Y H:i') }}
                                    @if ($ev->waktu_selesai)
                                        &ndash; {{ $ev->waktu_selesai->translatedFormat('d M Y H:i') }}
                                    @endif
                                @else
                                    Belum diatur
                                @endif
                            </div>
                            <div>
                                <strong>Login:</strong> {{ $loginModeOptions[$ev->login_mode] ?? $ev->login_mode }}
                            </div>
                            <div>
                                <strong>Target:</strong> {{ $targetOptions[$ev->target_pemilih] ?? $ev->target_pemilih }}
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 pt-2">
                            <div class="rounded-xl bg-neutral-50 dark:bg-neutral-800/70 p-2.5 text-center">
                                <div class="text-base font-black text-neutral-900 dark:text-white">{{ $ev->kandidats_count }}</div>
                                <div class="text-[10px] font-semibold text-neutral-500 uppercase">Paslon</div>
                            </div>
                            <div class="rounded-xl bg-neutral-50 dark:bg-neutral-800/70 p-2.5 text-center">
                                <div class="text-base font-black text-neutral-900 dark:text-white">{{ $ev->dpts_count }}</div>
                                <div class="text-[10px] font-semibold text-neutral-500 uppercase">DPT</div>
                            </div>
                            <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 p-2.5 text-center">
                                <div class="text-base font-black text-emerald-700 dark:text-emerald-300">{{ $ev->voters_count }}</div>
                                <div class="text-[10px] font-semibold text-emerald-700 dark:text-emerald-400 uppercase">Memilih</div>
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 pt-3 border-t border-neutral-100 dark:border-neutral-800">
                        <a href="{{ route('evoting.panitia.paslon', ['event' => $ev->id]) }}" class="px-3 py-1.5 rounded-lg bg-indigo-50 dark:bg-indigo-950/40 text-indigo-700 dark:text-indigo-300 text-[11px] font-bold hover:bg-indigo-100">
                            Paslon
                        </a>
                        <a href="{{ route('evoting.panitia.dpt', ['event' => $ev->id]) }}" class="px-3 py-1.5 rounded-lg bg-sky-50 dark:bg-sky-950/40 text-sky-700 dark:text-sky-300 text-[11px] font-bold hover:bg-sky-100">
                            DPT &amp; Token
                        </a>
                        <a href="{{ route('evoting.live', ['event' => $ev->id]) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-purple-50 dark:bg-purple-950/40 text-purple-700 dark:text-purple-300 text-[11px] font-bold hover:bg-purple-100">
                            Quick Count
                        </a>
                        <a href="{{ route('evoting.panitia.berita-acara', $ev->id) }}" target="_blank" class="px-3 py-1.5 rounded-lg bg-emerald-50 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 text-[11px] font-bold hover:bg-emerald-100">
                            Berita Acara
                        </a>
                        @if ($ev->status !== 'aktif')
                            <button type="button" wire:click="setEventStatus({{ $ev->id }}, 'aktif')" class="px-3 py-1.5 rounded-lg bg-emerald-600 text-white text-[11px] font-bold cursor-pointer hover:bg-emerald-700">
                                Aktifkan
                            </button>
                        @else
                            <button type="button" wire:click="setEventStatus({{ $ev->id }}, 'selesai')" class="px-3 py-1.5 rounded-lg bg-amber-600 text-white text-[11px] font-bold cursor-pointer hover:bg-amber-700">
                                Tutup Event
                            </button>
                        @endif
                        <button type="button" wire:click="cloneEvent({{ $ev->id }})" class="ml-auto px-2.5 py-1.5 rounded-lg border border-indigo-200 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-[11px] font-semibold cursor-pointer">
                            Duplikat
                        </button>
                        <button type="button" wire:click="editEvent({{ $ev->id }})" class="px-2.5 py-1.5 rounded-lg border border-neutral-300 dark:border-neutral-700 text-[11px] font-semibold cursor-pointer">
                            Edit
                        </button>
                        <button
                            type="button"
                            @click="if (window.Swal) { window.Swal.fire({ title: 'Hapus event Pemilos?', text: 'Semua paslon, DPT, dan suara pada event ini akan terhapus permanen.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#e11d48' }).then((r) => { if (r.isConfirmed) $wire.deleteEvent({{ $ev->id }}); }); } else { $wire.deleteEvent({{ $ev->id }}); }"
                            class="px-2.5 py-1.5 rounded-lg border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer"
                        >
                            Hapus
                        </button>
                    </div>
                </div>
            @empty
                <div class="md:col-span-2 bg-white dark:bg-neutral-900 border border-dashed border-neutral-300 dark:border-neutral-700 rounded-2xl p-10 text-center space-y-3">
                    <div class="text-sm font-bold text-neutral-700 dark:text-neutral-200">Belum ada event E-Voting OSIS / Pemilos</div>
                    <p class="text-xs text-neutral-500">Klik tombol di bawah untuk membuat jadwal pemilihan pertama.</p>
                    <button type="button" wire:click="openCreateEvent" class="px-4 py-2 rounded-xl bg-primary text-white text-xs font-bold cursor-pointer">
                        + Buat Event Pemilos
                    </button>
                </div>
            @endforelse
        </div>
    @endif

    <!-- TAB 2: PASLON / KANDIDAT -->
    @if ($activeTab === 'kandidat')
        @if (! $selectedEvent)
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-8 text-center text-xs text-neutral-500">
                Silakan buat atau pilih event pemilihan terlebih dahulu.
            </div>
        @else
            <div class="text-sm font-bold text-neutral-900 dark:text-white">
                Daftar Paslon — {{ $selectedEvent->judul }}
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                @forelse ($kandidats as $kandidat)
                    <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl overflow-hidden shadow-xs flex flex-col">
                        <div class="relative bg-neutral-100 dark:bg-neutral-800 aspect-[4/3] overflow-hidden">
                            @if ($kandidat->foto_path)
                                <img src="{{ asset('storage/' . $kandidat->foto_path) }}" alt="{{ $kandidat->displayName() }}" class="w-full h-full object-cover object-top">
                            @else
                                <div class="w-full h-full flex items-center justify-center text-neutral-400 text-xs font-semibold">
                                    Belum Ada Foto
                                </div>
                            @endif
                            <div class="absolute top-3 left-3 w-11 h-11 rounded-xl bg-primary text-white font-black text-xl flex items-center justify-center shadow-md border-2 border-white">
                                {{ $kandidat->no_urut }}
                            </div>
                        </div>

                        <div class="p-4 flex-1 flex flex-col gap-2">
                            <div>
                                <div class="text-sm font-black text-neutral-900 dark:text-white leading-snug">
                                    {{ $kandidat->nama_ketua }}
                                    @if ($kandidat->kelas_ketua)
                                        <span class="text-xs font-normal text-neutral-500">({{ $kandidat->kelas_ketua }})</span>
                                    @endif
                                </div>
                                @if ($kandidat->nama_wakil)
                                    <div class="text-xs font-bold text-neutral-700 dark:text-neutral-300 mt-0.5">
                                        Wakil: {{ $kandidat->nama_wakil }}
                                        @if ($kandidat->kelas_wakil)
                                            <span class="font-normal text-neutral-500">({{ $kandidat->kelas_wakil }})</span>
                                        @endif
                                    </div>
                                @endif
                            </div>

                            @if ($kandidat->tagline)
                                <p class="text-xs italic text-primary dark:text-primary-400">&ldquo;{{ $kandidat->tagline }}&rdquo;</p>
                            @endif

                            @if ($kandidat->visi)
                                <p class="text-[11px] text-neutral-600 dark:text-neutral-400 line-clamp-2">
                                    <strong>Visi:</strong> {{ $kandidat->visi }}
                                </p>
                            @endif

                            <div class="mt-auto pt-3 border-t border-neutral-100 dark:border-neutral-800 flex items-center justify-between gap-2">
                                <span class="text-[11px] font-bold text-neutral-500">
                                    @if ($selectedEvent->status === 'selesai' || $selectedEvent->tampilkan_hasil_live || auth()->user()?->isAdmin())
                                        {{ $kandidat->votes_count }} suara
                                    @else
                                        Suara disembunyikan
                                    @endif
                                </span>
                                <div class="flex items-center gap-1.5">
                                    <button type="button" wire:click="editKandidat({{ $kandidat->id }})" class="px-2.5 py-1 rounded-lg border border-neutral-300 dark:border-neutral-700 text-[11px] font-semibold cursor-pointer">
                                        Edit
                                    </button>
                                    <button
                                        type="button"
                                        @click="if (window.Swal) { window.Swal.fire({ title: 'Hapus Paslon No. {{ $kandidat->no_urut }}?', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Hapus', cancelButtonText: 'Batal', confirmButtonColor: '#e11d48' }).then((r) => { if (r.isConfirmed) $wire.deleteKandidat({{ $kandidat->id }}); }); } else { $wire.deleteKandidat({{ $kandidat->id }}); }"
                                        class="px-2.5 py-1 rounded-lg border border-rose-200 dark:border-rose-900 text-rose-600 dark:text-rose-400 text-[11px] font-semibold cursor-pointer"
                                    >
                                        Hapus
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="md:col-span-2 lg:col-span-3 bg-white dark:bg-neutral-900 border border-dashed border-neutral-300 dark:border-neutral-700 rounded-2xl p-10 text-center text-xs text-neutral-500">
                        Belum ada paslon pada event ini. Klik <strong>+ Tambah Paslon</strong> untuk menambahkan kandidat.
                    </div>
                @endforelse
            </div>
        @endif
    @endif

    <!-- TAB 3: DPT & TOKEN UNIK -->
    @if ($activeTab === 'dpt')
        @if (! $selectedEvent)
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-8 text-center text-xs text-neutral-500">
                Silakan buat atau pilih event pemilihan terlebih dahulu.
            </div>
        @else
            <!-- Ringkasan Partisipasi & Aksi DPT -->
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 space-y-4">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                    <div class="rounded-xl bg-neutral-50 dark:bg-neutral-800/70 p-3">
                        <div class="text-xs text-neutral-500 font-semibold">Total DPT Aktif</div>
                        <div class="text-2xl font-black text-neutral-900 dark:text-white">{{ $dptStats['total'] }}</div>
                    </div>
                    <div class="rounded-xl bg-emerald-50 dark:bg-emerald-950/30 p-3">
                        <div class="text-xs text-emerald-700 dark:text-emerald-400 font-semibold">Sudah Memilih</div>
                        <div class="text-2xl font-black text-emerald-700 dark:text-emerald-300">{{ $dptStats['voted'] }}</div>
                    </div>
                    <div class="rounded-xl bg-amber-50 dark:bg-amber-950/30 p-3">
                        <div class="text-xs text-amber-700 dark:text-amber-400 font-semibold">Belum Memilih</div>
                        <div class="text-2xl font-black text-amber-700 dark:text-amber-300">{{ $dptStats['pending'] }}</div>
                    </div>
                    <div class="rounded-xl bg-indigo-50 dark:bg-indigo-950/30 p-3">
                        <div class="text-xs text-indigo-700 dark:text-indigo-400 font-semibold">Partisipasi</div>
                        <div class="text-2xl font-black text-indigo-700 dark:text-indigo-300">{{ $dptStats['percent'] }}%</div>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <button type="button" wire:click="syncDptAndTokens" wire:loading.attr="disabled" class="px-3.5 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">
                            Tarik DPT &amp; Generate Token
                        </button>
                        <a
                            href="{{ route('evoting.panitia.kartu', ['event' => $selectedEvent->id, 'kelas_id' => $dptKelasId ?: null]) }}"
                            target="_blank"
                            class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold"
                        >
                            Cetak Kartu {{ $dptKelasId !== '' ? '(Kelas)' : '(Semua)' }}
                        </a>
                        <a
                            href="{{ route('evoting.panitia.kartu', ['event' => $selectedEvent->id, 'kelas_id' => $dptKelasId ?: null, 'only_pending' => 1]) }}"
                            target="_blank"
                            class="px-3.5 py-2 rounded-xl border border-emerald-300 dark:border-emerald-800 bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-300 text-xs font-bold"
                        >
                            Cetak Belum Memilih
                        </a>
                        <button type="button" wire:click="exportDptExcel('all')" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-bold cursor-pointer">
                            Export Token (.xlsx)
                        </button>
                        <button type="button" wire:click="exportDptExcel('pending')" class="px-3.5 py-2 rounded-xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 text-amber-800 dark:text-amber-300 text-xs font-bold cursor-pointer">
                            Export Belum Memilih
                        </button>
                        <button
                            type="button"
                            @click="if (window.Swal) { window.Swal.fire({ title: 'Reset semua token belum memilih?', text: 'Semua pemilih yang belum memilih akan mendapat token 6 karakter baru. Kartu lama tidak berlaku lagi.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Reset Massal', cancelButtonText: 'Batal', confirmButtonColor: '#d97706' }).then((r) => { if (r.isConfirmed) $wire.regenerateAllPendingTokens(); }); } else { $wire.regenerateAllPendingTokens(); }"
                            class="px-3.5 py-2 rounded-xl border border-indigo-300 dark:border-indigo-800 text-indigo-700 dark:text-indigo-300 text-xs font-bold cursor-pointer"
                        >
                            Reset Token Massal
                        </button>
                        @if (auth()->user()?->isAdmin())
                            <button
                                type="button"
                                @click="if (window.Swal) { window.Swal.fire({ title: 'Reset Suara Uji Coba?', text: 'Seluruh suara masuk dan status sudah memilih pada event ini akan DIHAPUS agar siap dipakai ulang. DPT & token tetap ada.', icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, Kosongkan Suara', cancelButtonText: 'Batal', confirmButtonColor: '#e11d48' }).then((r) => { if (r.isConfirmed) $wire.resetVotesForSimulation(); }); } else { $wire.resetVotesForSimulation(); }"
                                class="px-3.5 py-2 rounded-xl border border-rose-300 dark:border-rose-800 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs font-bold cursor-pointer"
                            >
                                Reset Uji Coba
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Filter DPT -->
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                    <input type="text" wire:model.live.debounce.300ms="dptSearch" placeholder="Cari nama, NIS, atau token..." class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                    <x-searchable-select wire:model.live="dptKelasId" placeholder="Semua Kelas / Role">
                        <option value="">Semua Kelas / Role</option>
                        @foreach ($kelasList as $kelas)
                            <option value="{{ $kelas->id }}">{{ $kelas->nama }}</option>
                        @endforeach
                    </x-searchable-select>
                    <x-searchable-select wire:model.live="dptVoteStatus" placeholder="Semua Status">
                        <option value="">Semua Status</option>
                        <option value="pending">Belum Memilih</option>
                        <option value="voted">Sudah Memilih</option>
                        <option value="disabled">Dinonaktifkan</option>
                    </x-searchable-select>
                </div>
            </div>

            @if ($kelasParticipation->isNotEmpty())
                <!-- Monitoring Partisipasi per Kelas -->
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-4 space-y-3">
                    <div class="text-xs font-bold uppercase tracking-wider text-neutral-500">Partisipasi per Kelas / Kelompok</div>
                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-5 gap-2.5">
                        @foreach ($kelasParticipation as $kp)
                            <div class="rounded-xl border border-neutral-200 dark:border-neutral-800 p-2.5 space-y-1">
                                <div class="flex items-center justify-between text-xs font-bold">
                                    <span class="truncate text-neutral-900 dark:text-white">{{ $kp['label'] }}</span>
                                    <span class="text-primary">{{ $kp['percent'] }}%</span>
                                </div>
                                <div class="w-full h-1.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                    <div class="h-full bg-primary rounded-full" style="width: {{ $kp['percent'] }}%"></div>
                                </div>
                                <div class="text-[10px] text-neutral-500">
                                    {{ $kp['voted'] }}/{{ $kp['total'] }} &bull; Belum: <strong class="text-amber-600">{{ $kp['pending'] }}</strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif

            <!-- Tabel DPT -->
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 uppercase text-[11px] border-b border-neutral-200 dark:border-neutral-800">
                            <tr>
                                <th class="px-4 py-3">Nama Pemilih</th>
                                <th class="px-4 py-3">NIS / NIP</th>
                                <th class="px-4 py-3">Kelas / Role</th>
                                <th class="px-4 py-3 text-center">Token Unik</th>
                                <th class="px-4 py-3 text-center">Status</th>
                                <th class="px-4 py-3 text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($dpts as $dpt)
                                <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-4 py-3 font-bold text-neutral-900 dark:text-white">
                                        {{ $dpt->user?->name ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-neutral-600 dark:text-neutral-300">
                                        {{ $dpt->user?->nis ?: ($dpt->user?->nomor_induk ?: '-') }}
                                    </td>
                                    <td class="px-4 py-3 text-neutral-600 dark:text-neutral-300">
                                        {{ $dpt->user?->kelas?->nama ?? strtoupper((string) $dpt->user?->role) }}
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        <span class="px-2.5 py-1 rounded-lg font-mono font-black tracking-widest text-xs {{ $dpt->is_voted ? 'bg-neutral-100 text-neutral-400 line-through' : 'bg-indigo-50 text-indigo-800 border border-indigo-200' }}">
                                            {{ $dpt->token ?: '-' }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-center">
                                        @if ($dpt->is_voted)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">
                                                Sudah Memilih
                                            </span>
                                        @elseif (! $dpt->is_eligible)
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-rose-100 text-rose-700">
                                                Nonaktif
                                            </span>
                                        @else
                                            <span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-700">
                                                Belum Memilih
                                            </span>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 text-right whitespace-nowrap space-x-1.5">
                                        @if (! $dpt->is_voted)
                                            <button type="button" wire:click="regenerateToken({{ $dpt->id }})" class="text-[11px] font-bold text-indigo-600 hover:underline cursor-pointer">
                                                Reset Token
                                            </button>
                                            <button type="button" wire:click="toggleEligible({{ $dpt->id }})" class="text-[11px] font-semibold text-neutral-600 hover:underline cursor-pointer">
                                                {{ $dpt->is_eligible ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        @else
                                            <span class="text-[11px] text-neutral-400">{{ $dpt->voted_at?->format('d/m H:i') }}</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-4 py-10 text-center text-neutral-500">
                                        Belum ada DPT. Klik <strong>Tarik DPT &amp; Generate Token Unik</strong> di atas.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($dpts && $dpts->hasPages())
                    <div class="px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
                        {{ $dpts->links() }}
                    </div>
                @endif
            </div>
        @endif
    @endif

    <!-- TAB 4: REKAP & ARSIP HASIL PEMILIHAN -->
    @if ($activeTab === 'hasil')
        @if (! $selectedEvent)
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-8 text-center text-xs text-neutral-500">
                Silakan buat atau pilih event pemilihan terlebih dahulu.
            </div>
        @else
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-4">
                    <div class="text-xs font-semibold text-neutral-500">Total DPT Aktif</div>
                    <div class="text-2xl font-black text-neutral-900 dark:text-white mt-1">{{ $dptStats['total'] }}</div>
                </div>
                <div class="bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900 rounded-2xl p-4">
                    <div class="text-xs font-semibold text-emerald-700 dark:text-emerald-400">Sudah Memilih</div>
                    <div class="text-2xl font-black text-emerald-700 dark:text-emerald-300 mt-1">{{ $dptStats['voted'] }}</div>
                </div>
                <div class="bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900 rounded-2xl p-4">
                    <div class="text-xs font-semibold text-amber-700 dark:text-amber-400">Belum Memilih</div>
                    <div class="text-2xl font-black text-amber-700 dark:text-amber-300 mt-1">{{ $dptStats['pending'] }}</div>
                </div>
                <div class="bg-indigo-50 dark:bg-indigo-950/30 border border-indigo-200 dark:border-indigo-900 rounded-2xl p-4">
                    <div class="text-xs font-semibold text-indigo-700 dark:text-indigo-400">Partisipasi</div>
                    <div class="text-2xl font-black text-indigo-700 dark:text-indigo-300 mt-1">{{ $dptStats['percent'] }}%</div>
                </div>
            </div>

            @if (! $canViewResult)
                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-8 text-center text-xs text-neutral-500">
                    Hasil perolehan suara masih dikunci selama pemilihan berlangsung. Tutup event atau aktifkan <strong>Tampilkan Hasil Live</strong> untuk melihat angka.
                </div>
            @else
                @if (! empty($isHasilTie))
                    <div class="rounded-2xl border border-amber-300 dark:border-amber-800 bg-amber-50 dark:bg-amber-950/30 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                        <div class="text-xs text-amber-900 dark:text-amber-200 space-y-0.5">
                            <div class="font-black text-sm">Terdeteksi Suara Seri (Imbang)!</div>
                            <div>
                                @foreach ($tiedKandidats as $tk)
                                    <strong>Paslon No. {{ $tk->no_urut }} ({{ $tk->displayName() }})</strong> ({{ $tk->votes_count }} suara)@if (! $loop->last), @endif
                                @endforeach
                                memperoleh suara terbanyak yang sama.
                            </div>
                        </div>
                        <button
                            type="button"
                            @click="if (window.Swal) { window.Swal.fire({ title: 'Buat Putaran Kedua?', text: 'Event putaran pertama akan ditutup sebagai arsip, lalu dibuat event baru berisi hanya {{ $tiedKandidats->count() }} paslon yang seri.', icon: 'question', showCancelButton: true, confirmButtonText: 'Ya, Buat Putaran Kedua', cancelButtonText: 'Batal', confirmButtonColor: '#d97706' }).then((r) => { if (r.isConfirmed) $wire.createRunoffEvent(); }); } else { $wire.createRunoffEvent(); }"
                            class="px-4 py-2.5 rounded-xl bg-amber-600 hover:bg-amber-700 text-white text-xs font-black cursor-pointer shrink-0 shadow-xs"
                        >
                            Buat Putaran Kedua
                        </button>
                    </div>
                @endif

                <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-5 space-y-4">
                    <div class="flex items-center justify-between">
                        <h2 class="text-sm font-black text-neutral-900 dark:text-white">Perolehan Suara — {{ $selectedEvent->judul }}</h2>
                        <span class="text-xs font-bold text-neutral-500">Total Suara Sah: <strong class="text-neutral-900 dark:text-white">{{ $totalVotes }}</strong></span>
                    </div>

                    <div class="space-y-4">
                        @foreach ($kandidats as $k)
                            @php
                                $pct = $totalVotes > 0 ? round(($k->votes_count / $totalVotes) * 100, 2) : 0;
                            @endphp
                            <div class="space-y-1.5">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="w-9 h-9 rounded-xl bg-primary text-white font-black flex items-center justify-center shrink-0">{{ $k->no_urut }}</span>
                                        <div class="min-w-0">
                                            <div class="text-sm font-bold text-neutral-900 dark:text-white truncate">{{ $k->displayName() }}</div>
                                            @if ($k->kelas_ketua)
                                                <div class="text-[11px] text-neutral-500">{{ $k->kelas_ketua }}</div>
                                            @endif
                                        </div>
                                    </div>
                                    <div class="text-right shrink-0">
                                        <span class="text-base font-black text-primary">{{ number_format($pct, 2, ',', '.') }}%</span>
                                        <span class="block text-[11px] font-semibold text-neutral-500">{{ $k->votes_count }} suara</span>
                                    </div>
                                </div>
                                <div class="w-full h-3.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-primary" style="width: {{ $pct }}%"></div>
                                </div>
                            </div>
                        @endforeach

                        @if ($selectedEvent->allow_abstain || $abstainVotes > 0)
                            @php
                                $abstainPct = $totalVotes > 0 ? round(($abstainVotes / $totalVotes) * 100, 2) : 0;
                            @endphp
                            <div class="space-y-1.5 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                                <div class="flex items-center justify-between gap-3">
                                    <div class="flex items-center gap-3">
                                        <span class="w-9 h-9 rounded-xl bg-neutral-200 dark:bg-neutral-700 text-neutral-600 dark:text-neutral-200 font-black flex items-center justify-center">&mdash;</span>
                                        <span class="text-sm font-bold text-neutral-700 dark:text-neutral-200">Kotak Kosong / Abstain</span>
                                    </div>
                                    <div class="text-right">
                                        <span class="text-base font-black text-neutral-700 dark:text-neutral-200">{{ number_format($abstainPct, 2, ',', '.') }}%</span>
                                        <span class="block text-[11px] font-semibold text-neutral-500">{{ $abstainVotes }} suara</span>
                                    </div>
                                </div>
                                <div class="w-full h-3.5 rounded-full bg-neutral-100 dark:bg-neutral-800 overflow-hidden">
                                    <div class="h-full rounded-full bg-neutral-500" style="width: {{ $abstainPct }}%"></div>
                                </div>
                            </div>
                        @endif
                    </div>
                </div>
            @endif
        @endif
    @endif

    <!-- TAB 5: TAMPILAN BILIK SUARA -->
    @if ($activeTab === 'tampilan')
        <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-6 space-y-5 shadow-xs max-w-3xl">
            <div class="space-y-1">
                <h2 class="text-sm font-black text-neutral-900 dark:text-white">Gambar Ilustrasi Halaman Masuk Bilik (`/evoting`)</h2>
                <p class="text-xs text-neutral-500 dark:text-neutral-400">
                    Gambar otomatis dikonversi ke format <strong>WebP</strong> agar ringan saat diakses banyak siswa. Disarankan rasio landscape (mis. 4:3 atau 16:10, maks. 4 MB).
                </p>
            </div>

            <div class="rounded-2xl overflow-hidden border border-neutral-200 dark:border-neutral-800 bg-neutral-100 dark:bg-neutral-800 aspect-[4/3] max-h-[380px]">
                @if ($bilik_image)
                    <img src="{{ $bilik_image->temporaryUrl() }}" alt="Preview Gambar Baru" class="w-full h-full object-cover object-center">
                @elseif ($current_bilik_image)
                    <img src="{{ asset('storage/' . $current_bilik_image) }}" alt="Gambar Bilik Saat Ini" class="w-full h-full object-cover object-center">
                @else
                    <img src="{{ asset('images/pemilos-bilik.jpg') }}" alt="Gambar Bilik Default" class="w-full h-full object-cover object-center">
                @endif
            </div>

            <form wire:submit.prevent="saveBilikImage" class="space-y-4">
                <div>
                    <label for="bilik_image" class="block text-xs font-bold text-neutral-700 dark:text-neutral-300 mb-1.5">
                        Pilih Gambar Baru (JPG / PNG / WebP)
                    </label>
                    <input
                        type="file"
                        id="bilik_image"
                        wire:model="bilik_image"
                        accept="image/jpeg,image/png,image/webp"
                        class="w-full text-xs text-neutral-500 file:mr-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-bold file:bg-primary file:text-white hover:file:bg-primary-700 file:cursor-pointer cursor-pointer"
                    />
                    @error('bilik_image') <p class="text-xs text-rose-600 mt-1 font-medium">{{ $message }}</p> @enderror
                </div>

                <div class="flex flex-wrap items-center justify-between gap-2 pt-3 border-t border-neutral-100 dark:border-neutral-800">
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            class="px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer shadow-xs"
                        >
                            Simpan Gambar Bilik
                        </button>
                        <a href="{{ route('evoting.index') }}" target="_blank" class="px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-semibold text-neutral-700 dark:text-neutral-200 hover:bg-neutral-50 dark:hover:bg-neutral-800">
                            Lihat `/evoting`
                        </a>
                    </div>

                    @if ($current_bilik_image)
                        <button
                            type="button"
                            wire:click="resetBilikImage"
                            class="px-4 py-2.5 rounded-xl border border-rose-200 dark:border-rose-900 bg-rose-50 dark:bg-rose-950/30 text-rose-700 dark:text-rose-300 text-xs font-bold cursor-pointer"
                        >
                            Kembalikan Default
                        </button>
                    @endif
                </div>
            </form>
        </div>
    @endif

    <!-- TAB 6: LOG AKTIVITAS PANITIA (AUDIT LOG PEMILOS) -->
    @if ($activeTab === 'audit')
        <div class="space-y-4">
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
                <input
                    type="text"
                    wire:model.live.debounce.300ms="auditSearch"
                    placeholder="Cari nama pelaku atau deskripsi aktivitas..."
                    class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"
                />
                <x-searchable-select wire:model.live="auditAction" placeholder="Semua Jenis Aksi">
                    <option value="">Semua Jenis Aksi</option>
                    @foreach ($auditActions as $act)
                        <option value="{{ $act }}">{{ $act }}</option>
                    @endforeach
                </x-searchable-select>
            </div>

            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70 text-neutral-600 dark:text-neutral-300 uppercase text-[11px] border-b border-neutral-200 dark:border-neutral-800">
                            <tr>
                                <th class="px-4 py-3 whitespace-nowrap">Waktu</th>
                                <th class="px-4 py-3 whitespace-nowrap">Pelaku</th>
                                <th class="px-4 py-3 whitespace-nowrap">Aksi</th>
                                <th class="px-4 py-3">Deskripsi</th>
                                <th class="px-4 py-3 whitespace-nowrap">IP</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($auditLogs as $log)
                                <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                    <td class="px-4 py-3 font-mono text-[11px] text-neutral-500 whitespace-nowrap">
                                        {{ $log->created_at?->format('d/m/Y H:i:s') ?? '-' }}
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <div class="font-bold text-neutral-900 dark:text-white">{{ $log->user?->name ?? 'Sistem' }}</div>
                                        @if ($log->user)
                                            <div class="text-[10px] uppercase text-neutral-500">{{ $log->user->role }}</div>
                                        @endif
                                    </td>
                                    <td class="px-4 py-3 whitespace-nowrap">
                                        <span class="px-2 py-0.5 rounded-md bg-neutral-100 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 font-mono text-[10px] font-bold text-neutral-700 dark:text-neutral-200">
                                            {{ $log->action }}
                                        </span>
                                    </td>
                                    <td class="px-4 py-3 text-neutral-700 dark:text-neutral-200">
                                        {{ $log->description }}
                                    </td>
                                    <td class="px-4 py-3 font-mono text-[11px] text-neutral-500 whitespace-nowrap">
                                        {{ $log->ip_address ?: '-' }}
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-4 py-10 text-center text-neutral-500">
                                        Belum ada riwayat aktivitas panitia Pemilos.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
                @if ($auditLogs && $auditLogs->hasPages())
                    <div class="px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
                        {{ $auditLogs->links() }}
                    </div>
                @endif
            </div>
        </div>
    @endif

    <!-- MODAL EVENT PEMILOS -->
    @if ($isEventModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-xl bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-2xl p-6 max-h-[90vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <h2 class="text-base font-black text-neutral-900 dark:text-white">
                        {{ $editingEventId ? 'Edit Event Pemilos' : 'Buat Event Pemilos Baru' }}
                    </h2>
                    <button type="button" wire:click="$set('isEventModalOpen', false)" class="text-neutral-400 hover:text-neutral-600 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit.prevent="saveEvent" class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Judul Pemilihan <span class="text-rose-500">*</span></label>
                        <input type="text" wire:model="event_judul" placeholder="Contoh: Pemilos OSIS Periode 2026/2027" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        @error('event_judul') <p class="text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tahun Pelajaran</label>
                            <input type="text" wire:model="event_tahun_pelajaran" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Status</label>
                            <x-searchable-select wire:model="event_status" placeholder="Pilih Status">
                                @foreach ($statusOptions as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Waktu Mulai</label>
                            <input type="datetime-local" wire:model="event_waktu_mulai" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Waktu Selesai</label>
                            <input type="datetime-local" wire:model="event_waktu_selesai" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @error('event_waktu_selesai') <p class="text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Target Pemilih</label>
                            <x-searchable-select wire:model="event_target_pemilih" placeholder="Pilih Target Pemilih">
                                @foreach ($targetOptions as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Mode Login Pemilih</label>
                            <x-searchable-select wire:model="event_login_mode" placeholder="Pilih Mode Login">
                                @foreach ($loginModeOptions as $val => $label)
                                    <option value="{{ $val }}">{{ $label }}</option>
                                @endforeach
                            </x-searchable-select>
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Deskripsi Singkat</label>
                        <textarea wire:model="event_deskripsi" rows="2" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/70 border border-neutral-200 dark:border-neutral-700 cursor-pointer">
                        <input type="checkbox" wire:model="event_tampilkan_hasil_live" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary">
                        <span>
                            <span class="font-bold text-neutral-900 dark:text-white block">Tampilkan Hasil Quick Count Secara Live</span>
                            <span class="text-[11px] text-neutral-500">Matikan jika hasil ingin dikunci dulu sampai waktu pemilihan resmi ditutup.</span>
                        </span>
                    </label>

                    <label class="flex items-start gap-2.5 p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800/70 border border-neutral-200 dark:border-neutral-700 cursor-pointer">
                        <input type="checkbox" wire:model="event_allow_abstain" class="mt-0.5 rounded border-neutral-300 text-primary focus:ring-primary">
                        <span>
                            <span class="font-bold text-neutral-900 dark:text-white block">Izinkan Pilihan Kotak Kosong / Abstain</span>
                            <span class="text-[11px] text-neutral-500">Aktifkan jika ada calon tunggal atau sekolah mengizinkan suara kosong.</span>
                        </span>
                    </label>

                    <div class="flex justify-end gap-2 pt-3 border-t border-neutral-100 dark:border-neutral-800">
                        <button type="button" wire:click="$set('isEventModalOpen', false)" class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-primary text-white font-bold cursor-pointer">Simpan Event</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- MODAL KANDIDAT / PASLON -->
    @if ($isKandidatModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4">
            <div class="w-full max-w-2xl bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-2xl p-6 max-h-[90vh] overflow-y-auto space-y-4">
                <div class="flex items-center justify-between border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <h2 class="text-base font-black text-neutral-900 dark:text-white">
                        {{ $editingKandidatId ? 'Edit Paslon / Kandidat' : 'Tambah Paslon Baru' }}
                    </h2>
                    <button type="button" wire:click="$set('isKandidatModalOpen', false)" class="text-neutral-400 hover:text-neutral-600 text-xl leading-none cursor-pointer">&times;</button>
                </div>

                <form wire:submit.prevent="saveKandidat" class="space-y-3 text-xs">
                    <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">No. Urut <span class="text-rose-500">*</span></label>
                            <input type="number" wire:model="kandidat_no_urut" min="1" max="99" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 font-bold text-center">
                            @error('kandidat_no_urut') <p class="text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                        </div>
                        <div class="sm:col-span-3">
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Tagline / Slogan (Opsional)</label>
                            <input type="text" wire:model="kandidat_tagline" placeholder="Contoh: Bersama Membangun OSIS Inovatif" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama Calon Ketua <span class="text-rose-500">*</span></label>
                            <input type="text" wire:model="kandidat_nama_ketua" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            @error('kandidat_nama_ketua') <p class="text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kelas Calon Ketua</label>
                            <input type="text" wire:model="kandidat_kelas_ketua" placeholder="Contoh: XI MIPA 1" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Nama Calon Wakil (Opsional)</label>
                            <input type="text" wire:model="kandidat_nama_wakil" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Kelas Calon Wakil</label>
                            <input type="text" wire:model="kandidat_kelas_wakil" placeholder="Contoh: X IPS 2" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        </div>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Foto Paslon (otomatis dikonversi WebP)</label>
                        <div class="flex items-center gap-3">
                            @if ($kandidat_foto)
                                <img src="{{ $kandidat_foto->temporaryUrl() }}" alt="Preview" class="w-20 h-16 object-cover rounded-xl border border-primary">
                            @elseif ($kandidat_current_foto)
                                <img src="{{ asset('storage/' . $kandidat_current_foto) }}" alt="Foto saat ini" class="w-20 h-16 object-cover rounded-xl border border-neutral-300">
                            @endif
                            <input type="file" wire:model="kandidat_foto" accept="image/jpeg,image/png,image/webp" class="flex-1 text-xs file:mr-3 file:py-1.5 file:px-3 file:rounded-lg file:border-0 file:bg-primary file:text-white file:font-bold">
                        </div>
                        @error('kandidat_foto') <p class="text-rose-600 mt-0.5">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Visi</label>
                        <textarea wire:model="kandidat_visi" rows="2" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Misi (1 baris = 1 poin)</label>
                        <textarea wire:model="kandidat_misi" rows="4" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>

                    <div class="flex justify-end gap-2 pt-3 border-t border-neutral-100 dark:border-neutral-800">
                        <button type="button" wire:click="$set('isKandidatModalOpen', false)" class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button type="submit" class="px-5 py-2 rounded-xl bg-primary text-white font-bold cursor-pointer">Simpan Paslon</button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <!-- Modal Import Backup JSON Pemilos -->
    @if ($isImportBackupModalOpen)
        <div class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-xs">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-2xl w-full max-w-lg overflow-hidden">
                <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex items-center justify-between">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900 dark:text-white">Import Backup Pemilos (.json)</h3>
                        <p class="text-xs text-neutral-500 mt-0.5">Membuat event baru dari file backup Server Dinas (tidak menimpa event yang ada).</p>
                    </div>
                    <button type="button" wire:click="closeImportBackupModal" class="p-1.5 rounded-lg text-neutral-400 hover:text-neutral-700 hover:bg-neutral-100 cursor-pointer">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                    </button>
                </div>

                <form wire:submit.prevent="importBackupJson" class="p-5 space-y-4 text-xs">
                    <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-800 text-emerald-900 dark:text-emerald-200 space-y-1">
                        <p class="font-bold">Jaminan Kerahasiaan (LUBERJURDIL)</p>
                        <p>Data suara disimpan sebagai agregat anonim per paslon tanpa <code>user_id</code> maupun urutan waktu memilih. DPT dicocokkan otomatis lewat <code>NISN &rarr; NIS &rarr; No. Peserta</code>.</p>
                    </div>

                    <div>
                        <label class="block font-semibold text-neutral-700 dark:text-neutral-300 mb-1">Pilih File Backup (.json)</label>
                        <input
                            type="file"
                            wire:model="backupJsonFile"
                            accept=".json,application/json"
                            class="block w-full text-xs text-neutral-600 dark:text-neutral-300 file:mr-3 file:py-2 file:px-3 file:rounded-lg file:border-0 file:text-xs file:font-semibold file:bg-neutral-900 file:text-white border border-neutral-300 dark:border-neutral-700 rounded-xl bg-white dark:bg-neutral-800 cursor-pointer"
                        >
                        @error('backupJsonFile')
                            <p class="text-rose-600 font-semibold mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="flex justify-end gap-2 pt-2 border-t border-neutral-100 dark:border-neutral-800">
                        <button type="button" wire:click="closeImportBackupModal" class="px-4 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 font-semibold cursor-pointer">Batal</button>
                        <button
                            type="submit"
                            wire:loading.attr="disabled"
                            wire:target="importBackupJson,backupJsonFile"
                            class="px-5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white font-bold cursor-pointer disabled:opacity-50"
                        >
                            <span wire:loading.remove wire:target="importBackupJson">Import Backup</span>
                            <span wire:loading wire:target="importBackupJson">Mengimpor...</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
