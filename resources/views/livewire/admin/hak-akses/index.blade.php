<div class="space-y-6">
    <!-- Header -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h1 class="text-xl font-bold text-neutral-900 dark:text-white">Pengaturan Hak Akses (CRUD) per Role</h1>
            <p class="text-xs text-neutral-500 dark:text-neutral-400 mt-0.5">
                Atur checklist <strong>Create, Read, Update, Delete</strong> untuk setiap peran secara fleksibel. Peran <strong>Administrator</strong> selalu memiliki akses penuh.
            </p>
        </div>
    </div>

    <!-- Pilih Role -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 p-4 space-y-3">
        <div class="text-[11px] font-bold uppercase tracking-wider text-neutral-500">Pilih Peran (Role)</div>
        <div class="flex flex-wrap gap-2">
            @foreach ($roles as $roleKey => $roleLabel)
                <button
                    type="button"
                    wire:click="selectRole(@js($roleKey))"
                    class="px-3 py-2 rounded-xl text-xs font-semibold border transition cursor-pointer {{ $selectedRole === $roleKey ? 'bg-[#1e3a5f] text-white border-[#1e3a5f] shadow-sm' : 'bg-neutral-50 dark:bg-neutral-800 text-neutral-700 dark:text-neutral-200 border-neutral-200 dark:border-neutral-700 hover:bg-neutral-100' }}"
                >
                    {{ $roleLabel }}
                </button>
            @endforeach
        </div>
    </div>

    <!-- Tabel Matriks CRUD -->
    <div class="rounded-2xl bg-white dark:bg-neutral-900 border border-neutral-200 dark:border-neutral-800 overflow-hidden">
        <div class="px-5 py-4 border-b border-neutral-200 dark:border-neutral-800 flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-sm font-bold text-neutral-900 dark:text-white">Matriks Akses: {{ $selectedRoleLabel }}</h2>
                <p class="text-[11px] text-neutral-500">Guru multi-peran otomatis mendapatkan gabungan (OR) dari semua peran aktif yang dimilikinya.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <button type="button" wire:click="grantAll" class="px-3 py-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 font-semibold cursor-pointer">
                    Pilih Semua
                </button>
                <button type="button" wire:click="grantReadOnly" class="px-3 py-1.5 rounded-lg border border-sky-200 bg-sky-50 text-sky-700 hover:bg-sky-100 font-semibold cursor-pointer">
                    Hanya Baca (R)
                </button>
                <button type="button" wire:click="resetDefault" wire:confirm="Kembalikan hak akses {{ $selectedRoleLabel }} ke default?" class="px-3 py-1.5 rounded-lg border border-neutral-300 text-neutral-700 hover:bg-neutral-100 font-semibold cursor-pointer">
                    Reset Default
                </button>
            </div>
        </div>

        <form wire:submit="save">
            <div class="overflow-x-auto">
                <table class="w-full text-xs text-left">
                    <thead class="bg-[#1e3a5f] text-white uppercase text-[11px]">
                        <tr>
                            <th class="px-5 py-3">Modul / Fitur</th>
                            <th class="px-4 py-3 text-center w-28">Create (C)</th>
                            <th class="px-4 py-3 text-center w-28">Read (R)</th>
                            <th class="px-4 py-3 text-center w-28">Update (U)</th>
                            <th class="px-4 py-3 text-center w-28">Delete (D)</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-neutral-100 dark:divide-neutral-800">
                        @php $lastGroup = null; @endphp
                        @foreach ($modules as $moduleKey => $meta)
                            @if (($meta['group'] ?? '') !== $lastGroup)
                                @php $lastGroup = $meta['group'] ?? ''; @endphp
                                <tr class="bg-neutral-100/90 dark:bg-neutral-800/80">
                                    <td colspan="5" class="px-5 py-2 text-[11px] font-bold uppercase tracking-wider text-[#1e3a5f] dark:text-sky-300">
                                        {{ $lastGroup }}
                                    </td>
                                </tr>
                            @endif
                            <tr class="hover:bg-neutral-50/70 dark:hover:bg-neutral-800/40">
                                <td class="px-5 py-3">
                                    <div class="font-bold text-neutral-900 dark:text-white">{{ $meta['label'] }}</div>
                                    <div class="text-[11px] text-neutral-500 mt-0.5">{{ $meta['desc'] }}</div>
                                </td>
                                @foreach (['create', 'read', 'update', 'delete'] as $action)
                                    <td class="px-4 py-3 text-center">
                                        <input
                                            type="checkbox"
                                            wire:model="permissions.{{ $moduleKey }}.{{ $action }}"
                                            class="h-4.5 w-4.5 rounded border-neutral-300 text-[#1e3a5f] focus:ring-[#1e3a5f] cursor-pointer"
                                        >
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="px-5 py-4 border-t border-neutral-200 dark:border-neutral-800 flex justify-end">
                <button type="submit" class="px-5 py-2.5 rounded-xl bg-[#1e3a5f] hover:bg-[#162d4b] text-white text-xs font-semibold cursor-pointer">
                    Simpan Perubahan Hak Akses
                </button>
            </div>
        </form>
    </div>
</div>
