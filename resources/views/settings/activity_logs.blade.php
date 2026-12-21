@extends('layouts.app')

@section('title', 'Log Aktivitas Karyawan')

@section('content')
<div class="space-y-6" x-data="{ selectedLog: null }">
    @include('settings.partials.tabs')

    <!-- Filter -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
        <form method="GET" action="{{ route('settings.activity-logs.index') }}" class="flex flex-col md:flex-row gap-3 items-stretch md:items-center">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Cari deskripsi atau aksi..."
                   class="flex-1 px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">

            <select name="user_id" onchange="this.form.submit()" class="px-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm md:w-48 focus:ring-2 focus:ring-emerald-500">
                <option value="">Semua Karyawan</option>
                @foreach($users as $u)
                    <option value="{{ $u->id }}" {{ (string)request('user_id') === (string)$u->id ? 'selected' : '' }}>{{ $u->name }}</option>
                @endforeach
            </select>

            <select name="action" onchange="this.form.submit()" class="px-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm md:w-48 focus:ring-2 focus:ring-emerald-500">
                <option value="">Semua Jenis Aksi</option>
                @foreach($actions as $act)
                    <option value="{{ $act }}" {{ request('action') === $act ? 'selected' : '' }}>{{ $act }}</option>
                @endforeach
            </select>

            <select name="per_page" onchange="this.form.submit()" class="px-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm md:w-36 focus:ring-2 focus:ring-emerald-500">
                <option value="20" {{ request('per_page', '20') == '20' ? 'selected' : '' }}>20 Baris</option>
                <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50 Baris</option>
                <option value="100" {{ request('per_page') == '100' ? 'selected' : '' }}>100 Baris</option>
            </select>

            <button type="submit" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-semibold transition-colors">Filter</button>
            @if(request()->hasAny(['search', 'user_id', 'action']))
                <a href="{{ route('settings.activity-logs.index') }}" class="px-4 py-2.5 border border-slate-200 rounded-xl text-sm font-semibold text-slate-600 hover:bg-slate-50 text-center">Reset</a>
            @endif
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-600">
                <thead class="text-[11px] text-slate-500 uppercase tracking-wider bg-[#F8FAFC] border-b border-slate-200/80">
                    <tr>
                        <th class="px-6 py-3.5 font-semibold">Waktu</th>
                        <th class="px-6 py-3.5 font-semibold">Pengguna</th>
                        <th class="px-6 py-3.5 font-semibold">Aksi</th>
                        <th class="px-6 py-3.5 font-semibold">Deskripsi</th>
                        <th class="px-6 py-3.5 font-semibold">IP</th>
                        <th class="px-6 py-3.5 font-semibold text-right">Detail</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($logs as $log)
                    <tr class="hover:bg-slate-50/70">
                        <td class="px-6 py-3.5 text-xs text-slate-500 whitespace-nowrap">{{ $log->created_at?->format('d M Y H:i:s') }}</td>
                        <td class="px-6 py-3.5 font-semibold text-slate-800">{{ $log->user->name ?? 'Sistem' }}</td>
                        <td class="px-6 py-3.5">
                            <span class="px-2 py-1 rounded text-xs font-mono font-semibold bg-slate-100 text-slate-700 border border-slate-200">{{ $log->action }}</span>
                        </td>
                        <td class="px-6 py-3.5 text-slate-700">{{ $log->description }}</td>
                        <td class="px-6 py-3.5 text-xs font-mono text-slate-400">{{ $log->ip_address ?: '-' }}</td>
                        <td class="px-6 py-3.5 text-right">
                            @if($log->old_values || $log->new_values)
                            <button @click="selectedLog = {{ json_encode(['action' => $log->action, 'desc' => $log->description, 'old' => $log->old_values, 'new' => $log->new_values]) }}"
                                    class="px-3 py-1 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-md text-xs font-medium">
                                Lihat Perubahan
                            </button>
                            @else
                            <span class="text-xs text-slate-300">-</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-slate-500">Belum ada catatan aktivitas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($logs->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $logs->links() }}
        </div>
        @endif
    </div>

    <!-- Modal JSON Diff -->
    <div x-show="selectedLog" class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none;" x-cloak>
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="selectedLog = null"></div>
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-xl z-10 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                <h3 class="font-bold text-slate-800" x-text="selectedLog?.action"></h3>
                <button @click="selectedLog = null" class="text-slate-400 hover:text-slate-600 text-xl leading-none">&times;</button>
            </div>
            <div class="p-6 space-y-4 max-h-[75vh] overflow-y-auto text-sm">
                <p class="text-slate-700 font-medium" x-text="selectedLog?.desc"></p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <p class="text-xs font-bold uppercase text-red-600 mb-1">Nilai Sebelumnya</p>
                        <pre class="p-3 bg-red-50/70 border border-red-100 rounded-lg text-xs overflow-x-auto text-slate-700" x-text="selectedLog?.old ? JSON.stringify(selectedLog.old, null, 2) : '-'"></pre>
                    </div>
                    <div>
                        <p class="text-xs font-bold uppercase text-emerald-600 mb-1">Nilai Baru</p>
                        <pre class="p-3 bg-emerald-50/70 border border-emerald-100 rounded-lg text-xs overflow-x-auto text-slate-700" x-text="selectedLog?.new ? JSON.stringify(selectedLog.new, null, 2) : '-'"></pre>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
