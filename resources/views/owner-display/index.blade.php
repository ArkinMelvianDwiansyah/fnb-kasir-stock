@php
    $isTave = true;

    $storeName = isset($globalStore) && $globalStore->name ? $globalStore->name : config('app.name', 'F&B POS');
    $storeMonogram = strtoupper(substr($storeName, 0, 1));
    $editionLabel = 'F&B POS Edition';

    $itemsSoldFloat = (float) ($itemsSold ?? 0);
    $formattedItemsSold = fmod($itemsSoldFloat, 1.0) == 0.0
        ? number_format($itemsSoldFloat, 0, ',', '.')
        : rtrim(rtrim(number_format($itemsSoldFloat, 2, ',', '.'), '0'), ',');

    $habisProducts = $products->where('stock_status', 'HABIS')->values();
    $menipisProducts = $products->where('stock_status', 'MENIPIS')->values();
    $amanProducts = $products->where('stock_status', 'AMAN')->values();

    $rawMaxTrend = collect($trendData)->max('revenue') ?? 0;

    // Accent classes kept static so Tailwind v4 JIT picks up every utility
    $accentLogoGrad = $isTave ? 'bg-sky-600 shadow-sky-600/20' : 'bg-emerald-600 shadow-emerald-600/20';
    $accentText = $isTave ? 'text-sky-600' : 'text-emerald-600';
    $accentBadge = $isTave ? 'bg-sky-50 text-sky-700 border-sky-200/80' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
    $accentIconBox = $isTave ? 'bg-sky-50 text-sky-600 border-sky-200/70' : 'bg-emerald-50 text-emerald-600 border-emerald-200/70';
    $accentDotPing = $isTave ? 'bg-sky-400' : 'bg-emerald-400';
    $accentDot = $isTave ? 'bg-sky-500' : 'bg-emerald-500';
    $accentBarGrad = $isTave ? 'from-sky-600 to-sky-400 shadow-sm shadow-sky-600/25' : 'from-emerald-600 to-teal-400 shadow-sm shadow-emerald-500/25';
    $accentBarSoft = $isTave ? 'from-sky-500/85 to-sky-300' : 'from-emerald-500/80 to-emerald-300';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $storeName }} — TV Monitor</title>

    @if(isset($globalStore) && $globalStore->logo_path)
        <link rel="icon" href="{{ asset('storage/' . $globalStore->logo_path) }}" type="image/png">
    @else
        <link rel="icon" href="{{ asset('favicon.ico') }}">
    @endif

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    @if($isTave)
        <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @else
        <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @endif

    <style>
        :root {
            --tv-bg: #F6F8FB;
            --tv-surface: #FFFFFF;
            --tv-surface-soft: #F8FAFC;
            --tv-track: #F1F5F9;
            --tv-border: rgba(226, 232, 240, 0.9);
            --tv-border-subtle: rgba(226, 232, 240, 0.55);
            --tv-text: #0F172A;
            --tv-text-secondary: #475569;
            --tv-text-muted: #64748B;
            --tv-row-hover: #F8FAFC;
            --tv-pill-bg: #F4F6F9;
            --tv-dropdown-bg: #FFFFFF;
            --tv-shadow: 0 1px 2px rgba(15, 23, 42, 0.04);
        }

        body.tv-mode-dark {
            --tv-bg: #0B111E;
            --tv-surface: #121A2B;
            --tv-surface-soft: #172136;
            --tv-track: #1B2740;
            --tv-border: rgba(51, 65, 85, 0.65);
            --tv-border-subtle: rgba(51, 65, 85, 0.4);
            --tv-text: #F8FAFC;
            --tv-text-secondary: #CBD5E1;
            --tv-text-muted: #94A3B8;
            --tv-row-hover: rgba(30, 41, 59, 0.65);
            --tv-pill-bg: #182338;
            --tv-dropdown-bg: #162033;
            --tv-shadow: 0 4px 18px rgba(2, 6, 23, 0.35);
        }

        body.tv-mode-midnight {
            --tv-bg: #050507;
            --tv-surface: #101116;
            --tv-surface-soft: #161820;
            --tv-track: #1C1F2A;
            --tv-border: rgba(63, 63, 70, 0.55);
            --tv-border-subtle: rgba(63, 63, 70, 0.35);
            --tv-text: #FAFAFA;
            --tv-text-secondary: #D4D4D8;
            --tv-text-muted: #A1A1AA;
            --tv-row-hover: rgba(39, 39, 42, 0.55);
            --tv-pill-bg: #18181D;
            --tv-dropdown-bg: #14151C;
            --tv-shadow: 0 4px 20px rgba(0, 0, 0, 0.5);
        }

        body.tv-mode-ocean {
            --tv-bg: #04101F;
            --tv-surface: #0A1A30;
            --tv-surface-soft: #0F233E;
            --tv-track: #142C4D;
            --tv-border: rgba(56, 189, 248, 0.16);
            --tv-border-subtle: rgba(56, 189, 248, 0.1);
            --tv-text: #F0F9FF;
            --tv-text-secondary: #BAE6FD;
            --tv-text-muted: #7DD3FC;
            --tv-row-hover: rgba(14, 165, 233, 0.12);
            --tv-pill-bg: #0E223D;
            --tv-dropdown-bg: #0D223D;
            --tv-shadow: 0 6px 20px rgba(2, 12, 27, 0.45);
        }

        body.tv-layout-cinematic {
            --tv-bg: #090D16;
            --tv-surface: rgba(15, 23, 42, 0.72);
            --tv-surface-soft: rgba(30, 41, 59, 0.58);
            --tv-track: rgba(30, 41, 59, 0.72);
            --tv-border: rgba(255, 255, 255, 0.14);
            --tv-border-subtle: rgba(255, 255, 255, 0.08);
            --tv-text: #F8FAFC;
            --tv-text-secondary: #E2E8F0;
            --tv-text-muted: #94A3B8;
            --tv-row-hover: rgba(255, 255, 255, 0.08);
            --tv-pill-bg: rgba(30, 41, 59, 0.75);
            --tv-dropdown-bg: #121B2E;
            background-size: cover !important;
            background-position: center !important;
            background-attachment: fixed !important;
        }

        body.tv-layout-cinematic::before {
            content: '';
            position: fixed;
            inset: 0;
            background: rgba(9, 13, 22, 0.58);
            backdrop-filter: blur(8px);
            z-index: 0;
            pointer-events: none;
        }

        body {
            font-family: '{{ $isTave ? 'Plus Jakarta Sans' : 'Inter' }}', sans-serif;
            background-color: var(--tv-bg);
            color: var(--tv-text);
        }

        .tv-surface {
            background-color: var(--tv-surface);
            border: 1px solid var(--tv-border);
            box-shadow: var(--tv-shadow);
        }

        .tv-dropdown {
            background-color: var(--tv-dropdown-bg);
            border: 1px solid var(--tv-border);
            box-shadow: 0 18px 40px -12px rgba(2, 6, 23, 0.35);
        }

        body.tv-layout-cinematic .tv-surface {
            backdrop-filter: blur(18px);
        }

        .tv-surface-soft {
            background-color: var(--tv-surface-soft);
            border: 1px solid var(--tv-border-subtle);
        }

        .tv-track {
            background-color: var(--tv-track);
            border: 1px solid var(--tv-border-subtle);
        }

        .tv-pill {
            background-color: var(--tv-pill-bg);
            border: 1px solid var(--tv-border);
        }

        .tv-divider {
            border-color: var(--tv-border-subtle);
        }

        .tv-text { color: var(--tv-text); }
        .tv-text-secondary { color: var(--tv-text-secondary); }
        .tv-text-muted { color: var(--tv-text-muted); }

        .tv-row:hover {
            background-color: var(--tv-row-hover);
        }

        .no-scrollbar::-webkit-scrollbar { display: none; }
        .no-scrollbar { -ms-overflow-style: none; scrollbar-width: none; }

        @keyframes tvMarquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .tv-marquee-track {
            display: inline-flex;
            width: max-content;
            animation: tvMarquee 42s linear infinite;
        }

        .tv-marquee-track:hover {
            animation-play-state: paused;
        }

        .tv-marquee-mask {
            -webkit-mask-image: linear-gradient(to right, transparent 0%, black 3%, black 97%, transparent 100%);
            mask-image: linear-gradient(to right, transparent 0%, black 3%, black 97%, transparent 100%);
        }

        .tv-mode-dark .tv-status-pill-warn,
        .tv-mode-midnight .tv-status-pill-warn,
        .tv-mode-ocean .tv-status-pill-warn,
        .tv-layout-cinematic .tv-status-pill-warn {
            background-color: rgba(245, 158, 11, 0.14) !important;
            border-color: rgba(245, 158, 11, 0.28) !important;
            color: #FBBF24 !important;
        }

        .tv-mode-dark .tv-status-pill-danger,
        .tv-mode-midnight .tv-status-pill-danger,
        .tv-mode-ocean .tv-status-pill-danger,
        .tv-layout-cinematic .tv-status-pill-danger {
            background-color: rgba(239, 68, 68, 0.16) !important;
            border-color: rgba(239, 68, 68, 0.3) !important;
            color: #F87171 !important;
        }

        .tv-mode-dark .tv-status-pill-ok,
        .tv-mode-midnight .tv-status-pill-ok,
        .tv-mode-ocean .tv-status-pill-ok,
        .tv-layout-cinematic .tv-status-pill-ok {
            background-color: rgba(16, 185, 129, 0.15) !important;
            border-color: rgba(16, 185, 129, 0.28) !important;
            color: #34D399 !important;
        }

        body.theme-fnb-tave.tv-mode-dark .tv-status-pill-ok,
        body.theme-fnb-tave.tv-mode-midnight .tv-status-pill-ok,
        body.theme-fnb-tave.tv-mode-ocean .tv-status-pill-ok,
        body.theme-fnb-tave.tv-layout-cinematic .tv-status-pill-ok {
            background-color: rgba(14, 165, 233, 0.16) !important;
            border-color: rgba(56, 189, 248, 0.3) !important;
            color: #38BDF8 !important;
        }
    </style>
