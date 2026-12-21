@props([
    'accent' => 'emerald',
    'topTitle' => '5 Produk Terlaris',
    'topSubtitle' => 'Kontribusi omzet per item pada periode terpilih',
    'peakTitle' => 'Jam Ramai (Peak Hours)',
    'peakSubtitle' => 'Distribusi aktivitas order sepanjang 24 jam',
    'retailLabel' => 'Eceran (Base)',
])

@php
    $isSky = $accent === 'sky';
    $barGradient = $isSky ? 'from-sky-600 to-sky-400 shadow-sm shadow-sky-600/20' : 'from-emerald-600 to-teal-400 shadow-sm shadow-emerald-500/25';
    $barSoftGradient = $isSky ? 'from-sky-500/85 to-sky-300' : 'from-emerald-500/80 to-emerald-300';
    $peakBadgeClass = $isSky ? 'bg-sky-50 text-sky-700 border-sky-200/80' : 'bg-emerald-50 text-emerald-700 border-emerald-200/80';
    $peakHourBarClass = $isSky ? 'from-sky-600 to-sky-400' : 'from-amber-500 to-orange-400';
    $peakHourSoftClass = $isSky ? 'bg-sky-400/85' : 'bg-amber-400/85';
    $shiftActiveClass = $isSky ? 'border-sky-200 bg-sky-50/70' : 'border-emerald-200 bg-emerald-50/70';
    $shiftBarClass = $isSky ? 'bg-sky-500' : 'bg-emerald-500';
    $topRankClass = $isSky ? 'bg-sky-100 text-sky-700' : 'bg-emerald-100 text-emerald-700';
    $ctaBtnClass = $isSky
        ? 'bg-sky-50 hover:bg-sky-100 text-sky-700 border-sky-200/80'
        : 'bg-emerald-50 hover:bg-emerald-100 text-emerald-700 border-emerald-200/80';
@endphp

