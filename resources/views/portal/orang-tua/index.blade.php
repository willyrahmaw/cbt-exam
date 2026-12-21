@extends('layouts.portal')

@section('content')
    @if (! $student)
        <div class="max-w-md mx-auto rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-6 space-y-4 shadow-sm">
            <h2 class="text-lg font-bold">Pantau Nilai &amp; Karakter Anak</h2>
            <p class="text-xs text-neutral-500">Masukkan NIS / Nomor Peserta anak dan PIN Akses Orang Tua (default: NIS anak jika PIN belum diatur).</p>

            <form method="POST" action="{{ route('portal.orang-tua.login') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">NIS / Nomor Peserta Anak</label>
                    <input type="text" name="identifier" required class="w-full px-3 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">PIN / Kode Akses</label>
                    <input type="password" name="pin" required class="w-full px-3 py-2.5 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm">
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white font-bold text-sm cursor-pointer">
                    Lihat Nilai Anak
                </button>
            </form>
        </div>
    @else
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4">
            <div>
                <h2 class="font-bold text-base">{{ $student->name }}</h2>
                <p class="text-xs text-neutral-500">NIS: {{ $student->nomor_induk ?? '-' }} • No. Peserta: {{ $student->nomor_peserta ?? '-' }} • Kelas: {{ $student->kelas?->nama ?? '-' }}</p>
            </div>
            <form method="POST" action="{{ route('portal.orang-tua.logout') }}">
                @csrf
                <button type="submit" class="px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 text-xs font-bold cursor-pointer">Ganti Siswa / Keluar</button>
            </form>
        </div>

        <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 space-y-3">
            <div class="flex items-center justify-between">
                <h3 class="font-bold text-sm">Rekap Kehadiran Anak (Dari Absen Piket)</h3>
                <span class="text-xs text-neutral-500">Total tercatat: <strong>{{ $attendanceSummary['total'] ?? 0 }} hari</strong></span>
            </div>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-center text-xs">
                <div class="p-3 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 border border-emerald-200 dark:border-emerald-900">
                    <div class="text-emerald-700 dark:text-emerald-300 font-semibold">Hadir (H)</div>
                    <div class="text-xl font-black text-emerald-800 dark:text-emerald-200 mt-0.5">{{ $attendanceSummary['H'] ?? 0 }}</div>
                </div>
                <div class="p-3 rounded-xl bg-amber-50 dark:bg-amber-950/30 border border-amber-200 dark:border-amber-900">
                    <div class="text-amber-700 dark:text-amber-300 font-semibold">Sakit (S)</div>
                    <div class="text-xl font-black text-amber-800 dark:text-amber-200 mt-0.5">{{ $attendanceSummary['S'] ?? 0 }}</div>
                </div>
                <div class="p-3 rounded-xl bg-blue-50 dark:bg-blue-950/30 border border-blue-200 dark:border-blue-900">
                    <div class="text-blue-700 dark:text-blue-300 font-semibold">Izin (I)</div>
                    <div class="text-xl font-black text-blue-800 dark:text-blue-200 mt-0.5">{{ $attendanceSummary['I'] ?? 0 }}</div>
                </div>
                <div class="p-3 rounded-xl bg-rose-50 dark:bg-rose-950/30 border border-rose-200 dark:border-rose-900">
                    <div class="text-rose-700 dark:text-rose-300 font-semibold">Alpa (A)</div>
                    <div class="text-xl font-black text-rose-800 dark:text-rose-200 mt-0.5">{{ $attendanceSummary['A'] ?? 0 }}</div>
                </div>
            </div>
            @if ($recentAbsences->isNotEmpty())
                <div class="pt-2 border-t border-neutral-100 dark:border-neutral-800 text-xs space-y-1">
                    <div class="font-semibold text-neutral-600 dark:text-neutral-300">Riwayat Ketidakhadiran Terakhir:</div>
                    @foreach ($recentAbsences as $abs)
                        <div class="flex items-center justify-between gap-2 text-neutral-600 dark:text-neutral-400">
                            <span>{{ $abs->header?->tanggal?->translatedFormat('d M Y') ?? '-' }} &bull; <strong>{{ \App\Models\AbsensiPiketDetail::STATUS_OPTIONS[$abs->status] ?? $abs->status }}</strong></span>
                            <span class="truncate">{{ $abs->keterangan ?: '-' }}</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">Riwayat Nilai Ujian CBT</div>
                <div class="overflow-x-auto">
                    <table class="w-full text-xs text-left">
                        <thead class="bg-neutral-50 dark:bg-neutral-800/70">
                            <tr>
                                <th class="px-4 py-2.5">Ujian / Mapel</th>
                                <th class="px-4 py-2.5 text-center">Nilai</th>
                                <th class="px-4 py-2.5 text-center">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                            @forelse ($attempts as $att)
                                <tr>
                                    <td class="px-4 py-2.5">
                                        <div class="font-semibold">{{ $att->ujian?->judul ?? '-' }}</div>
                                        <div class="text-[11px] text-neutral-400">{{ $att->ujian?->mataPelajaran?->nama ?? '-' }}</div>
                                    </td>
                                    <td class="px-4 py-2.5 text-center font-black text-blue-600">{{ $att->score_total }}</td>
                                    <td class="px-4 py-2.5 text-center">{{ ucfirst($att->status) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="px-4 py-6 text-center text-neutral-500">Belum ada ujian selesai.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
                <div class="px-5 py-3.5 border-b border-neutral-100 dark:border-neutral-800 font-bold text-sm">Rapor Karakter Saat Ujian</div>
                <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                    @forelse ($characterReports as $rep)
                        <div class="p-4 space-y-2 text-xs">
                            <div class="flex items-center justify-between">
                                <span class="font-bold">{{ $rep->ujian?->judul ?? '-' }}</span>
                                <span class="px-2 py-0.5 rounded bg-emerald-100 dark:bg-emerald-950/40 text-emerald-700 dark:text-emerald-300 font-bold">{{ $rep->predikat }} ({{ $rep->integritas }})</span>
                            </div>
                            <div class="grid grid-cols-4 gap-2 text-center">
                                <div class="p-1.5 rounded bg-neutral-50 dark:bg-neutral-800">Jujur: <strong>{{ $rep->kejujuran }}</strong></div>
                                <div class="p-1.5 rounded bg-neutral-50 dark:bg-neutral-800">Disiplin: <strong>{{ $rep->kedisiplinan }}</strong></div>
                                <div class="p-1.5 rounded bg-neutral-50 dark:bg-neutral-800">T.Jawab: <strong>{{ $rep->tanggung_jawab }}</strong></div>
                                <div class="p-1.5 rounded bg-neutral-50 dark:bg-neutral-800">Integritas: <strong>{{ $rep->integritas }}</strong></div>
                            </div>
                            <p class="text-neutral-600 dark:text-neutral-300">{{ $rep->catatan_manual ?: $rep->catatan_deskripsi }}</p>
                        </div>
                    @empty
                        <div class="p-6 text-center text-xs text-neutral-500">Belum ada rapor karakter.</div>
                    @endforelse
                </div>
            </div>
        </div>
    @endif
@endsection
