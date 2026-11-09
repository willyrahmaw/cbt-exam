@extends('errors.illustrated')

@section('title', 'Gangguan Server - 500')
@section('code', '500')
@section('badge-text', 'Kesalahan 500 • Gangguan Server Internal')
@section('badge-color', 'danger')

@section('headline')
Terjadi Kendala pada Mesin Server CBT
@endsection

@section('message')
Server mengalami kendala saat memproses permintaan asesmen Anda. Sistem telah mencatat anomali ini untuk segera ditangani oleh teknisi.
@endsection

@section('system-info')
Jawaban ujian yang telah Anda kirimkan tersimpan aman di basis data server. Silakan muat ulang halaman atau laporkan ke pengawas jika kendala berlanjut.
@endsection

@section('extra-actions')
<button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-danger-600 text-white text-xs font-bold hover:bg-danger-700 transition shadow-xs cursor-pointer">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
    </svg>
    <span>Muat Ulang Halaman</span>
</button>
@endsection
