<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Kasir F&amp;B — {{ isset($globalStore) && $globalStore->name ? $globalStore->name : config('app.name', 'Tave POS') }}</title>

    @if(isset($globalStore) && $globalStore->logo_path)
        <link rel="icon" href="{{ asset('storage/' . $globalStore->logo_path) }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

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
        .scrollbar-hide::-webkit-scrollbar { display: none; }
        .scrollbar-hide { -ms-overflow-style: none; scrollbar-width: none; }
        button, [role="button"], select { cursor: pointer; }
        button:disabled { cursor: not-allowed; }
    </style>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.min.js"></script>
</head>
<body class="bg-[#F6F8FB] text-slate-900 overflow-hidden h-dvh w-screen flex selection:bg-sky-600 selection:text-white theme-fnb-tave"
      x-data="{ posNavOpen: false }"
      @keydown.escape.window="posNavOpen = false">

    @php
        $storeTitle = isset($globalStore) && $globalStore->name ? $globalStore->name : config('app.name', 'Tave POS');
    @endphp

    <!-- Slide-over Drawer Backdrop (All Viewports) -->
    <div x-show="posNavOpen"
         x-transition.opacity
         @click="posNavOpen = false"
         class="fixed inset-0 bg-slate-900/35 backdrop-blur-xs z-40"
         style="display: none;"></div>

    <!-- On-demand Slide-over Navigation Drawer for POS Focus Mode -->
    <aside :class="posNavOpen ? 'translate-x-0' : '-translate-x-full'"
           aria-label="Navigasi Kasir"
           class="fixed inset-y-0 left-0 z-50 w-64 bg-white border-r border-slate-200/90 shadow-2xl flex flex-col shrink-0 transition-transform duration-200 ease-out">

        <!-- Brand -->
        <div class="h-16 flex items-center justify-between px-4 border-b border-slate-100 shrink-0">
            <div class="flex items-center gap-2.5 min-w-0">
                @if(isset($globalStore) && $globalStore->logo_path)
                    <div class="w-9 h-9 rounded-xl bg-sky-50 border border-sky-200 p-1 flex items-center justify-center shrink-0 overflow-hidden">
                        <img src="{{ asset('storage/' . $globalStore->logo_path) }}" alt="Logo" class="w-full h-full object-contain">
                    </div>
                @else
                    <div class="w-9 h-9 rounded-xl bg-sky-600 text-white flex items-center justify-center shadow-sm shadow-sky-600/20 shrink-0 font-extrabold text-sm">
                        {{ strtoupper(substr($storeTitle, 0, 1)) }}
                    </div>
                @endif
                <div class="min-w-0">
                    <span class="block font-bold text-[12.5px] leading-snug text-slate-900 truncate" title="{{ $storeTitle }}">{{ $storeTitle }}</span>
                    <span class="block text-[11px] font-medium text-sky-600 truncate leading-none mt-0.5">F&amp;B Point of Sale</span>
                </div>
            </div>

            <button type="button"
                    @click="posNavOpen = false"
                    class="inline-flex items-center justify-center w-8 h-8 rounded-lg text-slate-500 hover:text-slate-900 hover:bg-slate-100 shrink-0"
                    title="Tutup Menu"
                    aria-label="Tutup Menu POS">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
            </button>
        </div>

        <!-- Menu -->
        <nav class="flex-1 overflow-y-auto px-3 py-3 space-y-4">
            <div>
                <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Menu Utama</p>
                <div class="space-y-1">
                    @hasrole('Owner|Admin Toko')
                    <a href="{{ route('dashboard') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Overview">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                        <span class="truncate">Overview</span>
                    </a>
                    @endhasrole

                    <a href="{{ route('pos.index') }}" class="relative flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold bg-sky-50/90 text-slate-900 border border-sky-100" title="Order / Kasir">
                        <svg class="w-4 h-4 shrink-0 text-sky-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>
                        <span class="truncate">Order (Kasir)</span>
                        <span class="absolute right-2 w-1 h-5 rounded-full bg-sky-500"></span>
                    </a>

                    <a href="{{ route('tables.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Denah Meja">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="2"/><path d="M5 10v10"/><path d="M19 10v10"/><path d="M9 14h6"/></svg>
                        <span class="truncate">Denah Meja</span>
                    </a>

                    <a href="{{ route('transactions.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Riwayat Order">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        <span class="truncate">Riwayat Order</span>
                    </a>

                    @hasrole('Owner|Admin Toko')
                    <a href="{{ route('products.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Kelola Menu">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m7.5 4.27 9 5.15"/><path d="M21 8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16Z"/><path d="m3.3 7 8.7 5 8.7-5"/><path d="M12 22V12"/></svg>
                        <span class="truncate">Kelola Menu</span>
                    </a>
                    <a href="{{ route('modifiers.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Varian & Topping">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><circle cx="9" cy="6" r="2"/><line x1="4" y1="12" x2="20" y2="12"/><circle cx="15" cy="12" r="2"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="11" cy="18" r="2"/></svg>
                        <span class="truncate">Varian &amp; Topping</span>
                    </a>
                    @endhasrole
                </div>
            </div>

            @hasrole('Owner|Admin Toko')
            <div>
                <p class="px-3 mb-1.5 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Keuangan &amp; Toko</p>
                <div class="space-y-1">
                    <a href="{{ route('settings.payment') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Metode Pembayaran">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="20" height="14" x="2" y="5" rx="2"/><line x1="2" x2="22" y1="10" y2="10"/></svg>
                        <span class="truncate">Pembayaran</span>
                    </a>
                    <a href="{{ route('reports.sales') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Laporan Penjualan">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                        <span class="truncate">Laporan</span>
                    </a>
                    <a href="{{ route('settings.index') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-medium text-slate-600 hover:bg-slate-100/80 hover:text-slate-900 transition-colors" title="Pengaturan">
                        <svg class="w-4 h-4 shrink-0 text-slate-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a1.65 1.65 0 0 0 .33 1.82l.06.06a2 2 0 0 1 0 2.83 2 2 0 0 1-2.83 0l-.06-.06a1.65 1.65 0 0 0-1.82-.33 1.65 1.65 0 0 0-1 1.51V21a2 2 0 0 1-4 0v-.09A1.65 1.65 0 0 0 9 19.4a1.65 1.65 0 0 0-1.82.33l-.06.06a2 2 0 0 1-2.83 0 2 2 0 0 1 0-2.83l.06-.06a1.65 1.65 0 0 0 .33-1.82 1.65 1.65 0 0 0-1.51-1H3a2 2 0 0 1 0-4h.09A1.65 1.65 0 0 0 4.6 9a1.65 1.65 0 0 0-.33-1.82l-.06-.06a2 2 0 0 1 0-2.83 2 2 0 0 1 2.83 0l.06.06a1.65 1.65 0 0 0 1.82.33H9a1.65 1.65 0 0 0 1-1.51V3a2 2 0 0 1 4 0v.09a1.65 1.65 0 0 0 1 1.51 1.65 1.65 0 0 0 1.82-.33l.06-.06a2 2 0 0 1 2.83 0 2 2 0 0 1 0 2.83l-.06.06a1.65 1.65 0 0 0-.33 1.82V9a1.65 1.65 0 0 0 1.51 1H21a2 2 0 0 1 0 4h-.09a1.65 1.65 0 0 0-1.51 1z"/></svg>
                        <span class="truncate">Pengaturan</span>
                    </a>
                </div>
            </div>
            @endhasrole
        </nav>

        <!-- Bottom Kasir Info & Logout -->
        <div class="p-3 border-t border-slate-100 space-y-2 shrink-0">
            <div class="px-2 py-1.5 rounded-xl bg-slate-50 border border-slate-100 flex items-center gap-2.5">
                @php
                    $kasirInitials = collect(explode(' ', trim(auth()->user()->name ?? 'Kasir')))->filter()->map(fn ($p) => strtoupper(substr($p, 0, 1)))->take(2)->implode('');
                @endphp
                <div class="w-8 h-8 rounded-lg bg-sky-600 text-white font-bold text-xs flex items-center justify-center shrink-0">
                    {{ $kasirInitials ?: 'K' }}
                </div>
                <div class="min-w-0 flex-1">
                    <p class="text-xs font-semibold text-slate-900 truncate">{{ auth()->user()->name ?? 'Kasir' }}</p>
                    <p class="text-[11px] text-slate-500 truncate">{{ now()->format('d M Y · H:i') }}</p>
                </div>
            </div>
            <form action="{{ route('logout') }}" method="POST">
                @csrf
                <button type="submit" class="w-full flex items-center gap-3 px-3 py-2 rounded-xl text-sm font-semibold text-red-600 hover:bg-red-50 transition-colors" title="Keluar">
                    <svg class="w-4 h-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/><polyline points="16 17 21 12 16 7"/><line x1="21" y1="12" x2="9" y2="12"/></svg>
                    <span>Keluar</span>
                </button>
            </form>
        </div>
    </aside>

    <!-- Main POS Workspace -->
    <main class="flex-1 min-w-0 h-full overflow-hidden flex flex-col">
        @yield('content')
    </main>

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

        @if(session('success'))
            Toast.fire({ icon: 'success', title: '{{ session("success") }}' });
        @endif

        @if(session('error'))
            Swal.fire({
                icon: 'error',
                title: 'Gagal!',
                text: '{{ session("error") }}',
                confirmButtonColor: '#0284c7'
            });
        @endif
    </script>
</body>
</html>
