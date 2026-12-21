@extends('layouts.app')

@section('title', 'Backup Database')

@section('content')
<div class="space-y-6">
    @include('settings.partials.tabs')

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Daftar Backup -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-200/80 bg-[#F8FAFC] flex flex-wrap justify-between items-center gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Arsip Backup Database</h2>
                    <p class="text-xs text-slate-600 mt-0.5">File disimpan di folder privat server (tidak dapat diakses publik tanpa login Owner).</p>
                </div>

                <form action="{{ route('settings.backup.store') }}" method="POST">
                    @csrf
                    <button type="submit" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm shadow-emerald-500/20 flex items-center gap-2 transition-colors">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                        Buat Backup Sekarang
                    </button>
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600">
                    <thead class="text-xs text-slate-700 uppercase bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3.5 font-semibold">Nama File</th>
                            <th class="px-6 py-3.5 font-semibold">Ukuran</th>
                            <th class="px-6 py-3.5 font-semibold">Tanggal Dibuat</th>
                            <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($backups as $backup)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-6 py-3.5 font-mono text-xs font-bold text-slate-800">{{ $backup['name'] }}</td>
                            <td class="px-6 py-3.5 text-xs font-medium">{{ $backup['size_human'] }}</td>
                            <td class="px-6 py-3.5 text-xs text-slate-500">{{ $backup['modified_at']->format('d M Y H:i:s') }}</td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="flex justify-end gap-2">
                                    <a href="{{ route('settings.backup.download', $backup['name']) }}" class="px-3 py-1.5 bg-blue-50 hover:bg-blue-100 text-blue-700 rounded-lg text-xs font-semibold">
                                        Unduh
                                    </a>
                                    <form action="{{ route('settings.backup.destroy', $backup['name']) }}" method="POST" onsubmit="event.preventDefault(); confirmDelete(this, 'Backup {{ $backup['name'] }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-xs font-semibold">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="4" class="px-6 py-12 text-center text-slate-500">
                                Belum ada file backup. Klik <strong>Buat Backup Sekarang</strong> untuk membuat cadangan database pertama.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Panduan Cron aaPanel -->
        <div class="bg-slate-900 text-slate-200 rounded-2xl p-6 space-y-4 shadow-sm">
            <h3 class="text-base font-bold text-white flex items-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" class="text-emerald-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                Backup Otomatis Harian (aaPanel Cron)
            </h3>
            <p class="text-xs text-slate-400 leading-relaxed">
                Aplikasi sudah menjadwalkan backup harian pukul <strong>02:00</strong> (`db:backup --keep=7`). Agar jalan otomatis setiap hari di aaPanel, tambahkan 1 Cron Job bertipe <strong>Shell Script</strong> (setiap hari atau setiap menit untuk Laravel Scheduler):
            </p>
            <div class="bg-slate-950 border border-slate-800 rounded-xl p-3 font-mono text-xs text-emerald-400 overflow-x-auto">
                cd {{ base_path() }} &amp;&amp; php artisan db:backup --keep=7
            </div>
            <p class="text-xs text-slate-400 leading-relaxed">
                Parameter <code class="text-amber-300">--keep=7</code> otomatis menjaga hanya 7 file backup terbaru agar kapasitas disk VPS tidak penuh.
            </p>
        </div>
    </div>
</div>
@endsection
