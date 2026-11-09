@extends('errors.illustrated')

@section('title', 'Autentikasi Diperlukan - 401')
@section('code', '401')
@section('badge-text', 'Kesalahan 401 • Belum Masuk')
@section('badge-color', 'warning')

@section('headline')
Autentikasi Akun Diperlukan
@endsection

@section('message')
Anda belum masuk ke sistem atau sesi login Anda telah berakhir. Silakan login kembali dengan nomor induk/email dan kata sandi Anda.
@endsection

@section('system-info')
Gunakan akun yang telah terdaftar pada kartu peserta ujian atau hubungi administrator jika Anda lupa kata sandi.
@endsection