<div class="grid grid-cols-1 lg:grid-cols-12 gap-5 relative">
    <!-- Loading Overlay -->
    <div x-show="isLoading"
         class="absolute inset-0 z-20 flex items-center justify-center bg-[#F6F8FB]/60 backdrop-blur-[2px] rounded-2xl"
         style="display: none;">
        <span class="px-3.5 py-2 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-700 shadow-sm">
            Memuat analitik...
        </span>
    </div>

    <!-- Bento 1: Tren Penjualan (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 flex flex-col justify-between">
        <div class="flex flex-wrap items-start justify-between gap-3 mb-1">
            <div>
                <div class="flex items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-900">Tren Penjualan (Omzet)</h3>
                    <span x-show="peakTrendLabel"
                          style="display: none;"
                          class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-md border text-[11px] font-semibold tabular-nums {{ $peakBadgeClass }}">
                        Puncak <span class="ml-1" x-text="peakTrendLabel"></span>
                    </span>
                </div>
                <div class="flex flex-wrap items-center gap-2.5 mt-1.5">
                    <span class="text-2xl font-extrabold text-slate-900 tabular-nums tracking-tight" x-text="formatRp(summary.revenue)"></span>
                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold tabular-nums" :class="badgeClass(summary.revenue_change)" x-text="badgeLabel(summary.revenue_change)"></span>
                    <span class="text-xs text-slate-400">vs periode lalu</span>
                </div>
            </div>

            <!-- View Switcher: Batang vs Kurva -->
            <div class="inline-flex items-center bg-[#F4F6F9] p-1 rounded-xl border border-slate-200/70 shrink-0" role="group" aria-label="Mode Grafik Tren">
                <button type="button"
                        @click="trendView = 'bars'"
                        :class="trendView === 'bars' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                        class="px-2.5 py-1 rounded-lg text-xs transition-all">
                    Batang
                </button>
                <button type="button"
                        @click="trendView = 'area'"
                        :class="trendView === 'area' ? 'bg-white text-slate-900 shadow-2xs font-semibold' : 'text-slate-500 hover:text-slate-800 font-medium'"
                        class="px-2.5 py-1 rounded-lg text-xs transition-all">
                    Kurva
                </button>
            </div>
        </div>

        <!-- Mode Batang: Framed Bento Capsule Slots -->
        <div x-show="trendView === 'bars'" class="flex-1 flex flex-col justify-end w-full overflow-x-auto pb-1">
            <div class="min-h-[256px] pt-14 flex flex-col justify-end" :class="trendData.labels.length > 14 ? 'min-w-[560px]' : 'w-full'">
                <div class="h-48 relative flex items-stretch gap-1.5 sm:gap-2.5">
                    <!-- Subtle Empty Overlay when zero sales -->
                    <div x-show="trendData.current.length > 0 && maxTrend === 0"
                         style="display: none;"
                         class="absolute inset-0 z-10 flex flex-col items-center justify-center gap-2 pointer-events-auto">
                        <div class="bg-white/95 backdrop-blur-xs border border-slate-200/80 rounded-2xl px-4 py-3 text-center shadow-xs">
                            <p class="text-xs font-semibold text-slate-700">Belum ada penjualan pada periode ini</p>
                            <a href="{{ route('pos.index') }}" class="mt-2 inline-flex items-center gap-1 px-3 py-1 rounded-lg border text-xs font-semibold transition-colors {{ $ctaBtnClass }}">
                                Buka Kasir &rarr;
                            </a>
                        </div>
                    </div>

                    <template x-for="(value, index) in trendData.current" :key="index">
                        <div class="flex-1 min-w-0 h-full flex flex-col justify-end items-center relative group">
                            <!-- Hover Tooltip (kept cleanly inside pt-14 headroom so overflow-x-auto never clips it) -->
                            <div class="hidden group-hover:flex flex-col items-center absolute bottom-full mb-2 bg-slate-900 text-white text-[11px] py-1.5 px-2.5 rounded-lg whitespace-nowrap z-30 pointer-events-none shadow-lg tabular-nums"
                                 :class="index === 0 ? 'left-0' : (index === trendData.current.length - 1 ? 'right-0' : 'left-1/2 -translate-x-1/2')">
                                <span class="font-bold text-slate-300 text-[10px]" x-text="trendData.labels[index]"></span>
                                <span class="font-extrabold text-white" x-text="formatRp(value)"></span>
                            </div>

                            <!-- Vertical Capsule Track -->
                            <div class="w-full h-full rounded-2xl bg-[#F4F6F9] border border-slate-200/50 p-1 flex flex-col justify-end items-center relative overflow-hidden">
                                <!-- Peak Floating Badge (fades gently when hovering the peak bar to avoid double badge stack) -->
                                <span x-show="isMaxTrend(value)"
                                      style="display: none;"
                                      class="hidden sm:inline-flex mb-1 px-1.5 py-0.5 rounded-md text-[10px] font-bold bg-slate-900 text-white whitespace-nowrap shadow-xs tabular-nums transition-opacity duration-150 group-hover:opacity-0"
                                      x-text="formatShortRp(value)"></span>

                                <!-- Bar Fill -->
                                <div x-show="maxTrend > 0 && Number(value) > 0"
                                     class="w-full rounded-xl bg-gradient-to-t transition-all duration-300 relative"
                                     :class="isMaxTrend(value) ? '{{ $barGradient }}' : '{{ $barSoftGradient }}'"
                                     :style="`height: ${getBarHeight(value)}%;`">
                                </div>

                                <!-- Zero Slot Floor Baseline -->
                                <div x-show="maxTrend === 0 || Number(value) === 0"
                                     class="w-full h-1.5 rounded-full bg-slate-200/80"></div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- X-Axis Labels -->
                <div class="flex items-center gap-1.5 sm:gap-2.5 mt-2.5">
                    <template x-for="(lbl, index) in trendData.labels" :key="index">
                        <span x-text="lbl"
                              class="flex-1 text-center text-[11px] truncate tabular-nums"
                              :class="isMaxTrend(trendData.current[index]) ? 'font-bold text-slate-900' : 'font-medium text-slate-500'"></span>
                    </template>
                </div>
            </div>
        </div>

        <!-- Mode Kurva: Smooth Area Spline Chart.js -->
        <div x-show="trendView === 'area'" style="display: none;" class="flex-1 relative min-h-[235px]">
            <canvas id="trendAreaChart"></canvas>
        </div>
    </div>

    <!-- Bento 2: 5 Produk / Menu Terlaris (5 cols) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 flex flex-col">
        <div class="flex items-start justify-between gap-2 mb-4">
            <div>
                <h3 class="text-sm font-bold text-slate-900">{{ $topTitle }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ $topSubtitle }}</p>
            </div>
            <span x-show="topProducts.length > 0"
                  style="display: none;"
                  class="px-2 py-0.5 rounded-md bg-[#F4F6F9] border border-slate-200/70 text-[11px] font-semibold text-slate-600 tabular-nums shrink-0"
                  x-text="topProducts.length + ' item'"></span>
        </div>

        <div class="flex-1 flex flex-col justify-center">
            <template x-if="topProducts.length === 0">
                <div class="py-10 px-4 text-center rounded-2xl border border-dashed border-slate-200 bg-[#F8FAFC]">
                    <p class="text-sm font-semibold text-slate-700">Belum ada produk terjual</p>
                    <p class="text-xs text-slate-500 mt-1">Data peringkat terlaris muncul otomatis setelah checkout.</p>
                </div>
            </template>

            <div x-show="topProducts.length > 0" class="space-y-3">
                <template x-for="(prod, idx) in topProducts" :key="prod.id || idx">
                    <div class="group">
                        <div class="flex items-center gap-3">
                            <!-- Thumbnail / Rank -->
                            <div class="w-10 h-10 rounded-xl bg-[#F4F6F9] border border-slate-200/70 overflow-hidden flex items-center justify-center shrink-0">
                                <template x-if="prod.photo_url">
                                    <img :src="prod.photo_url" :alt="prod.name" class="w-full h-full object-cover" loading="lazy">
                                </template>
                                <template x-if="!prod.photo_url">
                                    <span class="w-full h-full flex items-center justify-center text-xs font-extrabold {{ $topRankClass }}"
                                          x-text="'#' + (idx + 1)"></span>
                                </template>
                            </div>

                            <!-- Name + Progress -->
                            <div class="min-w-0 flex-1">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-[13px] font-bold text-slate-900 truncate" x-text="prod.name" :title="prod.name"></p>
                                    <span class="text-[13px] font-extrabold text-slate-900 tabular-nums shrink-0" x-text="formatRp(prod.total_revenue)"></span>
                                </div>

                                <div class="flex items-center gap-2 mt-1.5">
                                    <div class="flex-1 h-2 rounded-full bg-[#F1F5F9] overflow-hidden">
                                        <div class="h-full rounded-full bg-gradient-to-r transition-all duration-500"
                                             :class="idx === 0 ? '{{ $barGradient }}' : '{{ $barSoftGradient }}'"
                                             :style="`width: ${productBarWidth(prod.total_revenue)}%;`"></div>
                                    </div>
                                    <span class="text-[11px] font-semibold text-slate-500 tabular-nums whitespace-nowrap shrink-0">
                                        <span x-text="formatNumber(prod.total_qty)"></span>x &middot; <span x-text="productShare(prod.total_revenue)"></span>%
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

    <!-- Bento 3: Jam Ramai / Sibuk 24 Jam + Shift Summary (7 cols) -->
    <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 flex flex-col justify-between">
        <div class="flex flex-wrap items-start justify-between gap-2 mb-1">
            <div>
                <h3 class="text-sm font-bold text-slate-900">{{ $peakTitle }}</h3>
                <p class="text-xs text-slate-500 mt-0.5">{{ $peakSubtitle }}</p>
            </div>
            <div class="flex items-center gap-2 shrink-0">
                <span x-show="peakHourStats.total > 0"
                      style="display: none;"
                      class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg border text-xs font-semibold tabular-nums {{ $peakBadgeClass }}">
                    <span>Puncak:</span>
                    <strong x-text="peakHourStats.peakLabel"></strong>
                    <span x-text="'(' + peakHourStats.peakCount + ' trx)'"></span>
                </span>
                <span x-show="peakHourStats.total === 0"
                      style="display: none;"
                      class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-500 text-xs font-medium">
                    Belum ada transaksi
                </span>
            </div>
        </div>

        <!-- 24 Hourly Capsule Tracks -->
        <div class="space-y-2 pt-9">
            <div class="h-32 grid gap-1 sm:gap-1.5 items-stretch" style="grid-template-columns: repeat(24, minmax(0, 1fr));">
                <template x-for="(count, hour) in peakHourStats.values" :key="hour">
                    <div class="h-full rounded-lg bg-[#F4F6F9] border border-slate-200/40 p-0.5 flex flex-col justify-end relative group">
                        <div x-show="count > 0"
                             class="w-full rounded-md transition-all duration-300"
                             :class="count === peakHourStats.max ? 'bg-gradient-to-t {{ $peakHourBarClass }}' : '{{ $peakHourSoftClass }}'"
                             :style="`height: ${hourBarHeight(count)}%;`"></div>
                        <div x-show="count === 0"
                             class="w-full h-1 rounded-full bg-slate-200/70"></div>

                        <div class="hidden group-hover:flex flex-col items-center absolute bottom-full mb-2 bg-slate-900 text-white text-[10.5px] py-1 px-2 rounded-md whitespace-nowrap z-30 pointer-events-none shadow-md tabular-nums"
                             :class="hour <= 1 ? 'left-0' : (hour >= 22 ? 'right-0' : 'left-1/2 -translate-x-1/2')">
                            <span x-text="String(hour).padStart(2, '0') + ':00 — ' + count + ' trx'"></span>
                        </div>
                    </div>
                </template>
            </div>

            <!-- Unrotated Clean Hour Anchors -->
            <div class="flex justify-between text-[11px] font-medium text-slate-400 tabular-nums px-0.5">
                <span>00:00</span>
                <span>04:00</span>
                <span>08:00</span>
                <span>12:00</span>
                <span>16:00</span>
                <span>20:00</span>
                <span>23:00</span>
            </div>
        </div>

        <!-- 4 Shift Buckets -->
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5 mt-4 pt-4 border-t border-slate-100">
            <template x-for="shift in shiftBuckets" :key="shift.key">
                <div class="rounded-xl border px-3 py-2.5 transition-colors"
                     :class="shift.isPeak ? '{{ $shiftActiveClass }}' : 'border-slate-200/70 bg-[#F8FAFC]'">
                    <div class="flex items-center justify-between gap-1">
                        <span class="text-xs font-bold text-slate-800" x-text="shift.label"></span>
                        <span class="text-[10px] font-medium text-slate-500 tabular-nums" x-text="shift.range"></span>
                    </div>
                    <div class="flex items-baseline justify-between gap-1 mt-1.5">
                        <span class="text-sm font-extrabold text-slate-900 tabular-nums" x-text="shift.count + ' trx'"></span>
                        <span class="text-[11px] font-semibold text-slate-500 tabular-nums" x-text="shift.percent + '%'"></span>
                    </div>
                    <div class="h-1.5 w-full rounded-full bg-white/80 overflow-hidden mt-1.5 border border-slate-200/50">
                        <div class="h-full rounded-full transition-all duration-500"
                             :class="shift.isPeak ? '{{ $shiftBarClass }}' : 'bg-slate-300'"
                             :style="`width: ${shift.percent}%;`"></div>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- Bento 4: Komposisi Pembayaran & Satuan (5 cols) -->
    <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 p-5 sm:p-6 flex flex-col justify-between gap-5">
        <!-- Metode Pembayaran -->
        <div>
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Metode Pembayaran</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Proporsi nilai transaksi selesai</p>
                </div>
                <span class="text-xs font-extrabold text-slate-900 tabular-nums bg-[#F4F6F9] px-2.5 py-1 rounded-lg border border-slate-200/70"
                      x-text="formatRp(paymentBreakdown.total)"></span>
            </div>

            <template x-if="paymentBreakdown.items.length === 0">
                <div class="py-5 px-4 text-center rounded-xl border border-dashed border-slate-200 bg-[#F8FAFC] text-xs text-slate-500">
                    Belum ada transaksi pada periode ini
                </div>
            </template>

            <div x-show="paymentBreakdown.items.length > 0" class="space-y-3">
                <!-- Segmented Capsule Bar -->
                <div class="h-3.5 w-full rounded-full bg-[#F1F5F9] p-0.5 flex gap-1 overflow-hidden">
                    <template x-for="item in paymentBreakdown.items" :key="item.key">
                        <div class="h-full rounded-full transition-all duration-500"
                             :class="item.colorClass"
                             :style="`width: ${Math.max(item.percent, 4)}%;`"
                             :title="item.label + ': ' + formatRp(item.amount)"></div>
                    </template>
                </div>

                <!-- Breakdown List -->
                <div class="space-y-2">
                    <template x-for="item in paymentBreakdown.items" :key="item.key">
                        <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-xl bg-[#F8FAFC] border border-slate-100">
                            <div class="flex items-center gap-2 min-w-0">
                                <span class="w-2.5 h-2.5 rounded-full shrink-0" :class="item.dotClass"></span>
                                <span class="text-xs font-bold text-slate-800 truncate" x-text="item.label"></span>
                                <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-600 tabular-nums"
                                      x-text="item.percent + '%'"></span>
                            </div>
                            <span class="text-xs font-extrabold text-slate-900 tabular-nums shrink-0" x-text="formatRp(item.amount)"></span>
                        </div>
                    </template>
                </div>
            </div>
        </div>

        <div class="border-t border-slate-100"></div>

        <!-- Komposisi Tipe Order (F&B: Dine-In / Takeaway / Delivery) -->
        <div>
            <div class="flex items-center justify-between gap-2 mb-3">
                <div>
                    <h3 class="text-sm font-bold text-slate-900">Komposisi Tipe Order</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Perbandingan Dine-In, Takeaway &amp; Delivery</p>
                </div>
                <span class="text-xs font-bold text-slate-600 tabular-nums bg-[#F4F6F9] px-2.5 py-1 rounded-lg border border-slate-200/70"
                      x-text="orderTypeBreakdown.totalCount + ' order'"></span>
            </div>

            <div class="space-y-2.5">
                <template x-for="orderItem in orderTypeBreakdown.items" :key="orderItem.key">
                    <div class="rounded-xl bg-[#F8FAFC] border border-slate-100 p-3">
                        <div class="flex items-center justify-between gap-2 text-xs mb-1.5">
                            <div class="flex items-center gap-2">
                                <span class="font-bold text-slate-800" x-text="orderItem.label"></span>
                                <span class="px-1.5 py-0.5 rounded bg-white border border-slate-200 text-[10px] font-bold text-slate-600 tabular-nums"
                                      x-text="orderItem.count + 'x'"></span>
                            </div>
                            <span class="font-extrabold text-slate-900 tabular-nums" x-text="formatRp(orderItem.amount)"></span>
                        </div>
                        <div class="h-5 w-full rounded-lg bg-white border border-slate-200/70 p-0.5 overflow-hidden flex items-center relative">
                            <div x-show="orderItem.percent > 0"
                                 class="h-full rounded-md bg-gradient-to-r transition-all duration-500 flex items-center justify-end pr-2"
                                 :class="orderItem.barClass"
                                 :style="`width: ${Math.max(orderItem.percent, 12)}%;`">
                                <span class="text-[10px] font-bold text-white tabular-nums" x-text="orderItem.percent + '%'"></span>
                            </div>
                            <span x-show="orderItem.percent === 0" class="text-[10px] font-semibold text-slate-400 pl-2 tabular-nums">0%</span>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>
