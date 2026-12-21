<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — {{ config('app.name', 'Portofolio Kasir POS') }}</title>

    @if(isset($globalStore) && $globalStore->logo_path)
        <link rel="icon" href="{{ asset('storage/' . $globalStore->logo_path) }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

    <style>
        body { font-family: 'Plus Jakarta Sans', sans-serif; }
        html.swal2-shown, body.swal2-shown {
            height: 100vh !important;
            overflow: hidden !important;
            padding-right: 0 !important;
        }
        .sa-popup-rounded { border-radius: 1rem !important; }
        .sa-btn-rounded { border-radius: 0.625rem !important; padding: 0.5rem 1rem !important; font-weight: 600 !important; }
        button, [role="button"], select, input[type="checkbox"], input[type="radio"] { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
    </style>
</head>
<body class="bg-[#F6F8FB] text-slate-900 h-screen w-screen flex overflow-hidden selection:bg-sky-600 selection:text-white theme-fnb-tave"
      x-data="{ sidebarOpen: false, sidebarCompact: localStorage.getItem('taveSidebarCompact') === '1' }"
      x-init="$watch('sidebarCompact', val => localStorage.setItem('taveSidebarCompact', val ? '1' : '0'))">

    @php
        $storeTitle = isset($globalStore) && $globalStore->name ? $globalStore->name : config('app.name', 'Tave POS');
    @endphp

    <!-- Mobile Backdrop -->
    <div x-show="sidebarOpen"
         x-transition.opacity
         @click="sidebarOpen = false"
         class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs z-40 lg:hidden"
         style="display: none;"></div>

    <!-- Tave Airy White Sidebar -->
    <aside :class="[
               sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
               sidebarCompact ? 'lg:w-[72px]' : 'lg:w-64'
           ]"
           class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/90 flex flex-col shrink-0 transition-all duration-200 ease-out lg:static">

        <!-- Brand & Collapse -->
        <div :class="sidebarCompact ? 'lg:justify-center lg:px-2' : 'justify-between px-3'"
             class="h-16 flex items-center border-b border-slate-200/80 shrink-0 gap-2">
            <a href="{{ auth()->user()->hasRole('Kasir') && !auth()->user()->hasRole('Owner|Admin Toko') ? route('pos.index') : route('dashboard') }}"
               :class="sidebarCompact ? 'lg:flex-none lg:justify-center' : 'min-w-0 flex-1'"
               class="flex items-center gap-2.5"
               title="{{ $storeTitle }}">
                @if(isset($globalStore) && $globalStore->logo_path)
                    <div class="w-8 h-8 rounded-lg bg-sky-50 border border-sky-200 p-0.5 flex items-center justify-center shrink-0 overflow-hidden">
                        <img src="{{ asset('storage/' . $globalStore->logo_path) }}" alt="Logo" class="w-full h-full object-contain">
                    </div>
                @else
                    <div class="w-8 h-8 rounded-lg bg-sky-600 text-white flex items-center justify-center shadow-sm shadow-sky-600/20 shrink-0 font-bold text-xs">
                        {{ strtoupper(substr($storeTitle, 0, 1)) }}
                    </div>
                @endif
                <div x-show="!sidebarCompact" class="min-w-0">
                    <span class="block font-bold text-[12.5px] leading-snug text-slate-900 truncate" title="{{ $storeTitle }}">{{ $storeTitle }}</span>
                    <span class="block text-[10.5px] font-medium text-sky-600 truncate leading-none mt-0.5">F&amp;B POS Edition</span>
                </div>
            </a>

            <button type="button"
                    x-show="!sidebarCompact"
                    @click="sidebarCompact = true"
                    class="hidden lg:inline-flex items-center justify-center w-7 h-7 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 transition-colors shrink-0"
                    title="Ciutkan Sidebar"
                    aria-label="Ciutkan Sidebar">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/></svg>
            </button>

            <button type="button"
                    @click="sidebarOpen = false"
                    class="lg:hidden inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100"
                    aria-label="Tutup Menu">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Grouped Menu -->
        <nav :class="sidebarCompact ? 'lg:px-2 lg:py-2 lg:space-y-1.5' : 'px-2.5 py-2.5 space-y-2.5'"
             class="flex-1 overflow-y-auto px-2.5 py-2.5 space-y-2.5">
            <!-- Menu Utama -->
            <div>
                <p x-show="!sidebarCompact" class="px-3 mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</p>
                <div class="space-y-0.5">
                    @hasrole('Owner|Admin Toko')
                    <a href="{{ route('dashboard') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('dashboard') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Overview">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('dashboard') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Overview</span>
                        @if(request()->routeIs('dashboard'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>
                    @endhasrole

                    <a href="{{ route('pos.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('pos.index') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Kasir (POS)">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('pos.index') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Kasir (POS)</span>
                        @if(request()->routeIs('pos.index'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('tables.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('tables.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Denah Meja">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('tables.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="2"/><path d="M5 10v10"/><path d="M19 10v10"/><path d="M9 14h6"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Denah Meja</span>
                        @if(request()->routeIs('tables.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('transactions.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('transactions.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Riwayat Order">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('transactions.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Riwayat Order</span>
                        @if(request()->routeIs('transactions.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    @hasrole('Owner|Admin Toko')
                    <a href="{{ route('owner.display') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('owner.display') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="TV Monitor">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('owner.display') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="2" y="7" width="20" height="15" rx="2"/><polyline points="17 2 12 7 7 2"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">TV Monitor</span>
                        @if(request()->routeIs('owner.display'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>
                    @endhasrole
                </div>
            </div>

            @hasrole('Owner|Admin Toko')
            <div x-show="sidebarCompact" class="hidden lg:block w-8 mx-auto border-t border-slate-200/70"></div>

            <!-- Katalog & Inventori -->
            <div>
                <p x-show="!sidebarCompact" class="px-3 mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Katalog &amp; Stok</p>
                <div class="space-y-0.5">
                    <a href="{{ route('products.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('products.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Kelola Menu & Produk">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('products.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Kelola Menu</span>
                        @if(request()->routeIs('products.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('modifiers.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('modifiers.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Varian & Topping">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('modifiers.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="11" cy="18" r="2"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Varian &amp; Topping</span>
                        @if(request()->routeIs('modifiers.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('categories.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('categories.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Kategori">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('categories.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12.586 2.586A2 2 0 0 0 11.172 2H4a2 2 0 0 0-2 2v7.172a2 2 0 0 0 .586 1.414l8.704 8.704a2.426 2.426 0 0 0 3.42 0l6.58-6.58a2.426 2.426 0 0 0 0-3.42z"/><circle cx="7.5" cy="7.5" r=".5" fill="currentColor"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Kategori</span>
                        @if(request()->routeIs('categories.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('units.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('units.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Satuan">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('units.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Satuan</span>
                        @if(request()->routeIs('units.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('stock.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('stock.index') || request()->routeIs('stock.history') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Manajemen Stok">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('stock.index') || request()->routeIs('stock.history') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 3v18h18"/><path d="M18 17V9"/><path d="M13 17V5"/><path d="M8 17v-3"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Stok Bahan</span>
                        @if(request()->routeIs('stock.index') || request()->routeIs('stock.history'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('stock-opname.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('stock-opname.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Stock Opname">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('stock-opname.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 11l3 3L22 4"/><path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Stock Opname</span>
                        @if(request()->routeIs('stock-opname.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>
                </div>
            </div>

            <div x-show="sidebarCompact" class="hidden lg:block w-8 mx-auto border-t border-slate-200/70"></div>

            <!-- Keuangan & Manajemen -->
            <div>
                <p x-show="!sidebarCompact" class="px-3 mb-1 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Keuangan &amp; Toko</p>
                <div class="space-y-0.5">
                    <a href="{{ route('reports.sales') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('reports.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Laporan">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('reports.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Laporan</span>
                        @if(request()->routeIs('reports.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('customers.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('customers.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Pelanggan">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('customers.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Pelanggan</span>
                        @if(request()->routeIs('customers.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>

                    <a href="{{ route('settings.index') }}"
                       :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'gap-2.5 px-3 py-1.5'"
                       class="relative flex items-center rounded-xl text-[13px] transition-colors {{ request()->routeIs('settings.*') ? 'bg-sky-50 text-slate-900 font-semibold border border-sky-200/80' : 'text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 font-medium' }}"
                       title="Pengaturan">
                        <svg class="w-4 h-4 shrink-0 {{ request()->routeIs('settings.*') ? 'text-sky-600' : 'text-slate-500' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span x-show="!sidebarCompact" class="truncate">Pengaturan</span>
                        @if(request()->routeIs('settings.*'))
                            <span x-show="!sidebarCompact" class="absolute right-2 w-1 h-4 rounded-full bg-sky-500"></span>
                        @endif
                    </a>
                </div>
            </div>
            @endhasrole
        </nav>

        <!-- Bottom Profile & Logout -->
        <div :class="sidebarCompact ? 'lg:p-2 lg:space-y-1' : 'p-2.5 space-y-1.5'"
             class="p-2.5 border-t border-slate-100 space-y-1.5 shrink-0">
            <div :class="sidebarCompact ? 'lg:justify-center lg:p-0.5 lg:bg-transparent lg:border-transparent' : 'px-2 py-1.5 bg-slate-50 border-slate-100'"
                 class="flex items-center gap-2 rounded-xl border transition-colors"
                 title="{{ (auth()->user()->name ?? 'Admin') . (auth()->user()?->email ? ' (' . auth()->user()->email . ')' : '') }}">
                @php
                    $userInitials = collect(explode(' ', trim(auth()->user()->name ?? 'Admin')))->filter()->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="w-8 h-8 rounded-lg bg-sky-600 text-white font-bold text-[11px] flex items-center justify-center shrink-0">
                    {{ $userInitials ?: 'A' }}
                </div>
                <div x-show="!sidebarCompact" class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->name ?? 'Admin' }}</p>
                    <p class="text-[10.5px] text-slate-500 truncate">{{ auth()->user()->email ?? '' }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit"
                        :class="sidebarCompact ? 'lg:justify-center lg:px-0 lg:w-9 lg:h-9 lg:mx-auto' : 'w-full gap-2.5 px-3 py-1.5'"
                        class="flex items-center rounded-xl text-[13px] font-semibold text-red-600 hover:bg-red-50 transition-colors"
                        title="Keluar">
                    <svg class="w-4 h-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span x-show="!sidebarCompact">Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main Column -->
    <div class="flex-1 min-w-0 flex flex-col overflow-hidden">
        <header class="h-16 bg-white border-b border-slate-200/80 flex items-center justify-between px-4 lg:px-6 shrink-0 gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <button type="button" @click="sidebarOpen = true" class="p-2 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl lg:hidden" aria-label="Buka Menu">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <button type="button"
                        x-show="sidebarCompact"
                        @click="sidebarCompact = false"
                        class="hidden lg:inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-200 bg-white text-slate-500 hover:text-slate-900 hover:bg-slate-50 transition-colors shrink-0"
                        title="Lebarkan Sidebar"
                        aria-label="Lebarkan Sidebar"
                        style="display: none;">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="18" height="18" x="3" y="3" rx="2"/><path d="M9 3v18"/></svg>
                </button>
                <span class="hidden lg:inline-flex items-center gap-1.5 text-xs font-medium text-slate-500 truncate">
                    <span>F&amp;B POS</span>
                    <span class="text-slate-300">/</span>
                    <span class="text-slate-800 font-semibold">@yield('title', 'Overview')</span>
                </span>
                <h2 class="lg:hidden text-base font-bold text-slate-900 truncate">@yield('title', 'Dashboard')</h2>
            </div>

            <div class="flex items-center gap-2 sm:gap-3 shrink-0">
                <a href="{{ route('pos.index') }}" class="inline-flex items-center gap-2 px-3.5 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-semibold transition-colors shadow-sm shadow-sky-600/20 whitespace-nowrap">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                    <span class="hidden sm:inline">Buka Kasir</span>
                    <span class="sm:hidden">Kasir</span>
                </a>
            </div>
        </header>

        <main class="flex-1 overflow-y-auto p-4 lg:p-6 bg-[#F6F8FB]">
            @yield('content')
        </main>
    </div>

    <script>
        const Toast = Swal.mixin({
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            timer: 3000,
            timerProgressBar: true,
            didOpen: (toast) => {
                toast.addEventListener('mouseenter', Swal.stopTimer);
                toast.addEventListener('mouseleave', Swal.resumeTimer);
            }
        });

        const swalModalDefaults = {
            scrollbarPadding: false,
            heightAuto: false,
            backdrop: 'rgba(15, 23, 42, 0.35) backdrop-blur-xs',
            customClass: {
                popup: 'sa-popup-rounded shadow-2xl border border-slate-100',
                confirmButton: 'sa-btn-rounded shadow-sm',
                cancelButton: 'sa-btn-rounded'
            }
        };

        @if(session('success'))
            Toast.fire({ icon: 'success', title: '{{ session("success") }}' });
        @endif

        @if(session('error'))
            Swal.fire({
                ...swalModalDefaults,
                icon: 'error',
                title: 'Gagal!',
                text: '{{ session("error") }}',
                confirmButtonColor: '#0284c7'
            });
        @endif

        @if($errors->any())
            Swal.fire({
                ...swalModalDefaults,
                icon: 'error',
                title: 'Validasi Gagal!',
                html: '<ul class="text-left text-sm text-slate-600 list-disc pl-4">' +
                      @foreach($errors->all() as $error)
                      '<li>{!! addslashes($error) !!}</li>' +
                      @endforeach
                      '</ul>',
                confirmButtonColor: '#0284c7'
            });
        @endif

        function confirmDelete(formElement, entityName = 'Data ini') {
            Swal.fire({
                ...swalModalDefaults,
                title: 'Apakah Anda Yakin?',
                text: entityName + ' akan dihapus secara permanen!',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#ef4444',
                cancelButtonColor: '#94a3b8',
                confirmButtonText: 'Ya, Hapus!',
                cancelButtonText: 'Batal'
            }).then((result) => {
                if (result.isConfirmed) {
                    formElement.submit();
                }
            });
        }
    </script>
</body>
</html>
