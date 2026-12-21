@extends('layouts.app')

@section('title', 'Preview Validasi Import')

@section('content')
<div class="space-y-6">

    @include('settings.partials.tabs')

    <div class="max-w-4xl mx-auto space-y-6">

        <!-- Card Summary -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-slate-100">
                <div class="p-6 md:p-8 flex flex-col md:flex-row items-center justify-between gap-6">
                    <div class="flex items-center gap-4">
                        <div class="p-3 rounded-full {{ count($invalidRows) > 0 ? 'bg-amber-100 text-amber-600' : 'bg-emerald-100 text-emerald-600' }}">
                            @if(count($invalidRows) > 0)
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                            @else
                                <svg class="w-8 h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                            @endif
                        </div>
                        <div>
                            <h3 class="text-xl font-bold text-slate-800">Hasil Analisis File</h3>
                            <p class="text-slate-500 mt-1">File: <span class="font-semibold text-slate-700">{{ $log->original_filename }}</span></p>
                        </div>
                    </div>
                    
                    <div class="flex gap-4">
                        <div class="bg-emerald-50 rounded-xl px-6 py-4 text-center border border-emerald-100">
                            <p class="text-sm font-medium text-emerald-600">Baris Valid</p>
                            <p class="text-3xl font-bold text-emerald-700">{{ count($validRows) }}</p>
                        </div>
                        <div class="bg-red-50 rounded-xl px-6 py-4 text-center border border-red-100">
                            <p class="text-sm font-medium text-red-600">Baris Error</p>
                            <p class="text-3xl font-bold text-red-700">{{ count($invalidRows) }}</p>
                        </div>
                    </div>
                </div>
                
                <div class="px-6 md:px-8 pb-8 bg-slate-50 border-t border-slate-100 flex flex-wrap gap-4 pt-6">
                    <form action="{{ route('settings.imports.cancel') }}" method="POST" class="inline">
                        @csrf
                        <input type="hidden" name="log_id" value="{{ $log->id }}">
                        <button type="submit" class="inline-flex items-center px-6 py-3 bg-white border border-slate-300 rounded-xl font-semibold text-sm text-slate-700 uppercase tracking-widest hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-slate-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-sm">
                            Batalkan
                        </button>
                    </form>
                    
                    @if(count($validRows) > 0)
                        <form action="{{ route('settings.imports.process') }}" method="POST" class="inline">
                            @csrf
                            <!-- MITIGASI PATH TRAVERSAL: Hanya kirim ID, jangan kirim path! -->
                            <input type="hidden" name="log_id" value="{{ $log->id }}">
                            
                            <button type="submit" class="inline-flex items-center px-6 py-3 bg-emerald-500 border border-transparent rounded-xl font-bold text-sm text-white uppercase tracking-widest hover:bg-emerald-600 focus:bg-emerald-600 active:bg-emerald-700 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition ease-in-out duration-150 shadow-md">
                                Import {{ count($validRows) }} Baris Valid
                            </button>
                        </form>
                    @endif
                </div>
            </div>

            <!-- Card Error List -->
            @if(count($invalidRows) > 0)
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-2xl border border-red-200">
                <div class="bg-red-50 p-6 border-b border-red-100">
                    <h3 class="text-lg font-bold text-red-800">Detail Baris yang Ditolak</h3>
                    <p class="text-sm text-red-600 mt-1">Baris-baris di bawah ini TIDAK akan dimasukkan ke database jika Anda melanjutkan proses import.</p>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-slate-50 text-slate-600 text-xs uppercase tracking-wider">
                                <th class="p-4 font-semibold text-center w-20">Baris Excel</th>
                                <th class="p-4 font-semibold">SKU / Nama Produk</th>
                                <th class="p-4 font-semibold">Alasan Ditolak</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @foreach($invalidRows as $row)
                                <tr class="hover:bg-red-50/30 transition">
                                    <td class="p-4 text-center font-bold text-slate-700">#{{ $row['row'] }}</td>
                                    <td class="p-4">
                                        <div class="font-medium text-slate-900">{{ $row['sku'] ?: '(Kosong)' }}</div>
                                        <div class="text-slate-500 text-xs mt-1">{{ $row['nama_produk'] ?: '(Kosong)' }}</div>
                                    </td>
                                    <td class="p-4 text-red-600">
                                        <ul class="list-disc pl-5 space-y-1">
                                            @foreach($row['errors'] as $error)
                                                <li>{{ $error }}</li>
                                            @endforeach
                                        </ul>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
            @endif

    </div>
</div>
@endsection
