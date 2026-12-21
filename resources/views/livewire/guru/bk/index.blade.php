<div class="space-y-6">
    <style>
        .bk-print-only {
            display: none;
        }
        @media print {
            @page {
                size: 330mm 215mm;
                margin: 10mm 12mm;
            }
            .bk-print-only {
                display: block !important;
            }
            .bk-print-table {
                width: 100% !important;
                border-collapse: collapse !important;
                font-size: 8.5pt !important;
                color: #0f172a !important;
            }
            .bk-print-table thead {
                display: table-header-group;
            }
            .bk-print-table tr {
                break-inside: avoid;
                page-break-inside: avoid;
            }
            .bk-print-table th,
            .bk-print-table td {
                border: 1px solid #334155 !important;
                padding: 5px 6px !important;
                vertical-align: top !important;
            }
            .bk-print-table th {
                background-color: #e2e8f0 !important;
                color: #0f172a !important;
                font-weight: 700 !important;
                text-transform: uppercase !important;
                font-size: 7.5pt !important;
                letter-spacing: 0.03em !important;
                print-color-adjust: exact;
                -webkit-print-color-adjust: exact;
            }
        }
    </style>

    <div class="no-print flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Bimbingan Konseling (BK)</h1>
            <p class="text-sm text-neutral-500 mt-0.5">Catat layanan konseling siswa, tindak lanjut, dan status pemantauan.</p>
        </div>
        <div class="flex items-center gap-2">
            <button
                type="button"
                onclick="window.print()"
                class="inline-flex items-center gap-1.5 px-4 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-900 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-neutral-700 dark:text-neutral-200 text-sm font-semibold cursor-pointer"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>
                </svg>
                <span>Cetak Rekap (F4)</span>
            </button>
            <button
                type="button"
                wire:click="openCreate"
                class="px-4 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-semibold shadow-sm cursor-pointer"
            >
                + Tambah Catatan BK
            </button>
        </div>
    </div>

    <!-- DOKUMEN CETAK RESMI REKAP BK (F4 LANDSCAPE) -->
    <div class="bk-print-only text-neutral-900 space-y-3">
        @include('print._kop-surat')

        <div class="text-center pt-1 pb-2">
            <h2 class="text-[13pt] font-black uppercase tracking-wide underline">REKAPITULASI LAYANAN BIMBINGAN DAN KONSELING (BK)</h2>
            <p class="text-[9.5pt] mt-0.5">
                Tahun Pelajaran {{ \App\Models\CbtSetting::get('academic_year', '2026/2027') }}
                &bull; Semester {{ \App\Models\CbtSetting::get('semester', 'Ganjil') }}
            </p>
        </div>

        <div class="grid grid-cols-2 gap-x-8 gap-y-1 text-[9pt] pb-2 border-b border-neutral-400">
            <div class="space-y-0.5">
                <div class="flex"><span class="w-32 font-semibold">Kelas</span><span>: {{ $selectedKelasName }}</span></div>
                <div class="flex"><span class="w-32 font-semibold">Kategori</span><span>: {{ $selectedKategoriLabel }}</span></div>
            </div>
            <div class="space-y-0.5">
                <div class="flex"><span class="w-32 font-semibold">Status</span><span>: {{ $selectedStatusLabel }}</span></div>
                <div class="flex"><span class="w-32 font-semibold">Tanggal Cetak</span><span>: {{ now()->translatedFormat('d F Y') }}</span></div>
            </div>
        </div>

        <div class="grid grid-cols-4 gap-2 text-center text-[8.5pt]">
            <div class="border border-neutral-400 rounded py-1.5 bg-neutral-50">
                <div class="text-neutral-600 uppercase text-[7.5pt] font-semibold">Total Layanan</div>
                <div class="text-[11pt] font-black">{{ $summaryStats['total'] }}</div>
            </div>
            <div class="border border-neutral-400 rounded py-1.5 bg-neutral-50">
                <div class="text-neutral-600 uppercase text-[7.5pt] font-semibold">Dalam Proses</div>
                <div class="text-[11pt] font-black">{{ $summaryStats['proses'] }}</div>
            </div>
            <div class="border border-neutral-400 rounded py-1.5 bg-neutral-50">
                <div class="text-neutral-600 uppercase text-[7.5pt] font-semibold">Perlu Dipantau</div>
                <div class="text-[11pt] font-black">{{ $summaryStats['pantau'] }}</div>
            </div>
            <div class="border border-neutral-400 rounded py-1.5 bg-neutral-50">
                <div class="text-neutral-600 uppercase text-[7.5pt] font-semibold">Selesai</div>
                <div class="text-[11pt] font-black">{{ $summaryStats['selesai'] }}</div>
            </div>
        </div>

        <table class="bk-print-table">
            <thead>
                <tr>
                    <th style="width: 30px; text-align: center;">No</th>
                    <th style="width: 78px; text-align: center;">Tanggal</th>
                    <th style="width: 155px; text-align: left;">Nama Siswa / NIS</th>
                    <th style="width: 72px; text-align: center;">Kelas</th>
                    <th style="width: 110px; text-align: left;">Jenis Layanan</th>
                    <th style="width: 82px; text-align: center;">Kategori</th>
                    <th style="text-align: left;">Permasalahan / Uraian</th>
                    <th style="width: 200px; text-align: left;">Tindak Lanjut</th>
                    <th style="width: 80px; text-align: center;">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($printRecords as $idx => $pItem)
                    <tr>
                        <td style="text-align: center;">{{ $idx + 1 }}</td>
                        <td style="text-align: center; white-space: nowrap;">{{ $pItem->tanggal?->translatedFormat('d/m/Y') }}</td>
                        <td>
                            <div style="font-weight: 700;">{{ $pItem->siswa?->name ?? '-' }}</div>
                            <div style="font-size: 7.5pt; color: #475569;">NIS: {{ $pItem->siswa?->nomor_induk ?: '-' }}</div>
                        </td>
                        <td style="text-align: center;">{{ $pItem->kelas?->nama ?? '-' }}</td>
                        <td>{{ $jenisOptions[$pItem->jenis_layanan] ?? $pItem->jenis_layanan }}</td>
                        <td style="text-align: center;">{{ $kategoriOptions[$pItem->kategori] ?? $pItem->kategori }}</td>
                        <td style="white-space: pre-line;">{{ $pItem->permasalahan }}</td>
                        <td style="white-space: pre-line;">{{ $pItem->tindak_lanjut ?: '-' }}</td>
                        <td style="text-align: center; font-weight: 700;">{{ $statusOptions[$pItem->status] ?? $pItem->status }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" style="text-align: center; padding: 16px;">Belum ada catatan bimbingan konseling.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @php
            $bkTempat = \App\Models\CbtSetting::get('school_kabupaten') ?: '';
            $bkDateLine = ($bkTempat !== '' ? $bkTempat.', ' : '').now()->translatedFormat('d F Y');
        @endphp
        <div class="flex justify-end pt-6 mt-4 text-[9.5pt] break-inside-avoid">
            <div class="text-center" style="width: 240px;">
                <div>{{ $bkDateLine }}</div>
                <div class="font-semibold">Guru BK / Konselor</div>
                <div class="h-16"></div>
                <div class="font-bold underline">{{ auth()->user()?->name ?? 'Guru BK' }}</div>
                <div>NIP. {{ auth()->user()?->nomor_induk ?: '-' }}</div>
            </div>
        </div>
    </div>

    <!-- Filter -->
    <div class="no-print bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3">
        <input
            type="text"
            wire:model.live.debounce.300ms="search"
            placeholder="Cari nama siswa / permasalahan..."
            class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
        />
        <x-searchable-select wire:model.live="filterKelasId" placeholder="Semua Kelas">
            <option value="">Semua Kelas</option>
            @foreach ($kelasList as $k)
                <option value="{{ $k->id }}">{{ $k->nama }}</option>
            @endforeach
        </x-searchable-select>
        <x-searchable-select wire:model.live="filterKategori" placeholder="Semua Kategori">
            <option value="">Semua Kategori</option>
            @foreach ($kategoriOptions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </x-searchable-select>
        <x-searchable-select wire:model.live="filterStatus" placeholder="Semua Status">
            <option value="">Semua Status</option>
            @foreach ($statusOptions as $key => $label)
                <option value="{{ $key }}">{{ $label }}</option>
            @endforeach
        </x-searchable-select>
        <input
            type="date"
            wire:model.live="filterDari"
            title="Dari Tanggal"
            class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
        />
        <input
            type="date"
            wire:model.live="filterSampai"
            title="Sampai Tanggal"
            class="px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"
        />
    </div>

    @if ($highAlpaAlerts->isNotEmpty())
        <div class="no-print rounded-2xl border border-rose-200 dark:border-rose-900 bg-rose-50/70 dark:bg-rose-950/25 p-4 space-y-2.5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-xs font-bold uppercase tracking-wider text-rose-800 dark:text-rose-300">
                    Peringatan Otomatis: Siswa Sering Alpa (A &ge; 3) dari Absen Piket
                </h3>
                <span class="px-2 py-0.5 rounded-full bg-rose-600 text-white text-[11px] font-bold">{{ $highAlpaAlerts->count() }} siswa</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach ($highAlpaAlerts as $alert)
                    @if ($alert->siswa)
                        <div wire:key="alpa-alert-{{ $alert->siswa_id }}" class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-white dark:bg-neutral-900 border border-rose-200/80 dark:border-rose-900/60">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-neutral-900 dark:text-white truncate">{{ $alert->siswa->name }}</div>
                                <div class="text-[11px] text-neutral-500">
                                    {{ $alert->siswa->kelas?->nama ?? '-' }} &bull;
                                    <span class="font-bold text-rose-600">{{ $alert->alpa_count }}x Alpa</span>
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="openCreateForStudent({{ $alert->siswa->id }}, {{ $alert->siswa->kelas_id ?? 'null' }}, {{ (int) $alert->alpa_count }})"
                                class="px-2.5 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-[11px] font-bold shrink-0 cursor-pointer"
                            >
                                + Catatan BK
                            </button>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    @if ($highPointAlerts->isNotEmpty())
        <div class="no-print rounded-2xl border border-amber-200 dark:border-amber-900 bg-amber-50/70 dark:bg-amber-950/25 p-4 space-y-2.5">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h3 class="text-xs font-bold uppercase tracking-wider text-amber-900 dark:text-amber-300">
                        Peringatan Buku Poin: Pelanggaran Tinggi (&ge; {{ $poinThresholds['sp1'] }} Poin)
                    </h3>
                    <p class="text-[11px] text-amber-800/80 dark:text-amber-400/80">
                        Ambang aktif: SP 1 &ge; {{ $poinThresholds['sp1'] }} &bull; SP 2 &ge; {{ $poinThresholds['sp2'] }} &bull; SP 3 &ge; {{ $poinThresholds['sp3'] }}
                    </p>
                </div>
                <span class="px-2 py-0.5 rounded-full bg-amber-600 text-white text-[11px] font-bold">{{ $highPointAlerts->count() }} siswa</span>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                @foreach ($highPointAlerts as $pAlert)
                    @if ($pAlert->siswa)
                        <div wire:key="poin-alert-{{ $pAlert->siswa_id }}" class="flex items-center justify-between gap-2 p-2.5 rounded-xl bg-white dark:bg-neutral-900 border border-amber-200/80 dark:border-amber-900/60">
                            <div class="min-w-0">
                                <div class="text-xs font-bold text-neutral-900 dark:text-white truncate">{{ $pAlert->siswa->name }}</div>
                                <div class="text-[11px] text-neutral-500">
                                    {{ $pAlert->siswa->kelas?->nama ?? '-' }} &bull;
                                    <span class="font-bold text-rose-600">{{ (int) $pAlert->total_poin }} poin</span>
                                    @php
                                        $poinBadgeClass = match ($pAlert->warning['color']) {
                                            'rose' => 'bg-rose-100 text-rose-800',
                                            'orange' => 'bg-orange-100 text-orange-800',
                                            'amber' => 'bg-amber-100 text-amber-800',
                                            default => 'bg-emerald-100 text-emerald-800',
                                        };
                                    @endphp
                                    <span class="ml-1 px-1.5 py-0.5 rounded text-[10px] font-bold {{ $poinBadgeClass }}">{{ $pAlert->warning['level'] }}</span>
                                </div>
                            </div>
                            <button
                                type="button"
                                wire:click="openCreateForPointAlert({{ $pAlert->siswa->id }}, {{ $pAlert->siswa->kelas_id ?? 'null' }}, {{ (int) $pAlert->total_poin }}, @js($pAlert->warning['label']))"
                                class="px-2.5 py-1.5 rounded-lg bg-amber-600 hover:bg-amber-700 text-white text-[11px] font-bold shrink-0 cursor-pointer"
                            >
                                + Catatan BK
                            </button>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>
    @endif

    <!-- Tabel Catatan BK (Layar) -->
    <div class="no-print bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left">
                <thead class="bg-neutral-50 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="px-4 py-3">Tanggal</th>
                        <th class="px-4 py-3">Siswa &amp; Kelas</th>
                        <th class="px-4 py-3">Layanan / Kategori</th>
                        <th class="px-4 py-3">Permasalahan &amp; Tindak Lanjut</th>
                        <th class="px-4 py-3">Status</th>
                        <th class="px-4 py-3 no-print text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($records as $item)
                        <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40 align-top">
                            <td class="px-4 py-3 whitespace-nowrap text-xs font-medium text-neutral-600 dark:text-neutral-300">
                                {{ $item->tanggal?->translatedFormat('d M Y') }}
                            </td>
                            <td class="px-4 py-3">
                                <div class="font-semibold text-neutral-900 dark:text-white">{{ $item->siswa?->name ?? '-' }}</div>
                                <div class="text-xs text-neutral-500">{{ $item->kelas?->nama ?? '-' }}</div>
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                <div class="text-xs font-semibold text-neutral-800 dark:text-neutral-200">{{ $jenisOptions[$item->jenis_layanan] ?? $item->jenis_layanan }}</div>
                                <span class="inline-block mt-1 px-2 py-0.5 rounded bg-indigo-50 text-indigo-700 dark:bg-indigo-950/50 dark:text-indigo-300 text-[11px] font-semibold">
                                    {{ $kategoriOptions[$item->kategori] ?? $item->kategori }}
                                </span>
                            </td>
                            <td class="px-4 py-3 max-w-md space-y-1">
                                <p class="text-xs text-neutral-800 dark:text-neutral-200 whitespace-pre-line">{{ $item->permasalahan }}</p>
                                @if ($item->tindak_lanjut)
                                    <p class="text-xs text-emerald-700 dark:text-emerald-300"><span class="font-semibold">Tindak lanjut:</span> {{ $item->tindak_lanjut }}</p>
                                @endif
                                @if (! $item->tampil_di_kesiswaan)
                                    <span class="inline-block px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 text-[10px] font-semibold">Khusus BK (Disembunyikan dari Kesiswaan)</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 whitespace-nowrap">
                                @php
                                    $badgeClass = match ($item->status) {
                                        'selesai' => 'bg-emerald-100 text-emerald-800',
                                        'pantau' => 'bg-amber-100 text-amber-800',
                                        default => 'bg-blue-100 text-blue-800',
                                    };
                                @endphp
                                <span class="px-2 py-0.5 rounded-full text-[11px] font-semibold {{ $badgeClass }}">
                                    {{ $statusOptions[$item->status] ?? $item->status }}
                                </span>
                            </td>
                            <td class="px-4 py-3 no-print text-right whitespace-nowrap space-x-2">
                                <a
                                    href="{{ route('guru.bk.surat', $item->id) }}"
                                    target="_blank"
                                    class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-indigo-700 text-xs font-semibold border border-indigo-200"
                                    title="Buat / Cetak Surat A4"
                                >
                                    <span>Surat</span>
                                    @if (($item->surats_count ?? 0) > 0)
                                        <span class="px-1.5 rounded-full bg-indigo-600 text-white text-[10px]">{{ $item->surats_count }}</span>
                                    @endif
                                </a>
                                <button type="button" wire:click="openEdit({{ $item->id }})" class="text-xs font-semibold text-primary hover:underline cursor-pointer">Edit</button>
                                <button
                                    type="button"
                                    @click="swalConfirm({ title: 'Hapus Catatan BK?', text: 'Catatan konseling yang dihapus tidak dapat dikembalikan.', confirmText: 'Ya, Hapus' }).then(ok => { if (ok) $wire.delete({{ $item->id }}) })"
                                    class="text-xs font-semibold text-rose-600 hover:underline cursor-pointer"
                                >Hapus</button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-4 py-10 text-center text-sm text-neutral-500">
                                Belum ada catatan bimbingan konseling.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="no-print px-4 py-3 border-t border-neutral-100 dark:border-neutral-800">
            {{ $records->links() }}
        </div>
    </div>

    <!-- Modal Form Catatan BK -->
    @if ($isModalOpen)
        <div class="no-print fixed inset-0 z-50 flex items-center justify-center bg-neutral-900/60 p-4 overflow-y-auto">
            <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 shadow-xl w-full max-w-xl p-6 space-y-4">
                <div class="flex items-center justify-between pb-3 border-b border-neutral-100 dark:border-neutral-800">
                    <h3 class="text-lg font-bold text-neutral-900 dark:text-white">
                        {{ $editingId ? 'Edit Catatan Konseling' : 'Tambah Catatan Konseling' }}
                    </h3>
                    <button type="button" wire:click="closeModal" class="text-neutral-400 hover:text-neutral-700 cursor-pointer">&times;</button>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Filter Kelas</label>
                        <x-searchable-select wire:model.live="formKelasId" placeholder="Semua Kelas">
                            <option value="">Semua Kelas</option>
                            @foreach ($kelasList as $k)
                                <option value="{{ $k->id }}">{{ $k->nama }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Tanggal <span class="text-rose-500">*</span></label>
                        <input type="date" wire:model="tanggal" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm" />
                    </div>
                </div>

                <div wire:key="bk-siswa-select-{{ $formKelasId }}">
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Siswa <span class="text-rose-500">*</span></label>
                    <x-searchable-select wire:model="formSiswaId" placeholder="-- Pilih / Cari Siswa --">
                        <option value="">-- Pilih Siswa --</option>
                        @foreach ($siswaOptions as $s)
                            <option value="{{ $s->id }}">{{ $s->name }}{{ $s->nomor_induk ? ' ('.$s->nomor_induk.')' : '' }}</option>
                        @endforeach
                    </x-searchable-select>
                    @error('formSiswaId') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Jenis Layanan</label>
                        <x-searchable-select wire:model="jenis_layanan" placeholder="Pilih Layanan">
                            @foreach ($jenisOptions as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Kategori</label>
                        <x-searchable-select wire:model="kategori" placeholder="Pilih Kategori">
                            @foreach ($kategoriOptions as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                    <div>
                        <label class="block text-xs font-semibold text-neutral-600 mb-1">Status</label>
                        <x-searchable-select wire:model="status" placeholder="Pilih Status">
                            @foreach ($statusOptions as $key => $label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </x-searchable-select>
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Permasalahan / Catatan Konseling <span class="text-rose-500">*</span></label>
                    <textarea wire:model="permasalahan" rows="3" placeholder="Tuliskan ringkasan konseling siswa..." class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"></textarea>
                    @error('permasalahan') <p class="text-xs text-rose-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label class="block text-xs font-semibold text-neutral-600 mb-1">Tindak Lanjut (Opsional)</label>
                    <textarea wire:model="tindak_lanjut" rows="2" placeholder="Langkah lanjutan / hasil kesepakatan..." class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm"></textarea>
                </div>

                <label class="flex items-start gap-2.5 text-xs text-neutral-700 dark:text-neutral-300 p-3 rounded-xl bg-neutral-50 dark:bg-neutral-800 border border-neutral-200 dark:border-neutral-700 cursor-pointer">
                    <input type="checkbox" wire:model="tampil_di_kesiswaan" class="mt-0.5 h-4 w-4 rounded border-neutral-300 text-primary focus:ring-primary" />
                    <span>
                        <strong>Tampilkan di Portal Kesiswaan</strong> — Nonaktifkan jika catatan bersifat sangat rahasia khusus ruang BK.
                    </span>
                </label>

                <div class="flex items-center justify-end gap-2 pt-3 border-t border-neutral-100 dark:border-neutral-800">
                    <button type="button" wire:click="closeModal" class="px-4 py-2 rounded-xl border border-neutral-300 text-sm font-semibold text-neutral-700 cursor-pointer">Batal</button>
                    <button type="button" wire:click="save" class="px-5 py-2 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-semibold cursor-pointer">Simpan</button>
                </div>
            </div>
        </div>
    @endif
</div>
