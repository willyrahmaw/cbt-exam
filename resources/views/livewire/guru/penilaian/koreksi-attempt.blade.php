<div class="space-y-6 pb-12" x-data="{}" x-init="$nextTick(() => { if (window.renderKatex) window.renderKatex($el); })">
    <!-- Breadcrumb & Header -->
    <div class="bg-white p-6 rounded-xl border border-neutral-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2 text-xs font-semibold text-neutral-500 uppercase tracking-wider mb-1">
                <a href="{{ route('guru.penilaian.koreksi-list') }}" class="hover:text-accent-700 transition">Koreksi Essay</a>
                <span>/</span>
                <span class="text-neutral-800">{{ $attempt->user->name ?? 'Siswa' }}</span>
            </div>
            <h1 class="text-2xl font-bold text-neutral-900 tracking-tight">
                Lembar Koreksi: {{ $attempt->user->name }}
            </h1>
            <p class="text-xs text-neutral-500 mt-1">
                NISN: {{ $attempt->user->nomor_induk ?? '-' }} • Kelas: {{ $attempt->user->kelas->nama ?? '-' }} • Ujian: {{ $attempt->ujian->judul }} ({{ $attempt->ujian->mataPelajaran->nama ?? '-' }})
            </p>
        </div>

        <div class="flex items-center gap-3">
            <a
                href="{{ route('guru.penilaian.koreksi-list') }}"
                class="px-4 py-2 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-50 text-sm font-medium transition cursor-pointer"
            >
                Kembali
            </a>
            @if (auth()->user()?->canModule('koreksi_nilai', 'update'))
                <button
                    type="button"
                    wire:click="saveGrades"
                    wire:loading.attr="disabled"
                    class="px-5 py-2 rounded-lg bg-accent-700 hover:bg-accent-800 text-white font-semibold text-sm transition cursor-pointer shadow-sm disabled:opacity-50 flex items-center gap-2"
                >
                    <span wire:loading.remove wire:target="saveGrades">Simpan Nilai Koreksi</span>
                    <span wire:loading wire:target="saveGrades">Menyimpan...</span>
                </button>
            @endif
        </div>
    </div>

    <!-- Ringkasan Nilai & Status -->
    <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
        <x-stat-card
            title="Skor Objektif (Auto)"
            :value="number_format($attempt->score_auto, 1)"
            subtitle="Pilihan Ganda & Isian"
            tone="primary"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Skor Essay"
            :value="number_format($attempt->score_essay, 1)"
            subtitle="Total poin manual"
            tone="accent"
            valueClass="!text-accent-700 dark:!text-accent-400"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Nilai Akhir Total"
            :value="number_format($attempt->score_total, 1)"
            :subtitle="'KKM: ' . number_format($attempt->ujian->kkm, 0)"
            tone="success"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11.049 2.927c.3-.921 1.603-.921 1.902 0l1.519 4.674a1 1 0 00.95.69h4.915c.969 0 1.371 1.24.588 1.81l-3.976 2.888a1 1 0 00-.363 1.118l1.518 4.674c.3.922-.755 1.688-1.538 1.118l-3.976-2.888a1 1 0 00-1.176 0l-3.976 2.888c-.783.57-1.838-.197-1.538-1.118l1.518-4.674a1 1 0 00-.363-1.118l-3.976-2.888c-.784-.57-.38-1.81.588-1.81h4.914a1 1 0 00.951-.69l1.519-4.674z"/>
            </svg>
        </x-stat-card>

        <x-stat-card
            title="Status Koreksi"
            :value="$attempt->needs_grading ? 'Menunggu' : 'Selesai'"
            :subtitle="$attempt->needs_grading ? 'Perlu penilaian manual' : 'Semua jawaban dinilai'"
            :tone="$attempt->needs_grading ? 'warning' : 'success'"
            :pulse="$attempt->needs_grading"
        >
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/>
            </svg>
        </x-stat-card>
    </div>

    <!-- Panel Audit Log Aktivitas & Pelanggaran Siswa (Wajib CBT Anti-Cheat) -->
    <div class="bg-white rounded-xl border border-neutral-200 shadow-sm overflow-hidden" x-data="{ showAllLogs: false }">
        <div class="p-5 border-b border-neutral-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-neutral-50">
            <div class="flex items-center gap-3">
                @if ($attempt->violation_count > 0)
                    <div class="w-10 h-10 rounded-xl bg-danger-100 border border-danger-200 text-danger-700 flex items-center justify-center font-black shrink-0">
                        <svg class="w-5 h-5 text-danger-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-danger-900 flex items-center gap-2">
                            <span>Perhatian: Terdeteksi {{ $attempt->violation_count }} Aktivitas Pelanggaran</span>
                        </h2>
                        <p class="text-xs text-danger-700 mt-0.5">Siswa tercatat melakukan tindakan yang mencurigakan selama sesi ujian berlangsung.</p>
                    </div>
                @else
                    <div class="w-10 h-10 rounded-xl bg-success-100 border border-success-200 text-success-700 flex items-center justify-center font-black shrink-0">
                        <svg class="w-5 h-5 text-success-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                        </svg>
                    </div>
                    <div>
                        <h2 class="text-sm font-bold text-success-900">Integritas Ujian Baik: Tidak Terdeteksi Pelanggaran</h2>
                        <p class="text-xs text-neutral-500 mt-0.5">Siswa mengerjakan ujian secara tertib di dalam lingkungan layar penuh.</p>
                    </div>
                @endif
            </div>

            @if ($activityLogs->count() > 0)
                <button
                    type="button"
                    @click="showAllLogs = !showAllLogs"
                    class="text-xs font-bold text-accent-700 hover:text-accent-800 transition cursor-pointer self-start sm:self-auto"
                >
                    <span x-show="!showAllLogs">Lihat Timeline Lengkap ({{ $activityLogs->count() }} Event)</span>
                    <span x-show="showAllLogs">Sembunyikan Timeline</span>
                </button>
            @endif
        </div>

        @if ($activityLogs->count() > 0)
            <div x-show="showAllLogs" class="p-5 border-t border-neutral-100 space-y-3 bg-neutral-50/50 max-h-80 overflow-y-auto">
                @foreach ($activityLogs as $log)
                    <div class="p-3 rounded-lg border border-neutral-200 bg-white flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs">
                        <div class="space-y-1">
                            <div class="flex items-center gap-2">
                                <span class="px-2 py-0.5 rounded font-mono font-bold text-[10px] uppercase bg-danger-100 text-danger-800">
                                    {{ $log->event_type }}
                                </span>
                                <span class="font-semibold text-neutral-800">{{ $log->description }}</span>
                            </div>
                            @if (! empty($log->payload))
                                <div class="text-[10px] text-neutral-400 font-mono">
                                    Detail: {{ json_encode($log->payload, JSON_UNESCAPED_SLASHES) }}
                                </div>
                            @endif
                        </div>
                        <span class="text-neutral-400 font-mono text-[11px] whitespace-nowrap">
                            {{ $log->created_at ? $log->created_at->format('H:i:s') : '-' }}
                        </span>
                    </div>
                @endforeach
            </div>
        @endif
    </div>

    <!-- Formulir Koreksi Jawaban Essay -->
    <div class="space-y-6">
        <div class="flex items-center justify-between border-b border-neutral-200 pb-2">
            <h2 class="text-lg font-bold text-neutral-900">Daftar Butir Soal Essay ({{ $essayAnswers->count() }} Butir)</h2>
            <span class="text-xs text-neutral-500 font-medium">Beri nilai antara 0 sampai poin maksimal soal</span>
        </div>

        @forelse ($essayAnswers as $index => $answer)
            @php
                $soal = $answer->soal;
                $maxPoin = $maxPoints[$answer->id] ?? (float) $soal->poin;
                $dynService = app(\App\Services\DynamicQuestionService::class);
                $renderedParams = is_array($answer->rendered_params) ? $answer->rendered_params : [];
                $pertanyaanText = ($soal->isDynamic() && ! empty($renderedParams))
                    ? $dynService->renderText($soal->pertanyaan, $renderedParams)
                    : $soal->pertanyaan;
                $pembahasanText = ($soal->isDynamic() && ! empty($renderedParams) && ! empty($soal->pembahasan))
                    ? $dynService->renderText($soal->pembahasan, $renderedParams)
                    : $soal->pembahasan;
            @endphp
            <div
                wire:key="essay-answer-{{ $answer->id }}"
                class="bg-white rounded-xl border border-neutral-200 shadow-sm p-6 space-y-5"
            >
                <!-- Header Soal & Bobot Poin -->
                <div class="flex items-center justify-between border-b border-neutral-100 pb-3">
                    <div class="flex items-center gap-2">
                        <span class="w-7 h-7 rounded-lg bg-neutral-900 text-white font-bold text-xs flex items-center justify-center">
                            {{ $index + 1 }}
                        </span>
                        <span class="text-sm font-bold text-neutral-800">Soal Essay</span>
                        @if ($soal->isDynamic())
                            <span class="px-2 py-0.5 rounded text-[10px] font-bold uppercase bg-indigo-100 text-indigo-800">Dinamis</span>
                        @endif
                    </div>
                    <span class="text-xs font-semibold px-2.5 py-1 rounded bg-neutral-100 text-neutral-700">
                        Bobot Maksimal: <strong class="text-neutral-900">{{ number_format($maxPoin, 1) }}</strong> Poin
                    </span>
                </div>

                <!-- Pertanyaan Soal (KaTeX & Dukungan Bahasa Arab dir=auto) -->
                <div dir="auto" class="text-sm sm:text-base text-neutral-900 leading-relaxed math-content bg-neutral-50 p-4 rounded-lg border border-neutral-100">
                    {!! nl2br(e($pertanyaanText)) !!}
                </div>

                <!-- Pembahasan Guru (jika ada) -->
                @if (! empty($pembahasanText))
                    <div dir="auto" class="p-3 rounded-lg bg-primary-50/60 border border-primary-200 text-xs text-primary-900 space-y-1">
                        <span class="font-bold uppercase tracking-wider text-[10px] text-primary-800 block">Kunci / Panduan Penilaian Guru:</span>
                        <div class="math-content">{!! nl2br(e($pembahasanText)) !!}</div>
                    </div>
                @endif

                <!-- Lembar Jawaban Siswa (Mendukung Bahasa Arab dir=auto) -->
                <div class="space-y-1.5">
                    <label class="block text-xs font-bold text-neutral-700 uppercase tracking-wider">Jawaban Siswa:</label>
                    <div dir="auto" class="p-4 rounded-xl border border-neutral-300 bg-neutral-50 text-neutral-900 text-sm whitespace-pre-wrap font-sans min-h-[5rem]">
                        @if (trim($answer->jawaban_teks ?? '') !== '')
                            {{ $answer->jawaban_teks }}
                        @else
                            <span class="text-neutral-400 italic">Siswa tidak mengisi jawaban untuk butir essay ini.</span>
                        @endif
                    </div>
                </div>

                <!-- Input Nilai & Catatan Guru -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-4 pt-3 border-t border-neutral-100 items-start">
                    <!-- Input Skor -->
                    <div class="md:col-span-4 space-y-1">
                        <label class="block text-xs font-bold text-neutral-700">
                            Beri Nilai Skor (0 - {{ $maxPoin }}): <span class="text-danger-600">*</span>
                        </label>
                        <div class="flex items-center gap-2">
                            <input
                                type="number"
                                step="0.1"
                                min="0"
                                max="{{ $maxPoin }}"
                                wire:model="scores.{{ $answer->id }}"
                                class="w-full px-3 py-2 text-sm font-bold text-neutral-900 rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700"
                            >
                            <span class="text-xs text-neutral-500 font-semibold">/ {{ $maxPoin }}</span>
                        </div>
                        @error("scores.{$answer->id}")
                            <span class="text-xs text-danger-600 block">{{ $message }}</span>
                        @enderror
                    </div>

                    <!-- Input Catatan Guru -->
                    <div class="md:col-span-8 space-y-1">
                        <label class="block text-xs font-semibold text-neutral-700">
                            Catatan / Feedback untuk Siswa (Opsional):
                        </label>
                        <input
                            type="text"
                            wire:model="notes.{{ $answer->id }}"
                            placeholder="Tuliskan catatan evaluasi jawaban siswa..."
                            class="w-full px-3 py-2 text-xs rounded-lg border border-neutral-300 focus:outline-none focus:border-accent-700"
                        >
                    </div>
                </div>
            </div>
        @empty
            <div class="p-12 text-center bg-white rounded-xl border border-neutral-200 text-neutral-400">
                Ujian ini tidak memiliki butir soal bertipe essay.
            </div>
        @endforelse
    </div>

    <!-- Tombol Simpan Bawah -->
    @if ($essayAnswers->count() > 0 && auth()->user()?->canModule('koreksi_nilai', 'update'))
        <div class="flex justify-end pt-4">
            <button
                type="button"
                wire:click="saveGrades"
                wire:loading.attr="disabled"
                class="px-6 py-3 rounded-xl bg-accent-700 hover:bg-accent-800 text-white font-bold text-sm transition cursor-pointer shadow-md flex items-center gap-2 disabled:opacity-50"
            >
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span wire:loading.remove wire:target="saveGrades">Simpan Nilai Koreksi Essay</span>
                <span wire:loading wire:target="saveGrades">Menyimpan...</span>
            </button>
        </div>
    @endif
</div>
