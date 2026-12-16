@extends('layouts.portal')

@section('content')
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs text-neutral-500 font-semibold">Rata-rata CBT Sekolah</div>
            <div class="text-2xl font-black mt-1 text-blue-600">{{ $summary['avg_score'] ?? '-' }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs text-neutral-500 font-semibold">Rata-rata Integritas</div>
            <div class="text-2xl font-black mt-1 text-emerald-600">{{ $summary['avg_integritas'] ?? '-' }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs text-neutral-500 font-semibold">Total Kelas / Siswa</div>
            <div class="text-2xl font-black mt-1">{{ $summary['total_kelas'] }} / {{ $summary['total_siswa'] }}</div>
        </div>
        <div class="p-4 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800">
            <div class="text-xs text-neutral-500 font-semibold">Supervisi Belum Direspon</div>
            <div class="text-2xl font-black mt-1 text-amber-600">{{ $summary['open_supervision_count'] }}</div>
        </div>
    </div>

    @if (! empty($warnings['low_score_classes']) || ! empty($warnings['high_violation_classes']))
        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            @if (! empty($warnings['low_score_classes']))
                <div class="p-4 rounded-2xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-800">
                    <h3 class="font-bold text-sm text-rose-800 dark:text-rose-200">Early Warning: Kelas Nilai Ekstrem Rendah</h3>
                    <ul class="mt-2 space-y-1 text-xs text-rose-700 dark:text-rose-300">
                        @foreach ($warnings['low_score_classes'] as $w)
                            <li>• {{ $w['nama'] }} (Rata-rata: {{ $w['avg_score'] }})</li>
                        @endforeach
                    </ul>
                </div>
            @endif
            @if (! empty($warnings['high_violation_classes']))
                <div class="p-4 rounded-2xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-800">
                    <h3 class="font-bold text-sm text-amber-800 dark:text-amber-200">Early Warning: Pelanggaran Tinggi</h3>
                    <ul class="mt-2 space-y-1 text-xs text-amber-700 dark:text-amber-300">
                        @foreach ($warnings['high_violation_classes'] as $w)
                            <li>• {{ $w['nama'] }} ({{ $w['total_violations'] }} pelanggaran)</li>
                        @endforeach
                    </ul>
                </div>
            @endif
        </div>
    @endif

    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800 font-bold text-base">
            Catatan Supervisi Pengawas Pembina &amp; Tindak Lanjut
        </div>
        <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
            @forelse ($notes as $note)
                <div class="p-5 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 text-[11px] font-bold uppercase">{{ $note->kategori }}</span>
                            <h3 class="font-bold text-sm mt-1">{{ $note->judul }}</h3>
                            <p class="text-[11px] text-neutral-400">Dari: {{ $note->pengawas?->name ?? 'Pengawas' }} • {{ $note->created_at?->format('d M Y H:i') }}</p>
                        </div>
                        <span class="px-2.5 py-1 rounded-lg text-xs font-bold {{ $note->status === 'selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                            {{ ucfirst($note->status) }}
                        </span>
                    </div>
                    <p class="text-sm text-neutral-700 dark:text-neutral-300">{{ $note->catatan_pengawas }}</p>

                    <form method="POST" action="{{ route('portal.kepala-sekolah.supervision.respond', $note) }}" class="space-y-2 pt-2">
                        @csrf
                        <textarea name="respon_kepala_sekolah" rows="2" required placeholder="Tulis respon / tindak lanjut Kepala Sekolah..." class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-neutral-50 dark:bg-neutral-800 text-xs sm:text-sm">{{ $note->respon_kepala_sekolah }}</textarea>
                        <div class="flex items-center gap-2">
                            <select name="status" class="px-3 py-1.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                                <option value="ditindaklanjuti" @selected($note->status === 'ditindaklanjuti')>Ditindaklanjuti</option>
                                <option value="selesai" @selected($note->status === 'selesai')>Selesai</option>
                            </select>
                            <button type="submit" class="px-4 py-1.5 rounded-xl bg-blue-600 text-white text-xs font-bold cursor-pointer">Kirim Respon</button>
                        </div>
                    </form>
                </div>
            @empty
                <div class="p-6 text-center text-xs text-neutral-500">Belum ada catatan supervisi dari Pengawas Pembina.</div>
            @endforelse
        </div>
    </div>
@endsection
