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
Jika Anda adalah peserta ujian atau guru pengampu yang memerlukan akses ke modul ini, silakan hubungi pengawas ruang atau administrator sekolah.
@endsection
