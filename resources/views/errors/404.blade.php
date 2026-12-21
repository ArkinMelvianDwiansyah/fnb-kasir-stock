@extends('errors.layout')

@section('title', 'Halaman Tidak Ditemukan')
@section('code', '404')
@section('gradient', 'from-blue-500 to-indigo-600')
@section('message', 'Halaman Tidak Ditemukan')
@section('description', 'Maaf, halaman yang Anda cari mungkin telah dihapus, dipindahkan, atau tidak pernah ada di sistem kami.')
@section('icon')
<div class="w-24 h-24 bg-blue-100 rounded-full flex items-center justify-center text-blue-500 shadow-inner shadow-blue-200">
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line><path d="M11 8v2"></path><path d="M11 14h.01"></path></svg>
</div>
@endsection
