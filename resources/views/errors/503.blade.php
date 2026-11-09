@extends('errors.illustrated')

@section('title', 'Pemeliharaan Sistem - 503')
@section('code', '503')
@section('badge-text', 'Kesalahan 503 • Pemeliharaan Sistem')
@section('badge-color', 'warning')

@section('headline')
Sistem CBT Sedang Ditingkatkan
@endsection

@section('message')
Server asesmen CBT saat ini sedang menjalani proses pemeliharaan berkala atau peningkatan kapasitas jaringan demi kelancaran ujian.
@endsection

@section('system-info')
Layanan asesmen akan segera kembali online dalam beberapa saat. Harap tunggu instruksi lebih lanjut dari pengawas ruang ujian.
@endsection

@section('extra-actions')
<button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-700 transition shadow-xs cursor-pointer">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
    </svg>
    <span>Cek Status Server</span>
</button>
@endsection
