<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-neutral-900 dark:text-white">Jadwal Piket Guru</h1>
            <p class="text-sm text-neutral-500 mt-0.5">Atur daftar guru piket harian (Senin s/d Jumat, disarankan 8 guru per hari) untuk mengabsen kehadiran global 21 kelas.</p>
        </div>
        <button
            type="button"
            wire:click="save"
            wire:loading.attr="disabled"
            class="inline-flex items-center justify-center px-5 py-2.5 rounded-xl bg-primary hover:bg-primary-700 text-white text-sm font-semibold shadow-sm transition cursor-pointer disabled:opacity-60"
        >
            <span wire:loading.remove wire:target="save">Simpan Jadwal {{ $selectedHariLabel }}</span>
            <span wire:loading wire:target="save">Menyimpan...</span>
        </button>
    </div>

    @if (session('success'))
        <div class="p-3.5 rounded-xl bg-emerald-50 dark:bg-emerald-950/40 border border-emerald-200 dark:border-emerald-800 text-emerald-800 dark:text-emerald-200 text-sm font-medium">
            {{ session('success') }}
        </div>
    @endif

    <!-- Tab Hari Senin - Jumat -->
    <div class="flex flex-wrap gap-2">
        @foreach ($hariLabels as $hariNum => $hariName)
            @php
                $count = (int) ($countsByHari[$hariNum] ?? 0);
                $isActive = $selectedHari === $hariNum;
            @endphp
            <button
                type="button"
                wire:click="selectHari({{ $hariNum }})"
                class="px-4 py-2.5 rounded-xl text-sm font-semibold border transition cursor-pointer flex items-center gap-2 {{ $isActive ? 'bg-primary text-white border-primary shadow-sm' : 'bg-white dark:bg-neutral-900 text-neutral-700 dark:text-neutral-200 border-neutral-200 dark:border-neutral-700 hover:bg-neutral-50 dark:hover:bg-neutral-800' }}"
            >
                <span>{{ $hariName }}</span>
                <span class="px-2 py-0.5 rounded-full text-[11px] font-bold {{ $isActive ? 'bg-white/20 text-white' : 'bg-neutral-100 dark:bg-neutral-800 text-neutral-600 dark:text-neutral-300' }}">
                    {{ $count }}
                </span>
            </button>
        @endforeach
    </div>

    <!-- Daftar Guru -->
    <div class="bg-white dark:bg-neutral-900 rounded-2xl border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="p-4 border-b border-neutral-100 dark:border-neutral-800 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
            <div class="text-sm font-semibold text-neutral-800 dark:text-neutral-100">
                Terpilih untuk hari <span class="text-primary">{{ $selectedHariLabel }}</span>:
                <span class="px-2 py-0.5 rounded-lg bg-primary-50 text-primary-700 dark:bg-primary-950/50 dark:text-primary-300 font-bold ml-1">
                    {{ count($selectedGuruIds) }} guru
                </span>
            </div>
            <input
                type="text"
                wire:model.live.debounce.300ms="search"
                placeholder="Cari nama atau NIP guru..."
                class="w-full sm:w-72 px-3.5 py-2 rounded-xl border border-neutral-300 dark:border-neutral-700 bg-white dark:bg-neutral-800 text-sm text-neutral-900 dark:text-white focus:outline-none focus:ring-2 focus:ring-primary/40"
            />
        </div>

        <div class="p-4 grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
            @forelse ($gurus as $guru)
                @php $checked = in_array($guru->id, $selectedGuruIds, true); @endphp
                <label
                    class="flex items-start gap-3 p-3 rounded-xl border cursor-pointer transition {{ $checked ? 'border-primary bg-primary-50/70 dark:bg-primary-950/30' : 'border-neutral-200 dark:border-neutral-800 hover:bg-neutral-50 dark:hover:bg-neutral-800/60' }}"
                >
                    <input
                        type="checkbox"
                        wire:click="toggleGuru({{ $guru->id }})"
                        @checked($checked)
                        class="mt-0.5 h-4 w-4 rounded border-neutral-300 text-primary focus:ring-primary"
                    />
                    <div class="min-w-0">
                        <p class="text-sm font-semibold text-neutral-900 dark:text-white truncate">{{ $guru->name }}</p>
                        <p class="text-xs text-neutral-500 truncate">{{ $guru->nomor_induk ?: $guru->email }}</p>
                    </div>
                </label>
            @empty
                <div class="col-span-full py-10 text-center text-sm text-neutral-500">
                    Tidak ada guru aktif yang cocok dengan pencarian.
                </div>
            @endforelse
        </div>
    </div>
</div>
