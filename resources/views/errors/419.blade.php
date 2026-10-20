@extends('errors.illustrated')

@section('title', 'Sesi Halaman Kedaluwarsa - 419')
@section('code', '419')
@section('badge-text', 'Kesalahan 419 • Sesi Kedaluwarsa (Page Expired)')

@section('headline')
Sesi Halaman CBT Anda Telah Berakhir
@endsection

@section('message')
Demi menjaga integritas dan keamanan formulir ujian, token keamanan sesi (CSRF) Anda telah kedaluwarsa karena tidak ada aktivitas dalam waktu tertentu.
@endsection

@section('system-info')
Jawaban yang telah Anda klik dan simpan sebelumnya tetap tersimpan aman di server database. Cukup segarkan halaman untuk memulihkan sesi dan melanjutkan.
@endsection

@section('extra-actions')
<button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-lg bg-secondary text-on-secondary font-label-md text-label-md font-semibold hover:bg-secondary-container transition-all shadow-sm flex items-center gap-2 cursor-pointer">
    <span class="material-symbols-outlined text-[18px]">refresh</span>
    <span>Segarkan Sesi Halaman</span>
</button>
@endsection
