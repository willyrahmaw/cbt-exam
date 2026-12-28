@extends('layouts.evoting')

@section('headerActions')
    <form
        method="POST"
        action="{{ route('evoting.logout') }}"
        class="shrink-0"
        x-data
        @submit.prevent="
            if (window.Swal) {
                window.Swal.fire({
                    title: 'Keluar dari Bilik Suara?',
                    text: 'Pilihan Anda belum disimpan. Anda tetap bisa masuk kembali selama belum memilih.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Ya, Keluar',
                    cancelButtonText: 'Batal',
                    confirmButtonColor: '#e11d48'
                }).then((res) => { if (res.isConfirmed) $el.submit(); });
            } else {
                $el.submit();
            }
        "
    >
        @csrf
        <button type="submit" class="px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 active:scale-[0.99] text-white text-xs font-bold cursor-pointer shadow-xs transition">
            Keluar
        </button>
    </form>
@endsection

@section('content')
    <div class="max-w-6xl mx-auto px-4 sm:px-6 py-6 sm:py-8 space-y-6" x-data="{ detail: null }">
        <!-- Header Ringkas Terpusat -->
        <div class="pb-4 border-b border-neutral-200 dark:border-neutral-800">
            <h1 class="text-lg sm:text-2xl font-black tracking-tight text-neutral-900 dark:text-white leading-tight">
                {{ $event->judul }}
            </h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-1">
                Pemilih: <strong class="text-neutral-800 dark:text-neutral-200">{{ $voter->name }}</strong>@if ($voter->kelas) &bull; {{ $voter->kelas->nama }}@endif
                &bull; Pilih <strong>1 pasangan calon</strong>.
            </p>
        </div>

        @if (session('error'))
            <div class="px-4 py-3 rounded-2xl bg-rose-50 dark:bg-rose-950/40 border border-rose-200 dark:border-rose-900 text-rose-700 dark:text-rose-300 text-xs font-bold text-center">
                {{ session('error') }}
            </div>
        @endif

        <!-- Grid Surat Suara Adaptif & Terpusat (Rapi untuk 2, 3, atau 4+ Paslon) -->
        @php
            $ballotCount = $kandidats->count() + ($event->allow_abstain ? 1 : 0);
            $gridClass = $ballotCount === 2
                ? 'grid grid-cols-1 md:grid-cols-2 gap-6 max-w-3xl mx-auto'
                : 'grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6';
        @endphp
        <div class="{{ $gridClass }}">
            @forelse ($kandidats as $kandidat)
                <article class="group bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 hover:border-primary rounded-3xl overflow-hidden shadow-sm hover:shadow-xl transition-all duration-200 flex flex-col">
                    <!-- Foto + Nomor Urut Melayang -->
                    <div class="relative bg-neutral-100 dark:bg-neutral-800 aspect-[4/3] overflow-hidden">
                        @if ($kandidat->foto_path)
                            <img src="{{ asset('storage/' . $kandidat->foto_path) }}" alt="{{ $kandidat->displayName() }}" class="w-full h-full object-cover object-top group-hover:scale-[1.03] transition-transform duration-300">
                        @else
                            <div class="w-full h-full flex flex-col items-center justify-center text-neutral-400 gap-1">
                                <svg class="w-12 h-12 opacity-40" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/>
                                </svg>
                                <span class="text-[11px] font-bold">Belum Ada Foto</span>
                            </div>
                        @endif

                        <div class="absolute top-3.5 left-3.5 w-12 h-12 rounded-2xl bg-primary text-white font-black text-2xl flex items-center justify-center shadow-lg ring-4 ring-white/90 dark:ring-neutral-900/90">
                            {{ $kandidat->no_urut }}
                        </div>
                    </div>

                    <!-- Identitas Paslon -->
                    <div class="p-5 flex-1 flex flex-col gap-3">
                        <div class="space-y-2 text-center">
                            <div>
                                <div class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Ketua</div>
                                <h2 class="text-base font-black text-neutral-900 dark:text-white leading-snug">
                                    {{ $kandidat->nama_ketua }}
                                </h2>
                                @if ($kandidat->kelas_ketua)
                                    <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-neutral-100 dark:bg-neutral-800 text-[10px] font-bold text-neutral-600 dark:text-neutral-300">
                                        {{ $kandidat->kelas_ketua }}
                                    </span>
                                @endif
                            </div>

                            @if ($kandidat->nama_wakil)
                                <div class="pt-1.5 border-t border-dashed border-neutral-200 dark:border-neutral-800">
                                    <div class="text-[10px] font-bold uppercase tracking-widest text-neutral-400">Wakil Ketua</div>
                                    <div class="text-sm font-bold text-neutral-800 dark:text-neutral-200 leading-snug">
                                        {{ $kandidat->nama_wakil }}
                                    </div>
                                    @if ($kandidat->kelas_wakil)
                                        <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-neutral-100 dark:bg-neutral-800 text-[10px] font-bold text-neutral-600 dark:text-neutral-300">
                                            {{ $kandidat->kelas_wakil }}
                                        </span>
                                    @endif
                                </div>
                            @endif
                        </div>

                        @if ($kandidat->tagline)
                            <p class="text-[11px] italic text-center text-primary dark:text-primary-400 leading-snug">
                                &ldquo;{{ $kandidat->tagline }}&rdquo;
                            </p>
                        @endif

                        <!-- Tombol Aksi -->
                        <div class="mt-auto pt-3 grid grid-cols-1 gap-2">
                            <form
                                method="POST"
                                action="{{ route('evoting.vote') }}"
                                @submit.prevent="
                                    if (window.Swal) {
                                        window.Swal.fire({
                                            title: 'Konfirmasi Pilihan Anda',
                                            html: 'Anda akan memilih <strong>Paslon No. {{ $kandidat->no_urut }}</strong><br>({{ addslashes($kandidat->displayName()) }}).<br><br><small>Pilihan bersifat <b>final</b> dan tidak dapat diubah.</small>',
                                            icon: 'question',
                                            showCancelButton: true,
                                            confirmButtonText: 'Ya, Saya Yakin Pilih!',
                                            cancelButtonText: 'Batal',
                                            confirmButtonColor: '#2563eb'
                                        }).then((res) => { if (res.isConfirmed) $el.submit(); });
                                    } else {
                                        $el.submit();
                                    }
                                "
                            >
                                @csrf
                                <input type="hidden" name="kandidat_id" value="{{ $kandidat->id }}">
                                <button type="submit" class="w-full py-3.5 rounded-2xl bg-primary hover:bg-primary-700 active:scale-[0.99] text-white text-sm font-black uppercase tracking-wider shadow-md shadow-primary/20 cursor-pointer transition">
                                    Pilih No. {{ $kandidat->no_urut }}
                                </button>
                            </form>

                            <button
                                type="button"
                                @click="detail = {{ \Illuminate\Support\Js::from([
                                    'no' => $kandidat->no_urut,
                                    'nama' => $kandidat->displayName(),
                                    'visi' => $kandidat->visi ?: 'Belum diisi.',
                                    'misi' => $kandidat->misi ?: 'Belum diisi.',
                                    'tagline' => $kandidat->tagline ?: '',
                                ]) }}"
                                class="w-full py-2.5 rounded-2xl border border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800 text-xs font-bold text-neutral-600 dark:text-neutral-300 cursor-pointer transition"
                            >
                                Lihat Visi &amp; Misi
                            </button>
                        </div>
                    </div>
                </article>
            @empty
                <div class="w-full bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 rounded-2xl p-10 text-center text-sm text-neutral-500">
                    Belum ada pasangan calon yang terdaftar pada pemilihan ini.
                </div>
            @endforelse

            @if ($event->allow_abstain)
                <article class="bg-white dark:bg-neutral-900 border-2 border-dashed border-neutral-300 dark:border-neutral-700 hover:border-neutral-500 rounded-3xl overflow-hidden shadow-xs flex flex-col justify-between p-6 text-center gap-4">
                    <div class="space-y-2 my-auto py-8">
                        <div class="w-16 h-16 mx-auto rounded-2xl bg-neutral-100 dark:bg-neutral-800 border-2 border-neutral-300 dark:border-neutral-600 flex items-center justify-center text-neutral-400 font-black text-2xl">
                            &mdash;
                        </div>
                        <h2 class="text-lg font-black text-neutral-800 dark:text-neutral-200">Kotak Kosong / Abstain</h2>
                        <p class="text-xs text-neutral-500">
                            Pilih opsi ini jika Anda tidak memilih pasangan calon mana pun.
                        </p>
                    </div>
                    <form
                        method="POST"
                        action="{{ route('evoting.vote') }}"
                        @submit.prevent="
                            if (window.Swal) {
                                window.Swal.fire({
                                    title: 'Konfirmasi Kotak Kosong',
                                    html: 'Anda akan memilih <strong>Kotak Kosong / Abstain</strong>.<br><br><small>Pilihan bersifat <b>final</b> dan tidak dapat diubah.</small>',
                                    icon: 'question',
                                    showCancelButton: true,
                                    confirmButtonText: 'Ya, Saya Yakin',
                                    cancelButtonText: 'Batal',
                                    confirmButtonColor: '#475569'
                                }).then((res) => { if (res.isConfirmed) $el.submit(); });
                            } else {
                                $el.submit();
                            }
                        "
                    >
                        @csrf
                        <input type="hidden" name="kandidat_id" value="abstain">
                        <button type="submit" class="w-full py-3.5 rounded-2xl bg-neutral-700 hover:bg-neutral-800 text-white text-sm font-black uppercase tracking-wider cursor-pointer transition">
                            Pilih Kotak Kosong
                        </button>
                    </form>
                </article>
            @endif
        </div>

        <!-- Modal Visi & Misi -->
        <div
            x-show="detail !== null"
            style="display: none;"
            class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 backdrop-blur-xs p-4"
            @keydown.escape.window="detail = null"
        >
            <div class="w-full max-w-lg bg-white dark:bg-neutral-900 rounded-3xl border border-neutral-200 dark:border-neutral-800 shadow-2xl p-6 space-y-4 max-h-[85vh] overflow-y-auto" @click.outside="detail = null">
                <div class="flex items-start justify-between gap-3 border-b border-neutral-100 dark:border-neutral-800 pb-3">
                    <div>
                        <span class="inline-block px-2.5 py-0.5 rounded-full bg-primary/10 text-primary text-[11px] font-black">
                            Paslon No. <span x-text="detail?.no"></span>
                        </span>
                        <h3 class="text-base font-black text-neutral-900 dark:text-white mt-1" x-text="detail?.nama"></h3>
                    </div>
                    <button type="button" @click="detail = null" class="text-neutral-400 hover:text-neutral-600 text-2xl leading-none cursor-pointer">&times;</button>
                </div>

                <div class="space-y-3 text-sm">
                    <div>
                        <div class="text-xs font-black uppercase tracking-wider text-neutral-500 mb-1">Visi</div>
                        <p class="text-neutral-800 dark:text-neutral-200 whitespace-pre-line leading-relaxed" x-text="detail?.visi"></p>
                    </div>
                    <div>
                        <div class="text-xs font-black uppercase tracking-wider text-neutral-500 mb-1">Misi</div>
                        <p class="text-neutral-800 dark:text-neutral-200 whitespace-pre-line leading-relaxed" x-text="detail?.misi"></p>
                    </div>
                </div>

                <div class="pt-3 border-t border-neutral-100 dark:border-neutral-800 text-right">
                    <button type="button" @click="detail = null" class="px-5 py-2 rounded-xl bg-neutral-900 dark:bg-white dark:text-neutral-900 text-white text-xs font-bold cursor-pointer">
                        Tutup
                    </button>
                </div>
            </div>
        </div>
    </div>
@endsection
