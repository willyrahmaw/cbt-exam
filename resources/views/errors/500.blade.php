@extends('errors.illustrated')

@section('title', 'Kendala Server Internal - 500')
@section('code', '500')
@section('badge-text', 'Kesalahan 500 • Gangguan Server Internal')

@section('headline')
Terjadi Kendala pada Mesin Server CBT
@endsection

@section('message')
Sistem server mengalami kendala sementara saat memproses permintaan asesmen Anda. Teknisi sistem kami telah menerima laporan anomali ini secara otomatis.
@endsection

@section('system-info')
Sistem CBT autosave menyimpan data Anda secara berkala. Jawaban Anda yang telah terkirim tetap aman. Silakan muat ulang halaman atau laporkan ke pengawas jika kendala berlanjut.
@endsection

@section('extra-actions')
<button type="button" onclick="window.location.reload()" class="px-5 py-2.5 rounded-lg bg-error text-on-error font-label-md text-label-md font-semibold hover:opacity-90 transition-all shadow-sm flex items-center gap-2 cursor-pointer">
    <span class="material-symbols-outlined text-[18px]">refresh</span>
    <span>Muat Ulang Halaman</span>
</button>
@endsection
