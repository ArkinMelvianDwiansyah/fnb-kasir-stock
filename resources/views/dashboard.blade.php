@extends('layouts.app')

@section('title', 'Overview')

@section('content')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<div class="space-y-6" x-data="dashboardMetrics({ theme: 'sky' })" x-init="initDashboard()">

    <!-- Header -->
    <div class="flex flex-col md:flex-row justify-between items-start md:items-end gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-sky-600">Ringkasan Outlet F&amp;B</p>
            <h1 class="text-2xl font-bold text-slate-900 mt-0.5 tracking-tight">Selamat datang, {{ trim(auth()->user()->name ?? 'Administrator') }}</h1>
            <p class="text-sm text-slate-600 mt-1">Periode aktif: <span class="font-semibold text-slate-900" x-text="label"></span></p>
        </div>

        <div class="flex flex-wrap items-center gap-2.5 w-full md:w-auto">
            <label for="tave-dash-filter" class="sr-only">Filter Periode</label>
            <select id="tave-dash-filter" x-model="filter" @change="fetchData()" class="flex-1 md:flex-none min-w-[160px] bg-white border border-slate-200 text-slate-800 text-sm rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 px-3 py-2 font-medium">
                <option value="7_days">7 Hari Terakhir</option>
                <option value="this_month">Bulan Ini</option>
                <option value="this_year">Tahun Ini</option>
            </select>
            <a href="{{ route('reports.sales') }}" class="px-4 py-2 bg-white hover:bg-slate-50 border border-slate-200 text-slate-800 rounded-xl text-sm font-semibold transition-colors inline-flex items-center gap-2 whitespace-nowrap">
                <svg class="w-4 h-4 text-sky-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
                Laporan Lengkap
            </a>
        </div>
    </div>

    <!-- KPI Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <!-- Omzet -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 flex flex-col justify-between hover:border-sky-300 transition-colors">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider truncate">Pendapatan</span>
                <div class="w-9 h-9 rounded-xl bg-sky-50 text-sky-600 border border-sky-100 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                </div>
            </div>
            <div class="mt-3">
                <p class="text-2xl font-extrabold text-slate-900 tabular-nums tracking-tight" x-text="formatRp(summary.revenue)"></p>
                <template x-if="summary.shipping > 0">
                    <p class="text-[11px] text-sky-600 font-medium mt-0.5 tabular-nums">+ <span x-text="formatRp(summary.shipping)"></span> (Packaging / Delivery)</p>
                </template>
            </div>
            <div class="mt-3 flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-md font-bold tabular-nums" :class="badgeClass(summary.revenue_change)" x-text="badgeLabel(summary.revenue_change)"></span>
                <span class="text-slate-500">vs periode lalu</span>
            </div>
        </div>

        <!-- Total Order -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 flex flex-col justify-between hover:border-slate-300 transition-colors">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider truncate">Total Order</span>
                <div class="w-9 h-9 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight" x-text="formatNumber(summary.transactions)"></p>
            <div class="mt-3 flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-md font-bold tabular-nums" :class="badgeClass(summary.transactions_change)" x-text="badgeLabel(summary.transactions_change)"></span>
                <span class="text-slate-500">vs periode lalu</span>
            </div>
        </div>

        <!-- Porsi Terjual -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 flex flex-col justify-between hover:border-amber-300 transition-colors">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider truncate">Porsi Terjual</span>
                <div class="w-9 h-9 rounded-xl bg-amber-50 text-amber-700 border border-amber-100 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight" x-text="formatNumber(summary.items_sold)"></p>
            <div class="mt-3 flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-md font-bold tabular-nums" :class="badgeClass(summary.items_sold_change)" x-text="badgeLabel(summary.items_sold_change)"></span>
                <span class="text-slate-500">vs periode lalu</span>
            </div>
        </div>

        <!-- Stok Menipis -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200/80 flex flex-col justify-between hover:border-red-300 transition-colors">
            <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider truncate">Stok Menipis</span>
                <div class="w-9 h-9 rounded-xl bg-red-50 text-red-600 border border-red-100 flex items-center justify-center shrink-0">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                </div>
            </div>
            <p class="text-2xl font-extrabold text-slate-900 mt-3 tabular-nums tracking-tight">
                <span x-text="summary.low_stock_count"></span>
                <span class="text-sm font-semibold text-slate-500">menu</span>
            </p>
            <div class="mt-3">
                <a href="{{ route('stock.index') }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700">Kelola stok &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Bento Analytics Grid -->
    <x-dashboard-bento-grid
        accent="sky"
        top-title="5 Menu Terlaris"
        top-subtitle="Kontribusi omzet menu pada periode terpilih"
        peak-title="Jam Sibuk Outlet"
        peak-subtitle="Distribusi order masuk sepanjang 24 jam"
        retail-label="Eceran / Porsi"
    />

    <!-- Order Terbaru -->
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-base font-bold text-slate-900">Order Terbaru</h3>
                <p class="text-xs text-slate-500">5 transaksi terakhir yang masuk</p>
            </div>
            <a href="{{ route('transactions.index') }}" class="text-xs font-semibold text-sky-600 hover:text-sky-700">Lihat Semua &rarr;</a>
        </div>
        <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-5 gap-3">
            @forelse($recentTransactions as $trx)
                <a href="{{ route('transactions.index', ['search' => $trx->receipt_number]) }}"
                   class="p-3.5 2xl:p-4 rounded-2xl border border-slate-200/80 bg-[#F8FAFC] hover:bg-white hover:border-sky-300 transition-all flex flex-col justify-between gap-3">
                    <div>
                        <p class="text-xs font-bold text-slate-900 tracking-tight break-all">{{ $trx->receipt_number }}</p>
                        <p class="text-[11px] text-slate-500 mt-1 truncate">{{ $trx->created_at->diffForHumans() }} &middot; {{ $trx->user->name ?? 'Kasir' }}</p>
                        @if($trx->order_type_label || $trx->guest_name)
                            <p class="text-[11px] font-semibold text-sky-700 mt-1 truncate">
                                {{ $trx->order_type_label ?? 'Order' }}@if($trx->table_number) &middot; Meja {{ $trx->table_number }}@endif
                                @if($trx->guest_name) &middot; {{ $trx->guest_name }}@endif
                            </p>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-x-1.5 gap-y-1 pt-2 border-t border-slate-200/60">
                        <p class="text-[13px] 2xl:text-[15px] font-extrabold text-slate-900 tabular-nums whitespace-nowrap">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</p>
                        <span class="shrink-0 whitespace-nowrap px-1.5 2xl:px-2 py-0.5 rounded-md bg-white border border-slate-200 text-[9px] 2xl:text-[10px] font-bold uppercase text-slate-600">{{ $trx->payment_method }}</span>
                    </div>
                </a>
            @empty
                <div class="col-span-full py-8 text-center text-sm text-slate-500">Belum ada order pada periode ini.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
