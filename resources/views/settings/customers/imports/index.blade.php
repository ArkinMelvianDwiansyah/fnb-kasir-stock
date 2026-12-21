@extends('layouts.app')

@section('title', 'Import Massal Pelanggan')

@section('content')
<div class="space-y-6">

    @include('settings.partials.tabs')

    <div class="space-y-6">

        <!-- Upload Form -->
        <div>
            <!-- Card Upload -->
            <div class="bg-white overflow-hidden rounded-2xl border border-slate-200/80">
                <div class="p-6 md:p-8">
                    <div class="flex flex-col md:flex-row justify-between items-start md:items-center gap-4 mb-6">
                        <div>
                            <h3 class="text-lg font-bold text-slate-900">Mulai Import Data Pelanggan</h3>
                            <p class="text-sm text-slate-600 mt-1">Gunakan template yang disediakan untuk memastikan format sesuai.</p>
                        </div>
                        <div class="flex flex-col sm:flex-row xl:flex-col 2xl:flex-row gap-2 shrink-0 mt-4 md:mt-0">
                            <a href="{{ route('settings.customers.imports.template') }}" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl font-semibold text-xs sm:text-sm text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors w-full sm:w-auto">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                                Download Template
                            </a>
                            <a href="{{ route('settings.customers.imports.export') }}" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl font-semibold text-xs sm:text-sm text-slate-700 hover:bg-slate-50 focus:outline-none focus:ring-2 focus:ring-emerald-500 transition-colors w-full sm:w-auto">
                                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                                Backup Semua Data
                            </a>
                        </div>
                    </div>

                    <form action="{{ route('settings.customers.imports.preview') }}" method="POST" enctype="multipart/form-data" class="mt-6 p-6 border-2 border-dashed border-slate-300 rounded-2xl bg-slate-50 hover:bg-slate-100 transition duration-150 text-center" x-data="{ fileName: '' }">
                        @csrf
                        <div class="space-y-4">
                            <svg class="mx-auto h-16 w-16 text-slate-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                            </svg>
                            
                            <div class="flex flex-col items-center justify-center space-y-2">
                                <label for="file-upload" class="relative cursor-pointer bg-emerald-50 border border-emerald-200 rounded-xl px-6 py-2.5 font-bold text-emerald-600 hover:text-emerald-700 hover:bg-emerald-100 focus-within:outline-none focus-within:ring-2 focus-within:ring-offset-2 focus-within:ring-emerald-500 transition-colors shadow-sm">
                                    <span class="flex items-center gap-2">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"></path></svg>
                                        Pilih File Excel
                                    </span>
                                    <input id="file-upload" name="file" type="file" class="hidden" accept=".xlsx, .xls, .csv" @change="fileName = $event.target.files[0].name">
                                </label>
                                <p class="text-sm text-slate-500">atau drag and drop file ke area ini</p>
                            </div>
                            
                            <p class="text-xs text-slate-400">
                                Format didukung: XLS, XLSX, CSV (Maksimal 5MB)
                            </p>
                            
                            <div x-show="fileName" style="display: none;" class="mt-4 p-3 bg-emerald-50 rounded-lg inline-flex items-center gap-2 border border-emerald-100">
                                <svg class="w-5 h-5 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                <p class="text-sm font-bold text-emerald-700" x-text="fileName"></p>
                            </div>
                        </div>
                        <div class="mt-4">
                            <button type="submit" class="inline-flex items-center px-6 py-2.5 bg-emerald-500 border border-transparent rounded-xl font-semibold text-sm text-white hover:bg-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:ring-offset-2 transition-colors shadow-sm shadow-emerald-500/20">
                                Lanjut Preview Validasi
                            </button>
                        </div>
                        @error('file')
                            <p class="mt-2 text-sm text-red-600">{{ $message }}</p>
                        @enderror
                    </form>
                </div>
            </div>
        </div>

        <!-- Histori Full Width -->
        <div>
            <div class="bg-white overflow-hidden rounded-2xl border border-slate-200/80">
                <div class="px-6 py-4 border-b border-slate-200/80 bg-[#F8FAFC]">
                    <h3 class="text-base font-bold text-slate-900">Histori Import</h3>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full text-left border-collapse">
                        <thead>
                            <tr class="bg-[#F8FAFC] text-slate-600 text-xs uppercase tracking-wider border-b border-slate-200/80">
                                <th class="p-4 font-semibold">Tanggal</th>
                                <th class="p-4 font-semibold">File</th>
                                <th class="p-4 font-semibold">User</th>
                                <th class="p-4 font-semibold text-center">Status</th>
                                <th class="p-4 font-semibold text-center">Total</th>
                                <th class="p-4 font-semibold text-center">Sukses</th>
                                <th class="p-4 font-semibold text-center">Gagal</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100 text-sm">
                            @forelse ($logs as $log)
                                <tr class="hover:bg-slate-50/50 transition">
                                    <td class="p-4 text-slate-700 whitespace-nowrap">{{ $log->created_at->format('d M Y, H:i') }}</td>
                                    <td class="p-4 text-slate-900 font-medium whitespace-nowrap">{{ $log->original_filename }}</td>
                                    <td class="p-4 text-slate-600 whitespace-nowrap">{{ $log->user->name ?? '-' }}</td>
                                    <td class="p-4 text-center">
                                        @if($log->status === 'completed')
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-emerald-100 text-emerald-700">Sukses</span>
                                        @elseif($log->status === 'completed_with_errors')
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-700">Ada Error</span>
                                        @elseif($log->status === 'failed')
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-700">Gagal</span>
                                        @else
                                            <span class="px-2.5 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-700 whitespace-nowrap">Memproses...</span>
                                        @endif
                                    </td>
                                    <td class="p-4 text-center text-slate-700">{{ $log->total_rows }}</td>
                                    <td class="p-4 text-center text-emerald-600 font-semibold">{{ $log->success_count }}</td>
                                    <td class="p-4 text-center font-semibold cursor-pointer {{ $log->failed_count > 0 ? 'text-red-500' : 'text-slate-400' }}"
                                        @if($log->failed_count > 0 && $log->error_details)
                                            x-data x-on:click="$dispatch('open-modal', 'error-modal-{{ $log->id }}')" title="Lihat Detail Error"
                                        @endif
                                    >
                                        @if($log->failed_count > 0 && $log->error_details)
                                            <span class="underline decoration-red-300 decoration-dashed hover:decoration-red-500">{{ $log->failed_count }}</span>
                                        @else
                                            {{ $log->failed_count }}
                                        @endif
                                    </td>
                                </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-slate-500">
                                    <div class="flex flex-col items-center justify-center">
                                        <svg class="w-8 h-8 text-slate-300 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path></svg>
                                        <p class="text-sm">Belum ada histori</p>
                                    </div>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </div>
