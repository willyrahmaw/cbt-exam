@extends('errors.illustrated')

@section('title', 'Akses Portal CBT Ditolak - 403')
@section('code', '403')
@section('badge-text', 'Kesalahan 403 • Akses Ditolak (Forbidden)')
@section('badge-pulse-color', 'bg-red-600')

@section('headline')
Akses ke Ruang Portal CBT Dibatasi
@endsection

@section('message')
Peran akun Anda tidak memiliki hak otorisasi keamanan untuk membuka area ini. Halaman ini diproteksi ketat oleh sistem Role-Based Access Control (RBAC) CBT demi integritas ujian.
@endsection

@section('system-info')
Jika Anda adalah peserta ujian atau guru pengampu yang memerlukan akses ke modul ini, silakan hubungi proctor pengawas atau administrator sekolah.
@endsection
