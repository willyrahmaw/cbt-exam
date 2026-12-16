@extends('layouts.portal')

@section('content')
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <div class="lg:col-span-5 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-5 space-y-4">
            <div>
                <h2 class="font-bold text-base">Kirim Catatan Pembinaan ke Kepala Sekolah</h2>
                <p class="text-xs text-neutral-500">Catatan supervisi akan langsung masuk ke dashboard Kepala Sekolah untuk ditindaklanjuti.</p>
            </div>
            <form method="POST" action="{{ route('portal.pengawas-pembina.supervision.store') }}" class="space-y-3">
                @csrf
                <div>
                    <label class="block text-xs font-semibold mb-1">Kategori</label>
                    <select name="kategori" class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                        <option value="pembinaan">Pembinaan Akademik</option>
                        <option value="integritas">Integritas &amp; Karakter</option>
                        <option value="akm">Rapor Pendidikan / AKM</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Judul Catatan</label>
                    <input type="text" name="judul" required class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs">
                </div>
                <div>
                    <label class="block text-xs font-semibold mb-1">Isi Catatan Pembinaan</label>
                    <textarea name="catatan_pengawas" rows="5" required class="w-full px-3 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-xs"></textarea>
                </div>
                <button type="submit" class="w-full py-2.5 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold cursor-pointer">
                    Kirim ke Kepala Sekolah
                </button>
            </form>
        </div>

        <div class="lg:col-span-7 rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
            <div class="px-5 py-4 border-b border-neutral-100 dark:border-neutral-800">
                <h2 class="font-bold text-base">Riwayat Catatan Pembinaan &amp; Respon Kepala Sekolah</h2>
            </div>
            <div class="divide-y divide-neutral-100 dark:divide-neutral-800">
                @forelse ($notes as $note)
                    <div class="p-4 space-y-2 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <span class="px-2 py-0.5 rounded bg-blue-100 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 text-[11px] font-bold uppercase">{{ $note->kategori }}</span>
                                <span class="font-bold text-sm ml-1.5">{{ $note->judul }}</span>
                            </div>
                            <span class="px-2.5 py-0.5 rounded-lg font-bold {{ $note->status === 'selesai' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">
                                {{ ucfirst($note->status) }}
                            </span>
                        </div>
                        <p class="text-neutral-600 dark:text-neutral-300">{{ $note->catatan_pengawas }}</p>
                        @if ($note->respon_kepala_sekolah)
                            <div class="p-2.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/30 text-emerald-800 dark:text-emerald-200 font-medium">
                                Respon KS: {{ $note->respon_kepala_sekolah }}
                            </div>
                        @endif
                    </div>
                @empty
                    <div class="p-8 text-center text-xs text-neutral-500">Belum ada catatan pembinaan yang dikirim.</div>
                @endforelse
            </div>
        </div>
    </div>
@endsection
