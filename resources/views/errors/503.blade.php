@extends('errors.illustrated')

@section('title', 'Pemeliharaan Sistem CBT - 503')
@section('code', '503')
@section('badge-text', 'Kesalahan 503 • Pemeliharaan Sistem (Maintenance)')

@section('headline')
Sistem CBT Sedang Ditingkatkan
@endsection

@section('message')
Server asesmen CBT saat ini sedang menjalani proses pemeliharaan berkala atau peningkatan kapasitas infrastruktur jaringan demi kelancaran pengerjaan ujian.
@endsection

@section('system-info')
Layanan asesmen akan segera kembali online dalam beberapa saat. Harap tunggu instruksi lebih lanjut dari pengawas ruang atau panitia CBT.
@endsection

@section('extra-actions')
<button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md font-semibold hover:bg-secondary-container transition-all shadow-sm flex items-center gap-2 cursor-pointer">
    <span class="material-symbols-outlined text-[18px]">refresh</span>
    <span>Cek Status Server</span>
</button>
@endsection
