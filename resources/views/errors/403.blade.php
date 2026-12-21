@extends('errors.layout')

@section('title', 'Akses Ditolak')
@section('code', '403')
@section('gradient', 'from-amber-500 to-orange-600')
@section('message', 'Akses Ditolak')
@section('description', 'Maaf, Anda tidak memiliki izin atau otoritas yang cukup (roles/permissions) untuk mengakses halaman ini.')
@section('icon')
<div class="w-24 h-24 bg-amber-100 rounded-full flex items-center justify-center text-amber-500 shadow-inner shadow-amber-200">
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
</div>
@endsection
