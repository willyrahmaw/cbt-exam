<div>
    <!-- Header Halaman -->
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-900">Monitoring Pelaksanaan Ujian (Global)</h1>
        <p class="text-sm text-neutral-500 mt-1">Pemantauan real-time seluruh aktivitas ujian sekolah, token pengawas, status pengerjaan, dan audit kecurangan.</p>
    </div>

    <!-- Ringkasan Statistik Global -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
        <x-stat-card
            title="Ujian Berlangsung"
            :value="$stats['ujian_berlangsung']"
            subtitle="Sesi tes aktif saat ini"
            tone="primary"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Peserta Mengerjakan"
            :value="$stats['peserta_aktif']"
            subtitle="Siswa di dalam ruang ujian"
            tone="accent"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Selesai Submit"
            :value="$stats['total_selesai']"
            subtitle="Attempt tuntas dikumpulkan"
            tone="success"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Pelanggaran Terdeteksi"
            :value="$stats['total_pelanggaran']"
            subtitle="Pelanggaran anti-cheat"
            tone="danger"
            valueClass="!text-danger dark:!text-danger-400"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
        </x-stat-card>
    </div>

    <!-- Filter & Pencarian Bar -->
    <div class="bg-white border border-neutral-200 rounded-lg p-4 mb-6 shadow-xs flex flex-col md:flex-row gap-3 items-center">
        <div class="flex-1 w-full">
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari judul ujian atau nama guru pengampu..."
                class="w-full px-3.5 py-2.5 rounded-md border border-neutral-300 text-sm focus:outline-none focus:border-primary text-neutral-900 bg-white"
            />
        </div>
        <div class="w-full md:w-52">
            <x-searchable-select
                wire:model.live="filterMapelId"
                placeholder="Semua Mata Pelajaran"
            >
                <option value="">Semua Mata Pelajaran</option>
                @foreach ($mapels as $m)
                    <option value="{{ $m->id }}">{{ $m->nama }} ({{ $m->kode }})</option>
                @endforeach
            </x-searchable-select>
        </div>
        <div class="w-full md:w-52">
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
        <div class="w-full md:w-44">
            <x-searchable-select
                wire:model.live="filterStatus"
                placeholder="Semua Status"
            >
                <option value="">Semua Status</option>
                <option value="berlangsung">Sedang Berlangsung</option>
                <option value="akan_datang">Akan Datang</option>
                <option value="selesai">Sudah Selesai</option>
            </x-searchable-select>
        </div>
    </div>

    <!-- Tabel Daftar Ujian Terjadwal -->
    <div class="bg-white border border-neutral-200 rounded-lg overflow-hidden shadow-xs">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm text-neutral-700">
                <thead class="bg-neutral-50 text-neutral-600 font-semibold border-b border-neutral-200 text-xs uppercase tracking-wider">
                    <tr>
                        <th class="py-3 px-4">Judul Ujian & Mapel</th>
                        <th class="py-3 px-4">Guru Pengampu</th>
                        <th class="py-3 px-4">Waktu Pelaksanaan</th>
                        <th class="py-3 px-4 text-center">Token</th>
                        <th class="py-3 px-4 text-center">Peserta</th>
                        <th class="py-3 px-4 text-center">Status</th>
                        <th class="py-3 px-4 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-neutral-200 text-xs">
                    @forelse ($ujians as $u)
                        @php
                            $now = \Carbon\Carbon::now();
                            $isBerlangsung = $now->between($u->waktu_mulai, $u->waktu_selesai);
                            $isAkanDatang = $now->isBefore($u->waktu_mulai);
                            $isSelesai = $now->isAfter($u->waktu_selesai);
                            $activeCount = (int) ($u->active_attempts_count ?? 0);
                            $violationCount = (int) ($u->violated_attempts_count ?? 0);
                            $doneCount = (int) ($u->done_attempts_count ?? 0);
                        @endphp
                        <tr class="hover:bg-neutral-50/80 transition">
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-neutral-900 text-sm">{{ $u->judul }}</div>
                                <div class="text-neutral-500 mt-0.5">
                                    {{ $u->mataPelajaran->nama ?? '-' }} &bull; Durasi: {{ $u->durasi_menit }} Menit
                                </div>
                            </td>
                            <td class="py-3.5 px-4">
                                <span class="font-semibold text-neutral-900">{{ $u->guru->name ?? '-' }}</span>
                            </td>
                            <td class="py-3.5 px-4 font-mono text-[11px] text-neutral-600">
                                <div>Mulai: {{ $u->waktu_mulai->format('d/m/Y H:i') }}</div>
                                <div>Selesai: {{ $u->waktu_selesai->format('d/m/Y H:i') }}</div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="inline-flex items-center gap-1.5">
                                    <span class="px-2 py-1 bg-neutral-100 border border-neutral-300 font-mono font-bold text-neutral-900 rounded text-xs">
                                        {{ $u->token }}
                                    </span>
                                    <button
                                        type="button"
                                        x-data="{ copied: false }"
                                        @click="navigator.clipboard.writeText('{{ $u->token }}'); copied = true; setTimeout(() => copied = false, 1500);"
                                        class="p-1.5 rounded-lg border border-neutral-200 bg-white hover:bg-neutral-100 text-neutral-600 hover:text-neutral-900 transition cursor-pointer"
                                        title="Salin Token"
                                    >
                                        <svg x-show="!copied" class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        <svg x-show="copied" style="display:none" class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                                    </button>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center space-x-1.5">
                                    <span class="px-1.5 py-0.5 rounded font-bold text-[10px] bg-primary-100 text-primary" title="Mengerjakan">
                                        {{ $activeCount }} Aktif
                                    </span>
                                    <span class="px-1.5 py-0.5 rounded font-bold text-[10px] bg-success-100 text-success-800" title="Selesai">
                                        {{ $doneCount }} Selesai
                                    </span>
                                    @if ($violationCount > 0)
                                        <span class="px-1.5 py-0.5 rounded font-bold text-[10px] bg-danger-100 text-danger" title="Dilanggar">
                                            {{ $violationCount }} Dilanggar
                                        </span>
                                    @endif
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($isBerlangsung && $u->is_active)
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-bold bg-success-100 text-success-800 border border-success-200">
                                        Berlangsung
                                    </span>
                                @elseif ($isAkanDatang)
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-neutral-100 text-neutral-700">
                                        Akan Datang
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[11px] font-semibold bg-neutral-100 text-neutral-500">
                                        Selesai
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-right">
                                <div class="flex items-center justify-end gap-1.5">
                                    <button
                                        type="button"
                                        wire:click="viewPeserta({{ $u->id }})"
                                        class="px-2.5 py-1.5 bg-neutral-900 hover:bg-neutral-800 text-white font-medium rounded text-xs transition cursor-pointer"
                                    >
                                        Peserta
                                    </button>
                                    <a
                                        href="{{ route('admin.ujian.cetak-berita-acara', $u) }}"
                                        target="_blank"
                                        title="Cetak Berita Acara"
                                        class="p-1.5 rounded border border-neutral-300 hover:bg-neutral-100 text-neutral-700 transition"
                                    >
                                        <svg class="w-3.5 h-3.5 text-primary" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                    </a>
                                    <a
                                        href="{{ route('admin.ujian.cetak-daftar-hadir', $u) }}"
                                        target="_blank"
                                        title="Cetak Daftar Hadir"
                                        class="p-1.5 rounded border border-neutral-300 hover:bg-neutral-100 text-neutral-700 transition"
                                    >
                                        <svg class="w-3.5 h-3.5 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg>
                                    </a>
                                    <a
                                        href="{{ route('admin.ujian.cetak-soal', $u) }}"
                                        target="_blank"
                                        title="Cetak Naskah Soal (A4 1/2 Kolom)"
                                        class="p-1.5 rounded border border-neutral-300 hover:bg-neutral-100 text-neutral-700 transition"
                                    >
                                        <svg class="w-3.5 h-3.5 text-amber-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/></svg>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-neutral-400">
                                Tidak ada ujian yang cocok dengan kriteria pencarian.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($ujians instanceof \Illuminate\Pagination\AbstractPaginator && $ujians->hasPages())
            <div class="px-4 py-3 border-t border-neutral-200 dark:border-neutral-800">
                {{ $ujians->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Detail Peserta Ujian -->
    @if ($isModalOpen && $selectedUjian)
        <div
            class="fixed inset-0 z-50 overflow-y-auto bg-neutral-950/60 flex items-center justify-center p-4"
            x-data
            @keydown.escape.window="$wire.closeModal()"
            @click.self="$wire.closeModal()"
        >
            <div class="bg-white rounded-xl max-w-4xl w-full border border-neutral-200 shadow-xl overflow-hidden max-h-[90vh] flex flex-col">
                <!-- Header Modal -->
                <div class="p-5 border-b border-neutral-200 flex items-center justify-between bg-neutral-50">
                    <div>
                        <h3 class="text-base font-bold text-neutral-900">{{ $selectedUjian->judul }}</h3>
                        <p class="text-xs text-neutral-500 mt-0.5 flex flex-wrap items-center gap-1.5">
                            <span>Pengampu: {{ $selectedUjian->guru->name ?? '-' }} &bull; Token: <strong class="font-mono text-neutral-900">{{ $selectedUjian->token }}</strong></span>
                            <button
                                type="button"
                                x-data="{ copied: false }"
                                @click="navigator.clipboard.writeText('{{ $selectedUjian->token }}'); copied = true; setTimeout(() => copied = false, 1500);"
                                class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md border border-neutral-300 bg-white hover:bg-neutral-100 text-[11px] font-semibold text-neutral-700 cursor-pointer"
                            >
                                <span x-text="copied ? 'Tersalin!' : 'Salin Token'">Salin Token</span>
                            </button>
                        </p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button
                            type="button"
                            x-data
                            @click="
                                window.swalConfirm({
                                    title: 'Izinkan Pindah Device Semua Peserta Aktif?',
                                    message: 'Sesi lama seluruh peserta yang sedang berlangsung akan diputus agar dapat login di perangkat baru. Jawaban & sisa waktu tetap utuh.',
                                    confirmText: 'Ya, Pindah Device Semua'
                                }).then(confirmed => {
                                    if (confirmed) {
                                        $wire.allowDeviceSwitchAll();
                                    }
                                })
                            "
                            class="px-3 py-1.5 rounded-lg bg-amber-500 hover:bg-amber-600 text-white text-xs font-bold transition cursor-pointer shadow-xs"
                        >
                            Pindah Device Semua
                        </button>
                        <button
                            type="button"
                            x-data
                            @click="window.cbtOpenBulkExtraTimeModal($wire, @js($selectedUjian->judul . ' (Semua Peserta Aktif)'))"
                            class="px-3 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition cursor-pointer shadow-xs"
                        >
                            + Waktu Semua
                        </button>
                        <button
                            type="button"
                            x-data
                            @click="
                                window.swalConfirm({
                                    title: 'Paksa Selesai Semua Peserta?',
                                    message: 'Seluruh peserta yang masih berlangsung, terkunci pelanggaran, atau baru habis waktu akan diselesaikan dan dinilai otomatis berdasarkan jawaban tersimpan.',
                                    confirmText: 'Ya, Paksa Selesai Semua'
                                }).then(confirmed => {
                                    if (confirmed) {
                                        $wire.forceFinishAll();
                                    }
                                })
                            "
                            class="px-3 py-1.5 rounded-lg bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold transition cursor-pointer shadow-xs"
                        >
                            Paksa Selesai Semua
                        </button>
                        @if ($violatedInSelected > 0)
                            <button
                                type="button"
                                x-data
                                @click="
                                    window.swalConfirm({
                                        title: 'Izinkan Semua Siswa Terkunci?',
                                        message: 'Sebanyak {{ $violatedInSelected }} siswa yang terkena pelanggaran akan diizinkan kembali melanjutkan ujian dengan token aktif. Lembar jawaban tetap aman tersimpan.',
                                        confirmText: 'Ya, Izinkan Semua'
                                    }).then(confirmed => {
                                        if (confirmed) {
                                            $wire.allowResumeAllViolated();
                                        }
                                    })
                                "
                                class="px-3 py-1.5 rounded-lg bg-danger-600 hover:bg-danger-700 text-white text-xs font-bold transition cursor-pointer shadow-xs"
                            >
                                Izinkan Semua Terkunci ({{ $violatedInSelected }})
                            </button>
                        @endif
                        <button
                            type="button"
                            wire:click="closeModal"
                            class="p-1.5 text-neutral-400 hover:text-neutral-700 hover:bg-neutral-100 rounded-lg transition cursor-pointer"
                            title="Tutup Modal"
                        >
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                            </svg>
                        </button>
                    </div>
                </div>

                <!-- Konten Tabel Peserta -->
                <div class="p-5 overflow-y-auto flex-1 space-y-3">
                    <!-- Filter Progres Cepat -->
                    <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold">
                        <span class="text-neutral-500 mr-1">Filter Progres:</span>
                        <button type="button" wire:click="$set('filterProgress', '')" class="px-2.5 py-1 rounded-full border cursor-pointer transition {{ $filterProgress === '' ? 'bg-neutral-900 text-white border-neutral-900' : 'bg-white text-neutral-700 border-neutral-300 hover:bg-neutral-50' }}">
                            Semua
                        </button>
                        <button type="button" wire:click="$set('filterProgress', 'belum_jawab')" class="px-2.5 py-1 rounded-full border cursor-pointer transition {{ $filterProgress === 'belum_jawab' ? 'bg-slate-600 text-white border-slate-600' : 'bg-slate-50 text-slate-700 border-slate-200 hover:bg-slate-100' }}">
                            Belum Jawab (0)
                        </button>
                        <button type="button" wire:click="$set('filterProgress', 'kurang_50')" class="px-2.5 py-1 rounded-full border cursor-pointer transition {{ $filterProgress === 'kurang_50' ? 'bg-amber-500 text-white border-amber-500' : 'bg-amber-50 text-amber-800 border-amber-200 hover:bg-amber-100' }}">
                            Progres ≤ 50%
                        </button>
                        <button type="button" wire:click="$set('filterProgress', 'siap_submit')" class="px-2.5 py-1 rounded-full border cursor-pointer transition {{ $filterProgress === 'siap_submit' ? 'bg-emerald-600 text-white border-emerald-600' : 'bg-emerald-50 text-emerald-800 border-emerald-200 hover:bg-emerald-100' }}">
                            100% Belum Submit
                        </button>
                    </div>
                    <table class="w-full text-left text-xs border-collapse">
                        <thead>
                            <tr class="border-b border-neutral-200 bg-neutral-50 text-neutral-600 font-semibold uppercase text-[10px]">
                                <th class="py-2.5 px-3">Nama Siswa</th>
                                <th class="py-2.5 px-3">NISN</th>
                                <th class="py-2.5 px-3 text-center">Status Attempt</th>
                                <th class="py-2.5 px-3 text-center">Waktu Mulai / Selesai</th>
                                <th class="py-2.5 px-3 text-center">Pelanggaran Log</th>
                                <th class="py-2.5 px-3 text-center">Nilai Total</th>
                                <th class="py-2.5 px-3 text-right">Aksi Proktor</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-200">
                            @forelse ($selectedAttempts as $att)
                                <tr class="hover:bg-neutral-50">
                                    <td class="py-2.5 px-3 font-bold text-neutral-900">
                                        {{ $att->user->name ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 font-mono text-neutral-600">
                                        {{ $att->user->nomor_induk ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        @if ($att->status === 'berlangsung')
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-primary-100 text-primary">Mengerjakan</span>
                                        @elseif ($att->status === 'dilanggar')
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-danger-100 text-danger">Dilanggar</span>
                                        @else
                                            <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-success-100 text-success-800">Selesai</span>
                                        @endif
                                        @include('livewire.partials._attempt-progress', ['attempt' => $att, 'totalSoal' => $selectedTotalSoal])
                                    </td>
                                    <td class="py-2.5 px-3 text-center text-[10px] font-mono text-neutral-500">
                                        {{ $att->started_at ? $att->started_at->format('H:i') : '-' }} s/d {{ $att->finished_at ? $att->finished_at->format('H:i') : 'Sekarang' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-center">
                                        @php $logsCount = (int) ($att->activity_logs_count ?? 0); @endphp
                                        @if ($logsCount > 0)
                                            <span class="text-danger font-bold text-[11px]">
                                                {{ $logsCount }} kejadian
                                            </span>
                                        @else
                                            <span class="text-neutral-400">0</span>
                                        @endif
                                    </td>
                                    <td class="py-2.5 px-3 text-center font-bold font-mono text-neutral-900">
                                        {{ $att->score_total ?? '-' }}
                                    </td>
                                    <td class="py-2.5 px-3 text-right whitespace-nowrap">
                                        <div class="flex items-center justify-end gap-1">
                                            @if ($att->status === 'dilanggar')
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Izinkan Siswa Lanjut?',
                                                            message: 'Siswa {{ addslashes($att->user->name ?? 'Siswa') }} akan diizinkan kembali melanjutkan ujian.',
                                                            confirmText: 'Ya, Izinkan'
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.allowResume({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-success-600 hover:bg-success-700 text-white font-bold text-[10px] transition cursor-pointer"
                                                >
                                                    Izinkan Lanjut
                                                </button>
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Reset Pengerjaan Siswa?',
                                                            message: 'Seluruh lembar pengerjaan siswa {{ addslashes($att->user->name ?? 'Siswa') }} akan dihapus dan siswa dapat mengulang dari awal.',
                                                            confirmText: 'Ya, Reset',
                                                            danger: true
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.resetAttempt({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-danger-50 hover:bg-danger-100 text-danger-700 font-semibold text-[10px] transition cursor-pointer border border-danger-200"
                                                >
                                                    Reset
                                                </button>
                                            @elseif ($att->status === 'berlangsung')
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Izinkan Pindah Device?',
                                                            message: 'Sesi lama {{ addslashes($att->user->name ?? 'Siswa') }} akan diputus agar bisa login di komputer/perangkat baru. Seluruh jawaban & sisa waktu tetap utuh.',
                                                            confirmText: 'Ya, Pindah Device'
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.allowDeviceSwitch({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-amber-500 hover:bg-amber-600 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                    title="Putus sesi lama agar siswa bisa pindah perangkat (jawaban & timer tetap utuh)"
                                                >
                                                    Pindah Device
                                                </button>
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="window.cbtOpenExtraTimeModal($wire, {{ $att->id }}, @js($att->user->name ?? 'Siswa'), {{ (int) ($att->extra_minutes ?? 0) }})"
                                                    class="px-2 py-1 rounded bg-sky-600 hover:bg-sky-700 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                    title="Tambah atau koreksi waktu pengerjaan (menit)"
                                                >
                                                    + Waktu{{ ($att->extra_minutes ?? 0) > 0 ? ' (+'.$att->extra_minutes.'m)' : '' }}
                                                </button>
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Paksa Selesai Ujian?',
                                                            message: 'Ujian {{ addslashes($att->user->name ?? 'Siswa') }} akan diselesaikan sekarang dan dinilai berdasarkan jawaban tersimpan.',
                                                            confirmText: 'Ya, Paksa Selesai',
                                                            danger: true
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.forceFinish({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                    title="Paksa selesaikan & nilai ujian sekarang"
                                                >
                                                    Paksa Selesai
                                                </button>
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Reset Mengulang dari Awal?',
                                                            message: 'Seluruh lembar pengerjaan siswa {{ addslashes($att->user->name ?? 'Siswa') }} akan dihapus agar siswa mengulang dari awal dengan waktu utuh.',
                                                            confirmText: 'Ya, Reset Ulang',
                                                            danger: true
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.resetAttempt({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-warning-600 hover:bg-warning-700 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                    title="Reset mengulang dari awal dengan waktu utuh"
                                                >
                                                    Reset Ulang
                                                </button>
                                            @else
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Buka Kembali Sesi Siswa?',
                                                            message: 'Siswa {{ addslashes($att->user->name ?? 'Siswa') }} akan diizinkan kembali masuk ke ruang ujian dengan jawaban tersimpan.',
                                                            confirmText: 'Ya, Buka Sesi'
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.allowResume({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-primary-600 hover:bg-primary-700 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                    title="Reset melanjutkan ujian dengan sisa waktu berjalan"
                                                >
                                                    Reset Lanjut
                                                </button>
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="window.cbtOpenExtraTimeModal($wire, {{ $att->id }}, @js($att->user->name ?? 'Siswa'), {{ (int) ($att->extra_minutes ?? 0) }})"
                                                    class="px-2 py-1 rounded bg-sky-600 hover:bg-sky-700 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                    title="Tambah atau koreksi waktu pengerjaan (menit)"
                                                >
                                                    + Waktu{{ ($att->extra_minutes ?? 0) > 0 ? ' (+'.$att->extra_minutes.'m)' : '' }}
                                                </button>
                                                @if (in_array($att->status, ['berlangsung', 'dilanggar', 'waktu_habis'], true))
                                                    <button
                                                        type="button"
                                                        x-data
                                                        @click="
                                                            window.swalConfirm({
                                                                title: 'Paksa Selesai Ujian?',
                                                                message: 'Ujian {{ addslashes($att->user->name ?? 'Siswa') }} akan diselesaikan sekarang dan dinilai berdasarkan jawaban tersimpan.',
                                                                confirmText: 'Ya, Paksa Selesai',
                                                                danger: true
                                                            }).then(confirmed => {
                                                                if (confirmed) {
                                                                    $wire.forceFinish({{ $att->id }});
                                                                }
                                                            })
                                                        "
                                                        class="px-2 py-1 rounded bg-rose-600 hover:bg-rose-700 text-white font-semibold text-[10px] transition cursor-pointer shadow-xs"
                                                        title="Paksa selesaikan & nilai ujian sekarang"
                                                    >
                                                        Paksa Selesai
                                                    </button>
                                                @endif
                                                <button
                                                    type="button"
                                                    x-data
                                                    @click="
                                                        window.swalConfirm({
                                                            title: 'Reset Mengulang dari Awal?',
                                                            message: 'Seluruh lembar pengerjaan siswa {{ addslashes($att->user->name ?? 'Siswa') }} akan dihapus agar siswa mengulang dari awal dengan waktu utuh.',
                                                            confirmText: 'Ya, Reset Ulang',
                                                            danger: true
                                                        }).then(confirmed => {
                                                            if (confirmed) {
                                                                $wire.resetAttempt({{ $att->id }});
                                                            }
                                                        })
                                                    "
                                                    class="px-2 py-1 rounded bg-neutral-100 hover:bg-danger-50 text-neutral-700 hover:text-danger-700 font-semibold text-[10px] transition cursor-pointer border border-neutral-300"
                                                    title="Reset mengulang dari awal dengan waktu utuh"
                                                >
                                                    Reset Ulang
                                                </button>
                                            @endif
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="py-8 text-center text-neutral-400">
                                        Belum ada siswa yang memulai pengerjaan pada ujian ini.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <!-- Footer Modal -->
                <div class="p-4 border-t border-neutral-200 bg-neutral-50 flex flex-wrap items-center justify-between gap-3">
                    <div class="flex-1 min-w-0">
                        @if ($selectedAttempts instanceof \Illuminate\Pagination\AbstractPaginator && $selectedAttempts->hasPages())
                            {{ $selectedAttempts->links() }}
                        @endif
                    </div>
                    <button
                        type="button"
                        wire:click="closeModal"
                        class="px-5 py-2 bg-neutral-900 hover:bg-black text-white rounded-lg text-xs font-semibold cursor-pointer transition shadow-xs flex items-center gap-1.5"
                    >
                        <span>Tutup</span>
                    </button>
                </div>
            </div>
        </div>
    @endif
    @include('livewire.partials.extra-time-modal-script')
</div>