</div>

    <!-- Modals for Error Details -->
    @foreach($logs as $log)
        @if($log->failed_count > 0 && $log->error_details)
            <div x-data="{ show: false }" 
                 @open-modal.window="if ($event.detail === 'error-modal-{{ $log->id }}') show = true"
                 x-show="show" 
                 class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm"
                 style="display: none;">
                
                <div class="bg-white rounded-2xl w-full max-w-2xl shadow-xl overflow-hidden" @click.away="show = false"
                     x-show="show"
                     x-transition:enter="transition ease-out duration-200"
                     x-transition:enter-start="opacity-0 translate-y-4"
                     x-transition:enter-end="opacity-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-150"
                     x-transition:leave-start="opacity-100 translate-y-0"
                     x-transition:leave-end="opacity-0 translate-y-4">
                     
                    <div class="p-6">
                        <h2 class="text-lg font-bold text-slate-900 mb-4">Detail Error ({{ $log->original_filename }})</h2>
                        <div class="max-h-96 overflow-y-auto border border-slate-200 rounded-lg">
                            <table class="w-full text-left text-sm">
                                <thead class="bg-slate-50 sticky top-0">
                                    <tr>
                                        <th class="p-3 font-semibold text-slate-700 border-b">Baris</th>
                                        <th class="p-3 font-semibold text-slate-700 border-b">Nama Pelanggan</th>
                                        <th class="p-3 font-semibold text-slate-700 border-b">Pesan Error</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach($log->error_details as $err)
                                        <tr>
                                            <td class="p-3 text-slate-600 text-center">{{ $err['row'] ?? '-' }}</td>
                                            <td class="p-3 text-slate-800 font-medium">{{ $err['name'] ?? '-' }}</td>
                                            <td class="p-3 text-red-600">{{ is_array($err['errors']) ? implode(', ', $err['errors']) : (is_array($err['message'] ?? null) ? implode(', ', $err['message']) : ($err['message'] ?? '')) }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                        <div class="mt-6 flex justify-end">
                            <button type="button" @click="show = false" class="px-4 py-2 bg-slate-200 text-slate-800 rounded-lg hover:bg-slate-300 font-medium">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    @endforeach
@endsection
