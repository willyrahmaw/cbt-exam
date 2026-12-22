<div class="space-y-6">
    <!-- Header Halaman (Hidden saat cetak) -->
    <div class="no-print bg-white dark:bg-neutral-900 p-6 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm flex flex-col md:flex-row md:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white tracking-tight">Agenda Guru &amp; Pelaksanaan Harian</h1>
            <p class="text-sm text-neutral-500 mt-1">Catat pelaksanaan mengajar harian sesuai format agenda resmi sekolah (F4 Landscape) dan cetak kapan saja.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2 shrink-0">
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-white dark:bg-neutral-800 border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-50 text-neutral-700 dark:text-neutral-200 text-xs font-semibold cursor-pointer transition shadow-xs"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Agenda (F4)</span>
            </button>
            @if (auth()->user()?->canModule('agenda_harian', 'create'))
                <button
                    type="button"
                    wire:click="openCreateModal"
                    class="inline-flex items-center gap-1.5 px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer transition shadow-xs"
                >
                    <span>+ Tambah Agenda</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Filter Bar (Hidden saat cetak) -->
    <div class="no-print bg-white dark:bg-neutral-900 p-4 rounded-xl border border-neutral-200 dark:border-neutral-800 shadow-sm grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-3 items-end">
        <div class="sm:col-span-2 lg:col-span-4">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Cari Agenda / Materi</label>
            <input type="text" wire:model.live.debounce.300ms="search" placeholder="Cari agenda, materi, evaluasi..." class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Bulan</label>
            <input type="month" wire:model.live="filterBulan" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
        </div>
        <div class="lg:col-span-2">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Kelas</label>
            <select wire:model.live="filterKelasId" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Kelas</option>
                @foreach ($kelasList as $k)
                    <option value="{{ $k->id }}">{{ $k->nama }}</option>
                @endforeach
            </select>
        </div>
        <div class="lg:col-span-3">
            <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Mata Pelajaran</label>
            <select wire:model.live="filterMapelId" class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapelList as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }}</option>
                @endforeach
            </select>
        </div>
        @if ($search !== '' || $filterKelasId || $filterMapelId)
            <div class="lg:col-span-1">
                <button type="button" wire:click="resetFilters" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 hover:bg-neutral-100 text-xs font-semibold cursor-pointer">Reset</button>
            </div>
        @endif
    </div>

    <!-- Lembar Agenda Resmi (Persis Format Screenshot Sekolah, Kertas Putih) -->
    <div class="agenda-sheet bg-white text-neutral-900 rounded-xl border border-neutral-300 shadow-sm overflow-hidden" style="padding: 18px 20px;">
        <div style="text-align: center; font-weight: 700; font-size: 11.5pt; line-height: 1.35; text-transform: uppercase; color: #0f172a; margin-bottom: 14px;">
            <div>AGENDA GURU DAN PELAKSANAAN HARIAN</div>
            <div>{{ $schoolMeta['name'] }}</div>
            <div>SEMESTER {{ strtoupper($schoolMeta['semester']) }} TAHUN PELAJARAN {{ $schoolMeta['academic_year'] }}</div>
        </div>

        <div style="font-size: 9pt; font-weight: 700; color: #0f172a; margin-bottom: 6px; text-transform: uppercase;">
            MATA PELAJARAN : {{ $selectedMapel ? strtoupper($selectedMapel->nama) : '................................................................' }}
        </div>

        <div class="overflow-x-auto">
            <table class="agenda-table" style="width: 100%; border-collapse: collapse; table-layout: fixed; font-size: 8pt; color: #0f172a;">
                <colgroup>
                    <col style="width: 8%;">
                    <col style="width: 8%;">
                    <col style="width: 5.5%;">
                    <col style="width: 7.5%;">
                    <col style="width: 21%;">
                    <col style="width: 16%;">
                    <col style="width: 12%;">
                    <col style="width: 9%;">
                    <col style="width: 8%;">
                    <col class="no-print" style="width: 5%;">
                </colgroup>
                <thead>
                    <tr>
                        <th class="agenda-th">AGENDA</th>
                        <th class="agenda-th">HARI/<br>TANGGAL</th>
                        <th class="agenda-th">KELAS</th>
                        <th class="agenda-th">JAM KE/<br>WAKTU</th>
                        <th class="agenda-th">MATERI PELAJARAN DAN KEGIATAN<br>MENGAJAR</th>
                        <th class="agenda-th">KEGIATAN BELAJAR</th>
                        <th class="agenda-th">ALAT DAN<br>SUMBER BELAJAR</th>
                        <th class="agenda-th">EVALUASI</th>
                        <th class="agenda-th">KET</th>
                        <th class="no-print agenda-th">AKSI</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($agendas as $ag)
                        @php
                            $absenSummary = null;
                            if ($ag->absensiSesi && $ag->absensiSesi->details->isNotEmpty()) {
                                $d = $ag->absensiSesi->details;
                                $absenSummary = 'H:'.$d->where('status', 'H')->count().' S:'.$d->where('status', 'S')->count().' I:'.$d->where('status', 'I')->count().' A:'.$d->where('status', 'A')->count();
                            }
                        @endphp
                        <tr style="vertical-align: top;">
                            <td class="agenda-td" style="white-space: pre-line;">{{ $ag->agenda ?: '' }}</td>
                            <td class="agenda-td" style="text-align: center;">
                                <div style="font-weight: 600;">{{ $ag->tanggal->translatedFormat('l') }}</div>
                                <div>{{ $ag->tanggal->format('d/m/Y') }}</div>
                            </td>
                            <td class="agenda-td" style="text-align: center; font-weight: 700;">{{ $ag->kelas->nama ?? '-' }}</td>
                            <td class="agenda-td" style="text-align: center;">{{ $ag->jam_ke_waktu ?: '' }}</td>
                            <td class="agenda-td" style="white-space: pre-line;">{{ $ag->materi_dan_kegiatan_mengajar }}</td>
                            <td class="agenda-td" style="white-space: pre-line;">{{ $ag->kegiatan_belajar ?: '' }}</td>
                            <td class="agenda-td" style="white-space: pre-line;">{{ $ag->alat_dan_sumber_belajar ?: '' }}</td>
                            <td class="agenda-td" style="white-space: pre-line;">{{ $ag->evaluasi ?: '' }}</td>
                            <td class="agenda-td" style="white-space: pre-line; text-align: center;">
                                @if ($ag->ket)
                                    <div>{{ $ag->ket }}</div>
                                @endif
                                @if ($absenSummary)
                                    <div style="font-size: 7pt; font-weight: 700; color: #047857; margin-top: 2px;">{{ $absenSummary }}</div>
                                @endif
                            </td>
                            <td class="no-print agenda-td" style="text-align: center;">
                                <div style="display: flex; flex-direction: column; gap: 3px; align-items: center;">
                                    @if (auth()->user()?->canModule('agenda_harian', 'update'))
                                        <button type="button" wire:click="openEditModal({{ $ag->id }})" class="px-1.5 py-0.5 rounded bg-neutral-100 hover:bg-neutral-200 text-neutral-700 font-semibold cursor-pointer" style="font-size: 9px;">Edit</button>
                                    @endif
                                    @if (auth()->user()?->canModule('agenda_harian', 'delete'))
                                        <button type="button" wire:click="delete({{ $ag->id }})" wire:confirm="Hapus catatan agenda ini?" class="px-1.5 py-0.5 rounded bg-rose-50 hover:bg-rose-100 text-rose-700 font-semibold cursor-pointer" style="font-size: 9px;">Hapus</button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="10" class="agenda-td" style="text-align: center; padding: 28px; color: #94a3b8;">
                                Belum ada catatan agenda harian pada bulan ini. Klik <strong>+ Tambah Agenda</strong> untuk mulai mengisi.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Blok Tanda Tangan -->
        <table class="agenda-sig" style="width: 100%; border-collapse: collapse; table-layout: fixed; margin-top: 18px; font-size: 8.5pt; color: #0f172a;">
            <colgroup>
                <col style="width: 6%;">
                <col style="width: 32%;">
                <col style="width: 34%;">
                <col style="width: 28%;">
            </colgroup>
            <tr>
                <td></td>
                <td style="vertical-align: top; line-height: 1.35;">
                    <div>Mengetahui,</div>
                    <div>Kepala Sekolah</div>
                </td>
                <td></td>
                <td style="vertical-align: top; line-height: 1.35; white-space: nowrap;">
                    <div>{{ now()->translatedFormat('d F Y') }}</div>
                    <div>Guru Mata Pelajaran</div>
                </td>
            </tr>
            <tr>
                <td style="height: 44px;"></td>
                <td style="height: 44px;"></td>
                <td style="height: 44px;"></td>
                <td style="height: 44px;"></td>
            </tr>
            <tr>
                <td></td>
                <td style="vertical-align: bottom; line-height: 1.3;">
                    <div style="font-weight: 700; text-decoration: underline;">{{ $schoolMeta['headmaster_name'] ?: '______________________' }}</div>
                    <div>NIP. {{ $schoolMeta['headmaster_nip'] ?: '-' }}</div>
                </td>
                <td></td>
                <td style="vertical-align: bottom; line-height: 1.3; white-space: nowrap;">
                    <div style="font-weight: 700; text-decoration: underline;">{{ auth()->user()->name }}</div>
                    <div>NIP. {{ auth()->user()->nomor_induk ?: '-' }}</div>
                </td>
            </tr>
        </table>
    </div>

    <!-- Modal Tambah / Edit Agenda -->
    @if ($isModalOpen)
        <div class="no-print fixed inset-0 z-50 overflow-y-auto bg-neutral-900/60 flex items-center justify-center p-4">
            <div class="bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-xl shadow-xl max-w-2xl w-full p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-200 dark:border-neutral-800">
                    <h3 class="text-base font-bold text-neutral-900 dark:text-white">
                        {{ $editingId ? 'Edit Agenda Harian' : 'Tambah Agenda Harian Baru' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-neutral-400 hover:text-neutral-600 cursor-pointer text-xl leading-none">&times;</button>
                </div>

                @if (!empty($selectedHoliday))
                    <div class="p-2.5 rounded-lg bg-rose-50 border border-rose-300 text-rose-900 text-xs flex items-center gap-2">
                        <span class="px-1.5 py-0.5 rounded bg-rose-600 text-white font-bold uppercase text-[10px]">Libur</span>
                        <span>Tanggal ini adalah <strong>Libur Nasional: {{ $selectedHoliday }}</strong>.</span>
                    </div>
                @endif

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Agenda</label>
                        <input type="text" wire:model="agenda" placeholder="Mis. Pertemuan ke-1 / KBM" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Hari / Tanggal <span class="text-danger">*</span></label>
                        <input type="date" wire:model.live="tanggal" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                        @error('tanggal') <p class="text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Kelas <span class="text-danger">*</span></label>
                        <select wire:model="kelas_id" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            <option value="">-- Pilih Kelas --</option>
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </select>
                        @error('kelas_id') <p class="text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Jam Ke / Waktu</label>
                        <input type="text" wire:model="jam_ke_waktu" placeholder="Mis. 1-2 (07.00-08.20)" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                    </div>
                    <div class="sm:col-span-2">
                        <label class="block font-semibold text-neutral-700 mb-1">Mata Pelajaran <span class="text-danger">*</span></label>
                        <select wire:model="mata_pelajaran_id" class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800">
                            <option value="">-- Pilih Mapel --</option>
                            @foreach ($mapelList as $m)
                                <option value="{{ $m->id }}">{{ $m->nama }}</option>
                            @endforeach
                        </select>
                        @error('mata_pelajaran_id') <p class="text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                </div>

                <div class="space-y-3 text-xs">
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Materi Pelajaran dan Kegiatan Mengajar <span class="text-danger">*</span></label>
                        <textarea rows="2" wire:model="materi_dan_kegiatan_mengajar" placeholder="Tuliskan materi pokok dan uraian singkat kegiatan mengajar..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        @error('materi_dan_kegiatan_mengajar') <p class="text-danger mt-1">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="block font-semibold text-neutral-700 mb-1">Kegiatan Belajar</label>
                        <textarea rows="2" wire:model="kegiatan_belajar" placeholder="Aktivitas belajar siswa (diskusi, praktikum, latihan soal)..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block font-semibold text-neutral-700 mb-1">Alat dan Sumber Belajar</label>
                            <textarea rows="2" wire:model="alat_dan_sumber_belajar" placeholder="Buku paket, LKPD..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 mb-1">Evaluasi</label>
                            <textarea rows="2" wire:model="evaluasi" placeholder="Ketercapaian / tindak lanjut..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        </div>
                        <div>
                            <label class="block font-semibold text-neutral-700 mb-1">Ket</label>
                            <textarea rows="2" wire:model="ket" placeholder="Keterangan tambahan..." class="w-full px-3 py-2 rounded-lg border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800"></textarea>
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-neutral-200 dark:border-neutral-800">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-lg border border-neutral-300 text-xs font-semibold text-neutral-700 cursor-pointer">Batal</button>
                    <button type="button" wire:click="save" class="px-4 py-2 rounded-lg bg-primary hover:bg-primary-700 text-white text-xs font-bold cursor-pointer">Simpan Agenda</button>
                </div>
            </div>
        </div>
    @endif

    <style>
        .agenda-th {
            border: 1px solid #0f172a;
            padding: 5px 4px;
            text-align: center;
            vertical-align: middle;
            font-weight: 700;
            font-size: 7.5pt;
            line-height: 1.2;
            background-color: #f8fafc;
        }
        .agenda-td {
            border: 1px solid #0f172a;
            padding: 4px 5px;
            vertical-align: top;
            line-height: 1.25;
            word-wrap: break-word;
        }
        @media print {
            @page { size: 330mm 215mm; margin: 8mm; }
            .no-print { display: none !important; }
            .agenda-sheet {
                border: none !important;
                box-shadow: none !important;
                border-radius: 0 !important;
                padding: 0 !important;
            }
            .agenda-table thead { display: table-header-group; }
            .agenda-table tr { page-break-inside: avoid; break-inside: avoid; }
            .agenda-sig { page-break-inside: avoid; break-inside: avoid; }
            .agenda-th,
            .agenda-td {
                border: 1px solid #0f172a !important;
                -webkit-print-color-adjust: exact;
                print-color-adjust: exact;
            }
        }
    </style>
</div>
