@extends('errors.layout')

@section('title', 'Gangguan Server')
@section('code', '500')
@section('gradient', 'from-rose-500 to-pink-600')
@section('message', 'Terjadi Kesalahan Internal')
@section('description', 'Maaf, server sedang mengalami gangguan (Internal Server Error). Tim teknis kami sedang berusaha memperbaikinya.')
@section('icon')
<div class="w-24 h-24 bg-rose-100 rounded-full flex items-center justify-center text-rose-500 shadow-inner shadow-rose-200">
    <svg xmlns="http://www.w3.org/2000/svg" width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
</div>
@endsection
