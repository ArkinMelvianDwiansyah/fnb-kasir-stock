@php
$tabs = [
    [
        'name' => 'Profil Toko',
        'route' => 'settings.index',
        'match' => 'settings.index',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M3 21h18M5 21V7l7-4 7 4v14M9 21v-6h6v6" />',
    ],
    [
        'name' => 'Struk & Printer',
        'route' => 'settings.receipt',
        'match' => 'settings.receipt',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M6 9V3h12v6M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2M6 14h12v7H6z" />',
    ],
    [
        'name' => 'Pembayaran',
        'route' => 'settings.payment',
        'match' => 'settings.payment',
        'icon' => '<rect x="2" y="5" width="20" height="14" rx="2"/><line x1="2" y1="10" x2="22" y2="10"/>',
    ],
    [
        'name' => 'Pajak & Diskon',
        'route' => 'settings.tax-discount',
        'match' => 'settings.tax-discount',
        'icon' => '<line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/>',
    ],
    [
        'name' => 'Import Produk',
        'route' => 'settings.imports.index',
        'match' => 'settings.imports.*',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/>',
    ],
    [
        'name' => 'Import Pelanggan',
        'route' => 'settings.customers.imports.index',
        'match' => 'settings.customers.imports.*',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="8.5" cy="7" r="4"/><line x1="20" y1="8" x2="20" y2="14"/><line x1="23" y1="11" x2="17" y2="11"/>',
    ],
];

if (auth()->user()?->hasRole('Owner')) {
    array_splice($tabs, 1, 0, [[
        'name' => 'Karyawan',
        'route' => 'settings.employees.index',
        'match' => 'settings.employees.*',
        'icon' => '<path stroke-linecap="round" stroke-linejoin="round" d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path stroke-linecap="round" stroke-linejoin="round" d="M23 21v-2a4 4 0 0 0-3-3.87"/><path stroke-linecap="round" stroke-linejoin="round" d="M16 3.13a4 4 0 0 1 0 7.75"/>',
    ]]);
    $tabs[] = [
        'name' => 'Log Aktivitas',
        'route' => 'settings.activity-logs.index',
        'match' => 'settings.activity-logs.*',
        'icon' => '<polyline points="22 12 18 12 15 21 9 3 6 12 2 12"/>',
    ];
    $tabs[] = [
        'name' => 'Backup DB',
        'route' => 'settings.backup.index',
        'match' => 'settings.backup.*',
        'icon' => '<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M21 12c0 1.66-4 3-9 3s-9-1.34-9-3"/><path d="M3 5v14c0 1.66 4 3 9 3s9-1.34 9-3V5"/>',
    ];
}

$isOwner = count($tabs) > 6;
$gridColsClass = $isOwner
    ? 'grid-cols-2 sm:grid-cols-3 lg:grid-cols-5'
    : 'grid-cols-2 sm:grid-cols-3 xl:grid-cols-6';
@endphp

<!-- Header Page -->
<div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3 mb-4">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pengaturan Sistem</h1>
        <p class="text-sm text-slate-600 mt-1">Kelola identitas toko, akun karyawan, printer struk, pajak, audit aktivitas, dan cadangan sistem.</p>
    </div>
    <span class="hidden sm:inline-flex items-center gap-2 px-3 py-1.5 rounded-full bg-white border border-slate-200/80 text-xs font-semibold text-slate-600 shrink-0">
        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
        {{ $isOwner ? 'Akses Owner (9 Modul)' : 'Akses Admin (6 Modul)' }}
    </span>
</div>

<!-- Full-Width Bento Navigation Bar -->
<nav aria-label="Navigasi Pengaturan" class="w-full bg-white p-2 rounded-2xl border border-slate-200/80 mb-5">
    <div class="grid {{ $gridColsClass }} gap-2">
        @foreach($tabs as $tab)
            @php
                $isActive = request()->routeIs($tab['match']);
            @endphp

            <a href="{{ route($tab['route']) }}"
               class="flex items-center gap-2.5 px-3.5 py-2.5 rounded-xl text-[13px] border transition-all duration-150 min-w-0 {{ $isActive ? 'bg-emerald-500 text-white border-emerald-500 font-semibold shadow-sm shadow-emerald-500/20' : 'bg-[#F8FAFC] text-slate-600 border-slate-200/70 font-medium hover:bg-white hover:text-slate-900 hover:border-slate-300' }}"
               @if($isActive) aria-current="page" @endif>
                <svg class="w-4 h-4 shrink-0 {{ $isActive ? 'text-white' : 'text-slate-400' }}" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.85" aria-hidden="true">
                    {!! $tab['icon'] !!}
                </svg>
                <span class="truncate">{{ $tab['name'] }}</span>
            </a>
        @endforeach
    </div>
</nav>
