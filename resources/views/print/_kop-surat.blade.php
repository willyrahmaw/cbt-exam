@php
    $kopDinasLogo = $dinasLogo ?? (\App\Models\CbtSetting::get('dinas_logo') ?: null);
    $kopSchoolLogo = $schoolLogo ?? (\App\Models\CbtSetting::get('school_logo') ?: null);
    $kopHeaderPemerintah = $schoolHeaderPemerintah ?? \App\Models\CbtSetting::get('school_header_pemerintah', '');
    $kopHeaderDinas = $schoolHeaderDinas ?? \App\Models\CbtSetting::get('school_header_dinas', 'DINAS PENDIDIKAN');
    $kopSchoolName = $schoolName ?? \App\Models\CbtSetting::get('school_name', 'SMA Negeri 1 CBT Unggulan');
    $kopAksaraJawa = $schoolAksaraJawa ?? \App\Models\CbtSetting::get('school_aksara_jawa', '');
    $kopAddress = $schoolAddress ?? \App\Models\CbtSetting::get('school_address', 'Jl. Pendidikan No. 123, Kota Pelajar');
    $kopPhone = $schoolPhone ?? \App\Models\CbtSetting::get('school_phone', '');
    $kopFax = $schoolFax ?? \App\Models\CbtSetting::get('school_fax', '');
    $kopEmail = $schoolEmail ?? \App\Models\CbtSetting::get('school_email', '');
    $kopWebsite = $schoolWebsite ?? \App\Models\CbtSetting::get('school_website', '');
    $kopSubtitle = $subtitle ?? null;

    $telpFax = array_filter([
        !empty($kopPhone) ? 'Telepon: ' . $kopPhone : null,
        !empty($kopFax) ? 'Faksimile: ' . $kopFax : null,
    ]);
    $poselLaman = array_filter([
        !empty($kopEmail) ? 'Posel: ' . $kopEmail : null,
        !empty($kopWebsite) ? 'Laman: ' . $kopWebsite : null,
    ]);
@endphp

<div class="border-b-4 border-double border-neutral-900 pb-3 flex items-center justify-between gap-4 px-2">
    <div class="w-20 h-20 flex items-center justify-center shrink-0">
        @if (!empty($kopDinasLogo))
            <img src="{{ asset('storage/' . $kopDinasLogo) }}" alt="Logo Dinas Pendidikan" class="w-20 h-20 object-contain">
        @endif
    </div>

    <div class="text-center flex-1 leading-snug">
        @if (!empty($kopHeaderPemerintah))
            <p class="text-[10.5pt] font-bold uppercase tracking-wide text-neutral-900">{{ $kopHeaderPemerintah }}</p>
        @endif
        @if (!empty($kopHeaderDinas))
            <p class="text-[10.5pt] font-bold uppercase tracking-wide text-neutral-900">{{ $kopHeaderDinas }}</p>
        @endif
        @if (!empty($kopSubtitle))
            <p class="text-[10pt] font-bold uppercase tracking-wider text-neutral-800">{{ $kopSubtitle }}</p>
        @endif
        <h1 class="text-[15pt] font-black uppercase tracking-wide text-neutral-900">{{ $kopSchoolName }}</h1>
        @if (!empty($kopAksaraJawa))
            <div class="text-[11.5pt] text-neutral-900 mt-0.5" style="font-family: 'Noto Sans Javanese', 'Javanese Text', sans-serif;">{{ $kopAksaraJawa }}</div>
        @endif
        @if (!empty($kopAddress))
            <p class="text-[9.5pt] text-neutral-800 mt-0.5">{{ $kopAddress }}</p>
        @endif
        @if ($telpFax !== [] || $poselLaman !== [])
            <p class="text-[9pt] text-neutral-800">
                {{ implode(' • ', array_filter([implode(', ', $telpFax), implode(', ', $poselLaman)])) }}
            </p>
        @endif
    </div>

    <div class="w-20 h-20 flex items-center justify-center shrink-0">
        @if (!empty($kopSchoolLogo))
            <img src="{{ asset('storage/' . $kopSchoolLogo) }}" alt="Logo Sekolah" class="w-20 h-20 object-contain">
        @endif
    </div>
</div>
