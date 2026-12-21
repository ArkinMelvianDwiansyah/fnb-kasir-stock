@extends('errors.layout')

@section('title', 'Sesi Berakhir')
@section('code', '419')
@section('gradient', 'from-purple-500 to-fuchsia-600')
@section('message', 'Sesi Telah Berakhir')
@section('description', 'Maaf, sesi Anda telah habis karena terlalu lama tidak ada aktivitas. Silakan kembali dan muat ulang halaman untuk melanjutkan.')
@section('icon')
<div class="w-24 h-24 bg-purple-100 rounded-full flex items-center justify-center text-purple-500 shadow-inner shadow-purple-200">
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
</div>
@endsection