</head>
<body class="min-h-screen lg:h-screen lg:overflow-hidden flex flex-col transition-colors duration-300 relative {{ $isTave ? 'theme-fnb-tave' : '' }}"
      :class="[modeClass, layoutClass]"
      :style="layout === 'cinematic1'
          ? 'background-image: url(https://images.unsplash.com/photo-1506744626753-14002e21b297?auto=format&fit=crop&w=1920&q=80)'
          : (layout === 'cinematic2' ? 'background-image: url(https://images.unsplash.com/photo-1451187580459-43490279c0fa?auto=format&fit=crop&w=1920&q=80)' : '')"
      x-data="{
          showHeader: localStorage.getItem('ownerShowHeader') !== 'false',
          theme: (() => {
              const saved = localStorage.getItem('ownerDisplayTheme');
              return ['light', 'classic', 'midnight', 'ocean'].includes(saved) ? saved : 'light';
          })(),
          layout: (() => {
              const saved = localStorage.getItem('ownerDisplayLayout');
              return ['default', 'split', 'cinematic1', 'cinematic2'].includes(saved) ? saved : 'default';
          })(),
          showThemeMenu: false,
          showLayoutMenu: false,
          activeModal: null,
          nowTime: new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }),
          get isDarkSurface() {
              return this.layout.startsWith('cinematic') || this.theme !== 'light';
          },
          selectTheme(nextTheme) {
              this.theme = nextTheme;
              if (this.layout.startsWith('cinematic')) {
                  this.layout = 'default';
              }
              this.showThemeMenu = false;
          },
          get modeClass() {
              if (this.layout.startsWith('cinematic')) return '';
              if (this.theme === 'classic') return 'tv-mode-dark';
              if (this.theme === 'midnight') return 'tv-mode-midnight';
              if (this.theme === 'ocean') return 'tv-mode-ocean';
              return '';
          },
          get layoutClass() {
              if (this.layout.startsWith('cinematic')) return 'tv-layout-cinematic';
              return '';
          }
      }"
      x-init="
          window.tvData = $data;
          setInterval(() => nowTime = new Date().toLocaleTimeString('id-ID', { hour: '2-digit', minute: '2-digit', second: '2-digit' }), 1000);
          $watch('showHeader', val => localStorage.setItem('ownerShowHeader', val));
          $watch('theme', val => localStorage.setItem('ownerDisplayTheme', val));
          $watch('layout', val => localStorage.setItem('ownerDisplayLayout', val));
      ">

    <!-- Top Command Header -->
    <header class="tv-surface border-t-0 border-x-0 px-4 sm:px-6 h-16 flex items-center justify-between gap-4 shrink-0 relative z-20">
        <!-- Brand & Live Badge -->
        <div class="flex items-center gap-3 min-w-0">
            @if(isset($globalStore) && $globalStore->logo_path)
                <div class="w-9 h-9 rounded-xl bg-white border border-slate-200/80 p-0.5 flex items-center justify-center shrink-0 overflow-hidden shadow-2xs">
                    <img src="{{ asset('storage/' . $globalStore->logo_path) }}" alt="{{ $storeName }}" class="w-full h-full object-contain">
                </div>
            @else
                <div class="w-9 h-9 rounded-xl {{ $accentLogoGrad }} text-white font-bold text-sm flex items-center justify-center shadow-sm shrink-0">
                    {{ $storeMonogram }}
                </div>
            @endif

            <div class="min-w-0">
                <div class="flex items-center gap-2 flex-wrap">
                    <h1 class="text-sm sm:text-base font-extrabold tv-text tracking-tight truncate">{{ $storeName }}</h1>
                    <span class="px-2 py-0.5 rounded-md text-[10px] font-bold uppercase tracking-wider border tv-status-pill-ok {{ $accentBadge }}">
                        TV Monitor
                    </span>
                    <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider border tv-status-pill-ok {{ $accentBadge }}">
                        <span class="relative flex h-2 w-2">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full {{ $accentDotPing }} opacity-75"></span>
                            <span class="relative inline-flex rounded-full h-2 w-2 {{ $accentDot }}"></span>
                        </span>
                        Live
                    </span>
                </div>
                <p class="text-[11px] tv-text-muted truncate hidden sm:block">{{ $editionLabel }} &middot; Pantauan Stok &amp; Performa Real-Time</p>
            </div>
        </div>

        <!-- Clock & Display Controls -->
        <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
            <div class="hidden md:flex flex-col items-end pr-3 mr-1 border-r tv-divider">
                <span class="text-base font-extrabold tv-text tabular-nums leading-tight" x-text="nowTime"></span>
                <span class="text-[10.5px] font-medium tv-text-muted uppercase tracking-wider">{{ now()->translatedFormat('l, d M Y') }}</span>
            </div>

            <!-- Theme Selector -->
            <div class="relative" @click.outside="showThemeMenu = false">
                <button type="button"
                        @click="showThemeMenu = !showThemeMenu; showLayoutMenu = false"
                        class="h-9 px-3 rounded-xl tv-pill tv-text-secondary hover:opacity-90 text-xs font-semibold flex items-center gap-1.5 transition-all"
                        title="Pilih Tampilan TV">
                    <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                    <span class="hidden sm:inline">Tampilan</span>
                </button>

                <div x-show="showThemeMenu"
                     style="display: none;"
                     x-transition
                     class="absolute right-0 mt-2 w-48 tv-dropdown rounded-2xl p-1.5 z-50 text-xs">
                    <button type="button" @click="selectTheme('light')"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="!layout.startsWith('cinematic') && theme === 'light' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <span class="w-3 h-3 rounded-full bg-[#F6F8FB] border border-slate-300 shrink-0"></span>
                        Bento Light
                    </button>
                    <button type="button" @click="selectTheme('classic')"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="!layout.startsWith('cinematic') && theme === 'classic' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <span class="w-3 h-3 rounded-full bg-[#0B111E] border border-slate-600 shrink-0"></span>
                        Executive Dark
                    </button>
                    <button type="button" @click="selectTheme('midnight')"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="!layout.startsWith('cinematic') && theme === 'midnight' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <span class="w-3 h-3 rounded-full bg-black border border-zinc-700 shrink-0"></span>
                        AMOLED Night
                    </button>
                    <button type="button" @click="selectTheme('ocean')"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="!layout.startsWith('cinematic') && theme === 'ocean' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <span class="w-3 h-3 rounded-full bg-[#0A1A30] border border-sky-500/60 shrink-0"></span>
                        Deep Ocean
                    </button>
                </div>
            </div>

            <!-- Layout Selector -->
            <div class="relative" @click.outside="showLayoutMenu = false">
                <button type="button"
                        @click="showLayoutMenu = !showLayoutMenu; showThemeMenu = false"
                        class="h-9 px-3 rounded-xl tv-pill tv-text-secondary hover:opacity-90 text-xs font-semibold flex items-center gap-1.5 transition-all"
                        title="Pilih Susunan Grid">
                    <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="9" y1="21" x2="9" y2="9"/></svg>
                    <span class="hidden sm:inline">Layout</span>
                </button>

                <div x-show="showLayoutMenu"
                     style="display: none;"
                     x-transition
                     class="absolute right-0 mt-2 w-52 tv-dropdown rounded-2xl p-1.5 z-50 text-xs">
                    <button type="button" @click="layout = 'default'; showLayoutMenu = false"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="layout === 'default' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/></svg>
                        Bento Grid
                    </button>
                    <button type="button" @click="layout = 'split'; showLayoutMenu = false"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="layout === 'split' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="8" height="18" rx="2"/><rect x="13" y="3" width="8" height="18" rx="2"/></svg>
                        Split Screen
                    </button>
                    <div class="border-t tv-divider my-1"></div>
                    <p class="px-3 py-1 text-[10px] font-bold uppercase tracking-wider tv-text-muted">Wallpaper Glass</p>
                    <button type="button" @click="layout = 'cinematic1'; showLayoutMenu = false"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="layout === 'cinematic1' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                        Alam (Mountains)
                    </button>
                    <button type="button" @click="layout = 'cinematic2'; showLayoutMenu = false"
                            class="w-full text-left px-3 py-2 rounded-xl flex items-center gap-2.5 tv-row transition-colors"
                            :class="layout === 'cinematic2' ? 'font-bold {{ $accentText }}' : 'tv-text-secondary font-medium'">
                        <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                        Space Backdrop
                    </button>
                </div>
            </div>

            <!-- Collapse Metrics Toggle -->
            <button type="button"
                    @click="showHeader = !showHeader"
                    class="w-9 h-9 rounded-xl tv-pill tv-text-secondary hover:opacity-90 flex items-center justify-center transition-all"
                    :title="showHeader ? 'Fokus Daftar Stok' : 'Tampilkan Ringkasan KPI'">
                <svg x-show="showHeader" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18 15l-6-6-6 6"/></svg>
                <svg x-show="!showHeader" style="display: none;" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 9l6 6 6-6"/></svg>
            </button>

            <a href="{{ route('dashboard') }}"
               class="h-9 px-3.5 rounded-xl tv-pill tv-text hover:opacity-90 text-xs font-bold inline-flex items-center gap-1.5 transition-all">
                <span>&larr;</span>
                <span>Kembali</span>
            </a>
        </div>
    </header>

    <!-- Main Bento Workspace -->
    <main class="flex-1 p-4 sm:p-5 overflow-y-auto lg:overflow-hidden flex flex-col gap-4 relative z-10 min-h-0"
          :class="layout === 'split' ? 'lg:grid lg:grid-cols-12 lg:items-stretch' : ''">

        <!-- Top Bento Analytics Row -->
        <section x-show="showHeader"
                 x-transition
                 class="grid grid-cols-1 lg:grid-cols-12 gap-4 shrink-0"
                 :class="layout === 'split' ? 'lg:col-span-5 lg:flex lg:flex-col' : ''">

            <!-- Hero Bento: Pendapatan & 7-Day Framed Capsules (5 cols) -->
            <div class="lg:col-span-5 tv-surface rounded-2xl p-5 flex flex-col justify-between gap-4"
                 :class="layout === 'split' ? 'lg:flex-1' : ''">
                <div class="flex flex-col sm:flex-row lg:flex-row items-stretch justify-between gap-4 h-full">
                    <div class="flex flex-col justify-between min-w-0 flex-1">
                        <div>
                            <div class="flex items-center gap-2">
                                <span class="w-7 h-7 rounded-lg border flex items-center justify-center shrink-0 tv-status-pill-ok {{ $accentIconBox }}">
                                    <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2"><line x1="12" y1="1" x2="12" y2="23"/><path d="M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"/></svg>
                                </span>
                                <span class="text-[11px] font-bold uppercase tracking-wider tv-text-muted">Pendapatan Hari Ini</span>
                            </div>

                            <p class="text-2xl sm:text-3xl font-extrabold tv-text tabular-nums tracking-tight mt-2.5 truncate">
                                Rp {{ number_format($todayRevenue, 0, ',', '.') }}
                            </p>

                            @if(isset($todayShipping) && $todayShipping > 0)
                                <p class="text-[11px] font-semibold {{ $accentText }} mt-0.5 tabular-nums">
                                    + Rp {{ number_format($todayShipping, 0, ',', '.') }} packaging / delivery
                                </p>
                            @endif
                        </div>

                        <div class="flex items-center gap-2 mt-3 pt-3 border-t tv-divider">
                            @if($revenueChange > 0)
                                <span class="px-2 py-0.5 rounded-md border text-[11px] font-bold tabular-nums tv-status-pill-ok bg-emerald-50 border-emerald-200/80 text-emerald-700">
                                    +{{ number_format($revenueChange, 1) }}%
                                </span>
                            @elseif($revenueChange < 0)
                                <span class="px-2 py-0.5 rounded-md border text-[11px] font-bold tabular-nums tv-status-pill-danger bg-red-50 border-red-200/80 text-red-700">
                                    {{ number_format($revenueChange, 1) }}%
                                </span>
                            @else
                                <span class="px-2 py-0.5 rounded-md tv-pill text-[11px] font-bold tv-text-muted tabular-nums">
                                    0%
                                </span>
                            @endif
                            <span class="text-[11px] tv-text-muted">vs kemarin</span>
                        </div>
                    </div>

                    <!-- Mini 7-Day Framed Bento Capsules -->
                    <div class="sm:w-52 lg:w-48 xl:w-56 shrink-0 flex flex-col justify-end pt-7">
                        <div class="h-24 flex items-stretch gap-1.5">
                            @foreach($trendData as $index => $trend)
                                @php
                                    $pct = $rawMaxTrend > 0 ? round(($trend['revenue'] / $rawMaxTrend) * 100) : 0;
                                    $barHeight = $trend['revenue'] > 0 ? max($pct, 16) : 0;
                                    $isPeak = $rawMaxTrend > 0 && $trend['revenue'] == $rawMaxTrend;
                                @endphp
                                <div class="flex-1 min-w-0 h-full flex flex-col justify-end relative group">
                                    <div class="hidden group-hover:flex flex-col items-center absolute bottom-full mb-1.5 bg-slate-900 text-white text-[10px] py-1 px-2 rounded-md whitespace-nowrap z-30 pointer-events-none shadow-md tabular-nums {{ $index === 0 ? 'left-0' : ($index === count($trendData) - 1 ? 'right-0' : 'left-1/2 -translate-x-1/2') }}">
                                        <span class="font-bold text-slate-300">{{ $trend['day'] }}</span>
                                        <span class="font-extrabold">Rp {{ number_format($trend['revenue'], 0, ',', '.') }}</span>
                                    </div>

                                    <div class="w-full h-full rounded-xl tv-track p-0.5 flex flex-col justify-end items-center overflow-hidden">
                                        @if($barHeight > 0)
                                            <div class="w-full rounded-lg bg-gradient-to-t transition-all duration-300 {{ $isPeak ? $accentBarGrad : $accentBarSoft }}"
                                                 style="height: {{ $barHeight }}%;"></div>
                                        @else
                                            <div class="w-full h-1 rounded-full bg-slate-300/60"></div>
                                        @endif
                                    </div>
                                </div>
                            @endforeach
                        </div>
                        <div class="flex items-center gap-1.5 mt-1.5">
                            @foreach($trendData as $trend)
                                @php $isPeak = $rawMaxTrend > 0 && $trend['revenue'] == $rawMaxTrend; @endphp
                                <span class="flex-1 text-center text-[10px] truncate tabular-nums {{ $isPeak ? 'font-bold tv-text' : 'font-medium tv-text-muted' }}">
                                    {{ $trend['day'] }}
                                </span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3 Crisp KPI Bento Cards (7 cols) -->
            <div class="lg:col-span-7 grid grid-cols-1 sm:grid-cols-3 gap-4"
                 :class="layout === 'split' ? 'lg:grid-cols-1 xl:grid-cols-3' : ''">
                <!-- KPI: Total Transaksi -->
                <div class="tv-surface rounded-2xl p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider tv-text-muted">Total Transaksi</span>
                        <span class="w-8 h-8 rounded-xl bg-blue-50 text-blue-600 border border-blue-200/70 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                        </span>
                    </div>
                    <p class="text-3xl font-extrabold tv-text tabular-nums tracking-tight mt-3">{{ number_format($totalTransactions, 0, ',', '.') }}</p>
                    <div class="flex items-center justify-between gap-2 mt-3 pt-3 border-t tv-divider">
                        <span class="text-[11px] font-medium tv-text-muted">Transaksi selesai</span>
                        <span class="px-2 py-0.5 rounded-md tv-pill text-[10px] font-semibold tv-text-secondary tabular-nums">Hari ini</span>
                    </div>
                </div>

                <!-- KPI: Barang / Unit Terjual -->
                <div class="tv-surface rounded-2xl p-5 flex flex-col justify-between">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider tv-text-muted">Item Terjual</span>
                        <span class="w-8 h-8 rounded-xl bg-amber-50 text-amber-600 border border-amber-200/70 flex items-center justify-center shrink-0">
                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                        </span>
                    </div>
                    <p class="text-3xl font-extrabold tv-text tabular-nums tracking-tight mt-3">{{ $formattedItemsSold }}</p>
                    <div class="flex items-center justify-between gap-2 mt-3 pt-3 border-t tv-divider">
                        <span class="text-[11px] font-medium tv-text-muted">Total kuantitas keluar</span>
                        <span class="px-2 py-0.5 rounded-md tv-pill text-[10px] font-semibold tv-text-secondary">Pcs / Porsi</span>
                    </div>
                </div>

                <!-- KPI: Peringatan Stok -->
                <div class="tv-surface rounded-2xl p-5 flex flex-col justify-between {{ $lowStockCount > 0 ? 'ring-1 ring-red-400/40' : '' }}">
                    <div class="flex items-center justify-between gap-2">
                        <span class="text-[11px] font-bold uppercase tracking-wider {{ $lowStockCount > 0 ? 'text-red-500' : 'tv-text-muted' }}">Peringatan Stok</span>
                        <span class="w-8 h-8 rounded-xl border flex items-center justify-center shrink-0 {{ $lowStockCount > 0 ? 'tv-status-pill-danger bg-red-50 text-red-600 border-red-200/80' : 'tv-status-pill-ok ' . $accentIconBox }}">
                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
                        </span>
                    </div>
                    <p class="text-3xl font-extrabold tabular-nums tracking-tight mt-3 {{ $lowStockCount > 0 ? 'text-red-500' : 'tv-text' }}">
                        {{ $lowStockCount ?? 0 }}
                        <span class="text-sm font-semibold tv-text-muted ml-0.5">Item</span>
                    </p>
                    <div class="flex items-center justify-between gap-1.5 mt-3 pt-3 border-t tv-divider">
                        @if($lowStockCount > 0)
                            <span class="text-[11px] font-semibold text-red-500">Perlu restock</span>
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold tabular-nums tv-status-pill-danger bg-red-50 border-red-200 text-red-700">
                                {{ $habisProducts->count() }} Habis &middot; {{ $menipisProducts->count() }} Tipis
                            </span>
                        @else
                            <span class="text-[11px] font-medium tv-text-muted">Kesehatan inventori</span>
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold tv-status-pill-ok bg-emerald-50 border-emerald-200 text-emerald-700">
                                Semua Aman
                            </span>
                        @endif
                    </div>
                </div>
            </div>
        </section>

        <!-- Bottom Bento Row: 3 Stock Monitor Panels -->
        <section class="flex-1 grid grid-cols-1 md:grid-cols-3 gap-4 min-h-[250px] lg:overflow-hidden"
                 :class="layout === 'split' ? (showHeader ? 'lg:col-span-7 md:grid-cols-3' : 'lg:col-span-12 md:grid-cols-3') : ''">

            <!-- Panel 1: Stok Habis -->
            <div @click="activeModal = 'HABIS'"
                 class="tv-surface rounded-2xl overflow-hidden flex flex-col cursor-pointer hover:border-red-400/70 transition-all group">
                <div class="px-5 py-3.5 border-b tv-divider flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-red-500 {{ $habisProducts->count() > 0 ? 'animate-pulse' : '' }}"></span>
                        <div>
                            <h2 class="text-sm font-bold tv-text">Stok Habis</h2>
                            <p class="text-[11px] tv-text-muted">Klik untuk lihat penuh</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg border text-xs font-extrabold tabular-nums tv-status-pill-danger bg-red-50 border-red-200 text-red-700">
                        {{ $habisProducts->count() }}
                    </span>
                </div>

                <div class="flex-1 overflow-auto p-3 no-scrollbar space-y-2" data-tv-autoscroll>
                    @forelse($habisProducts as $product)
                        <div class="tv-surface-soft rounded-xl px-3.5 py-2.5 flex items-center justify-between gap-2.5 tv-row transition-colors">
                            <div class="min-w-0">
                                <p class="text-[13px] font-bold tv-text truncate">{{ $product->name }}</p>
                                <p class="text-[11px] tv-text-muted truncate">{{ $product->category->name ?? 'Umum' }}</p>
                            </div>
                            <span class="px-2 py-0.5 rounded-md border text-[10px] font-bold uppercase tracking-wider shrink-0 tv-status-pill-danger bg-red-50 border-red-200 text-red-700">
                                Habis
                            </span>
                        </div>
                    @empty
                        <div class="h-full min-h-[160px] flex flex-col items-center justify-center text-center px-4">
                            <div class="w-10 h-10 rounded-xl tv-pill flex items-center justify-center tv-text-muted mb-2.5">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg>
                            </div>
                            <p class="text-xs font-semibold tv-text-secondary">Tidak ada stok yang habis</p>
                            <p class="text-[11px] tv-text-muted mt-0.5">Semua produk siap dijual hari ini.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Panel 2: Stok Menipis -->
            <div @click="activeModal = 'MENIPIS'"
                 class="tv-surface rounded-2xl overflow-hidden flex flex-col cursor-pointer hover:border-amber-400/70 transition-all group">
                <div class="px-5 py-3.5 border-b tv-divider flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                        <div>
                            <h2 class="text-sm font-bold tv-text">Stok Menipis</h2>
                            <p class="text-[11px] tv-text-muted">Mendekati batas minimum</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg border text-xs font-extrabold tabular-nums tv-status-pill-warn bg-amber-50 border-amber-200 text-amber-700">
                        {{ $menipisProducts->count() }}
                    </span>
                </div>

                <div class="flex-1 overflow-auto p-3 no-scrollbar space-y-2" data-tv-autoscroll>
                    @forelse($menipisProducts as $product)
                        @php
                            $stockVal = $product->total_stock ?? 0;
                            $minVal = $product->min_stock ?? 10;
                            $pct = min(100, ($stockVal / max($minVal, 1)) * 100);
                        @endphp
                        <div class="tv-surface-soft rounded-xl px-3.5 py-2.5 tv-row transition-colors">
                            <div class="flex items-center justify-between gap-2 mb-1.5">
                                <span class="text-[13px] font-bold tv-text truncate">{{ $product->name }}</span>
                                <span class="px-2 py-0.5 rounded-md border text-[10.5px] font-bold tabular-nums shrink-0 tv-status-pill-warn bg-amber-50 border-amber-200 text-amber-700">
                                    {{ $product->formatted_stock }}
                                </span>
                            </div>
                            <div class="flex items-center gap-2">
                                <div class="flex-1 h-1.5 rounded-full tv-track overflow-hidden">
                                    <div class="h-full rounded-full bg-amber-500 transition-all duration-700" style="width: {{ max($pct, 6) }}%"></div>
                                </div>
                                <span class="text-[10px] font-semibold tv-text-muted tabular-nums shrink-0">Min {{ $minVal }}</span>
                            </div>
                        </div>
                    @empty
                        <div class="h-full min-h-[160px] flex flex-col items-center justify-center text-center px-4">
                            <div class="w-10 h-10 rounded-xl tv-pill flex items-center justify-center tv-text-muted mb-2.5">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>
                            </div>
                            <p class="text-xs font-semibold tv-text-secondary">Semua stok dalam batas aman</p>
                            <p class="text-[11px] tv-text-muted mt-0.5">Belum ada produk di bawah stok minimum.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Panel 3: Stok Aman -->
            <div @click="activeModal = 'AMAN'"
                 class="tv-surface rounded-2xl overflow-hidden flex flex-col cursor-pointer hover:border-emerald-400/70 transition-all group">
                <div class="px-5 py-3.5 border-b tv-divider flex items-center justify-between gap-2 shrink-0">
                    <div class="flex items-center gap-2.5">
                        <span class="w-2.5 h-2.5 rounded-full {{ $accentDot }}"></span>
                        <div>
                            <h2 class="text-sm font-bold tv-text">Stok Aman</h2>
                            <p class="text-[11px] tv-text-muted">Daftar ketersediaan produk</p>
                        </div>
                    </div>
                    <span class="px-2.5 py-1 rounded-lg border text-xs font-extrabold tabular-nums tv-status-pill-ok {{ $accentBadge }}">
                        {{ $amanProducts->count() }}
                    </span>
                </div>

                <div class="flex-1 overflow-auto p-3 no-scrollbar space-y-1.5" data-tv-autoscroll>
                    @forelse($amanProducts->take(100) as $product)
                        <div class="tv-surface-soft rounded-xl px-3.5 py-2 flex items-center justify-between gap-2 tv-row transition-colors">
                            <span class="text-[12.5px] font-semibold tv-text-secondary truncate">{{ $product->name }}</span>
                            <span class="px-2 py-0.5 rounded-md border text-[11px] font-bold tabular-nums shrink-0 tv-status-pill-ok {{ $accentBadge }}">
                                {{ $product->formatted_stock }}
                            </span>
                        </div>
                    @empty
                        <div class="h-full min-h-[160px] flex flex-col items-center justify-center text-center px-4">
                            <p class="text-xs font-semibold tv-text-secondary">Belum ada data stok produk</p>
                        </div>
                    @endforelse
                </div>
            </div>
        </section>
    </main>

    <!-- Bottom Live Activity Bar -->
    <footer class="tv-surface border-b-0 border-x-0 px-4 sm:px-6 h-11 flex items-center gap-3 shrink-0 relative z-20">
        <span class="inline-flex items-center gap-2 px-2.5 py-1 rounded-lg border text-[11px] font-bold uppercase tracking-wider shrink-0 tv-status-pill-ok {{ $accentBadge }}">
            <span class="w-1.5 h-1.5 rounded-full {{ $accentDot }} animate-pulse"></span>
            Aktivitas Live
        </span>

        <div class="flex-1 overflow-hidden tv-marquee-mask">
            @if(count($recentTransactions) > 0)
                <div class="tv-marquee-track items-center">
                    @for($loopCopy = 0; $loopCopy < 2; $loopCopy++)
                        @foreach($recentTransactions as $trx)
                            <div class="inline-flex items-center gap-2 mx-3 px-3 py-1 rounded-lg tv-pill text-xs whitespace-nowrap">
                                <span class="font-bold tv-text-muted tabular-nums">{{ $trx->created_at->format('H:i') }}</span>
                                <span class="tv-text-secondary font-medium">{{ $trx->user->name ?? 'Kasir' }}</span>
                                <span class="font-extrabold {{ $accentText }} tabular-nums">Rp {{ number_format($trx->grand_total, 0, ',', '.') }}</span>
                                <span class="tv-text-muted tabular-nums">({{ $trx->items_count ?? $trx->items->count() }} item)</span>
                            </div>
                        @endforeach
                    @endfor
                </div>
            @else
                <span class="text-xs tv-text-muted">Belum ada transaksi tercatat hari ini.</span>
            @endif
        </div>

        <span class="hidden sm:inline-block text-[11px] tv-text-muted font-medium tabular-nums shrink-0">
            Sinkron otomatis 30d
        </span>
    </footer>

    <!-- Fullscreen Stock Modals -->
    <div x-show="activeModal"
         x-transition.opacity
         class="fixed inset-0 z-50 flex flex-col"
         style="display: none; background-color: var(--tv-bg);">

        @php
            $modalConfigs = [
                'HABIS' => [
                    'title' => 'Stok Habis',
                    'dot' => 'bg-red-500',
                    'items' => $habisProducts,
                    'col4' => 'Status',
                    'badgeClass' => 'tv-status-pill-danger bg-red-50 border-red-200 text-red-700',
                ],
                'MENIPIS' => [
                    'title' => 'Stok Menipis',
                    'dot' => 'bg-amber-500',
                    'items' => $menipisProducts,
                    'col4' => 'Sisa Stok',
                    'badgeClass' => 'tv-status-pill-warn bg-amber-50 border-amber-200 text-amber-700',
                ],
                'AMAN' => [
                    'title' => 'Stok Aman',
                    'dot' => $accentDot,
                    'items' => $amanProducts->take(150),
                    'col4' => 'Stok',
                    'badgeClass' => 'tv-status-pill-ok ' . $accentBadge,
                ],
            ];
        @endphp

        @foreach($modalConfigs as $modalKey => $cfg)
            <div x-show="activeModal === '{{ $modalKey }}'"
                 style="background-color: var(--tv-bg);"
                 class="w-full h-full flex flex-col">
                <div class="tv-surface border-t-0 border-x-0 px-6 sm:px-8 py-4 flex items-center justify-between shrink-0">
                    <div class="flex items-center gap-3">
                        <span class="w-3 h-3 rounded-full {{ $cfg['dot'] }}"></span>
                        <h3 class="text-lg sm:text-xl font-extrabold tv-text tracking-tight">
                            {{ $cfg['title'] }} ({{ $cfg['items']->count() }})
                        </h3>
                    </div>
                    <button type="button"
                            @click="activeModal = null"
                            class="px-4 py-2 rounded-xl tv-pill tv-text hover:opacity-90 text-xs font-bold transition-all">
                        &times; Tutup
                    </button>
                </div>

                <div class="flex-1 overflow-y-auto p-6 sm:p-8">
                    <div class="tv-surface rounded-2xl overflow-hidden max-w-6xl mx-auto">
                        <table class="w-full text-left text-sm">
                            <thead class="tv-surface-soft border-b tv-divider text-xs uppercase tv-text-muted">
                                <tr>
                                    <th class="px-6 py-3.5 font-bold">Produk</th>
                                    <th class="px-6 py-3.5 font-bold">Kategori</th>
                                    <th class="px-6 py-3.5 font-bold text-center">Batas Min</th>
                                    <th class="px-6 py-3.5 font-bold text-right">{{ $cfg['col4'] }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y tv-divider">
                                @forelse($cfg['items'] as $product)
                                    <tr class="tv-row transition-colors">
                                        <td class="px-6 py-3.5 font-semibold tv-text">{{ $product->name }}</td>
                                        <td class="px-6 py-3.5 tv-text-muted">{{ $product->category->name ?? '-' }}</td>
                                        <td class="px-6 py-3.5 text-center tv-text-muted tabular-nums">{{ $product->min_stock ?? 10 }}</td>
                                        <td class="px-6 py-3.5 text-right">
                                            <span class="px-2.5 py-1 rounded-lg border text-xs font-bold tabular-nums {{ $cfg['badgeClass'] }}">
                                                {{ $modalKey === 'HABIS' ? 'HABIS' : $product->formatted_stock }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="px-6 py-12 text-center tv-text-muted text-sm">Tidak ada item pada kategori ini.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <script>
        setTimeout(() => {
            if (window.tvData && window.tvData.activeModal === null) {
                window.location.reload();
            } else {
                setInterval(() => {
                    if (window.tvData && window.tvData.activeModal === null) window.location.reload();
                }, 5000);
            }
        }, 30000);

        document.addEventListener('DOMContentLoaded', () => {
            const containers = document.querySelectorAll('[data-tv-autoscroll]');
            containers.forEach(container => {
                let isScrollingDown = true;
                setInterval(() => {
                    if (container.scrollHeight > container.clientHeight && (!window.tvData || window.tvData.activeModal === null)) {
                        if (isScrollingDown) {
                            container.scrollTop += 1;
                            if (container.scrollTop + container.clientHeight >= container.scrollHeight) {
                                isScrollingDown = false;
                            }
                        } else {
                            container.scrollTop -= 1;
                            if (container.scrollTop <= 0) {
                                isScrollingDown = true;
                            }
                        }
                    }
                }, 50);
            });
        });
    </script>
</body>
</html>
