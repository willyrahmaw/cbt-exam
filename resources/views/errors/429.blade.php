@extends('errors.illustrated')

@section('title', 'Terlalu Banyak Permintaan - 429')
@section('code', '429')
@section('badge-text', 'Kesalahan 429 • Batas Akses Terlampaui')
@section('badge-color', 'warning')

@section('headline')
Terlalu Banyak Permintaan Akses
@endsection

@section('message')
Sistem mendeteksi aktivitas yang terlalu cepat atau percobaan berulang dalam waktu singkat. Demi stabilitas server CBT, akses Anda dibatasi sementara.
@endsection

@section('system-info')
Harap tunggu sekitar 1 menit sebelum mencoba kembali. Jika kendala terus berlanjut, hubungi panitia ujian.
@endsection

@section('extra-actions')
<button type="button" onclick="window.location.reload()" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl bg-primary text-white text-xs font-bold hover:bg-primary-700 transition shadow-xs cursor-pointer">
    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
    </svg>
    <span>Coba Lagi Sekarang</span>
</button>
@endsection

