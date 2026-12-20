@extends('errors.illustrated')

@section('title', 'Akses Ditolak - 403')
@section('code', '403')
@section('badge-text', 'Kesalahan 403 • Akses Ditolak')
@section('badge-color', 'danger')

@section('headline')
Akses Ditolak
@endsection

@section('message')
Peran akun Anda tidak memiliki hak otorisasi untuk membuka area ini. Halaman ini diproteksi oleh sistem hak akses CBT demi menjaga integritas ujian.
@endsection

@section('system-info')
@auth
    Anda saat ini masuk sebagai <strong>{{ auth()->user()->name }}</strong> (peran: <strong>{{ strtoupper(str_replace('_', ' ', auth()->user()->role)) }}</strong>). Klik <strong>Kembali ke Dashboard</strong> untuk menuju halaman peran Anda, atau <strong>Ganti Akun</strong> jika ingin masuk dengan akun lain.
@else
    Jika Anda adalah peserta ujian atau guru pengampu yang memerlukan akses ke modul ini, silakan hubungi pengawas ruang atau administrator sekolah.
@endauth
@endsection

@section('extra-actions')
@auth
    <form action="{{ route('logout') }}" method="POST" class="inline">
        @csrf
        <button type="submit" class="inline-flex items-center justify-center gap-1.5 px-3.5 py-2.5 rounded-xl border border-danger-300 dark:border-danger-800 bg-danger-50 dark:bg-danger-950/50 hover:bg-danger-100 text-danger-700 dark:text-danger-300 text-xs font-bold transition shadow-xs cursor-pointer">
            <span>Ganti Akun (Logout)</span>
        </button>
    </form>
@endauth
@endsection
