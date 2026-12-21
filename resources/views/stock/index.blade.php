@extends('layouts.app')

@section('title', 'Manajemen Stok')

@section('content')
<div x-data="tableAjax('{{ addslashes(request('search')) }}', '{{ addslashes(request('status')) }}')">
    <div class="space-y-6" x-data="{ 
        isAdjustModalOpen: {{ $errors->any() ? 'true' : 'false' }}, 
        selectedStockId: '{{ old('stock_id') }}', 
        selectedProductName: '{{ old('product_name') }}', 
        currentQty: {{ old('current_qty', 0) }},
        currentMinStock: {{ old('min_stock', 10) }},
        adjustType: 'none',
        isSubmitting: false,
        isMultiUnit: false,
        baseUnitName: 'Ecer',
        altUnitName: 'Grosir',
        adjustmentUnit: 'base',
        
        isHistoryModalOpen: false,
        historyData: [],
        isLoadingHistory: false,
        historyProductName: '',
        hasHistoryError: false,
        historyFilter: 'all',
        
        get groupedHistory() {
            let filtered = this.historyData.filter(i => 
                this.historyFilter === 'all' || 
                (this.historyFilter === 'in' && i.change.startsWith('+')) || 
                (this.historyFilter === 'out' && i.change.startsWith('-'))
            );
            let groups = [];
            let currentGroup = null;
            filtered.forEach(item => {
                if (!currentGroup || currentGroup.date !== item.date_label) {
                    currentGroup = { date: item.date_label, items: [] };
                    groups.push(currentGroup);
                }
                currentGroup.items.push(item);
            });
            return groups;
        },
        
        openAdjustModal(stockId, productName, qty, minStock, isMultiUnit, baseUnit, altUnit) {
            this.selectedStockId = stockId;
            this.selectedProductName = productName;
            this.currentQty = qty;
            this.currentMinStock = minStock;
            this.isMultiUnit = isMultiUnit;
            this.baseUnitName = baseUnit;
            this.altUnitName = altUnit;
            this.adjustmentUnit = 'base';
            this.adjustType = 'none';
            this.isAdjustModalOpen = true;
            this.isSubmitting = false;
        },
        async openHistoryModal(stockId, productName) {
            this.historyProductName = productName;
            this.isHistoryModalOpen = true;
            this.isLoadingHistory = true;
            this.historyData = [];
            this.hasHistoryError = false;
            this.historyFilter = 'all';
            
            try {
                const response = await fetch(`/stock/${stockId}/history`);
                if (response.ok) {
                    this.historyData = await response.json();
                } else {
                    this.hasHistoryError = true;
                }
            } catch (e) {
                this.hasHistoryError = true;
            } finally {
                this.isLoadingHistory = false;
            }
        }
    }">
    
    <!-- Flash Messages dipusatkan di Toast/SweetAlert layouts/app.blade.php agar tidak ganda -->
    
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Stok</h1>
            <p class="text-sm text-slate-600 mt-1">Pantau pergerakan stok, riwayat mutasi, dan sesuaikan stok sistem.</p>
        </div>
    </div>

    <!-- Filter & Search -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
        <form @submit.prevent class="w-full flex flex-col md:flex-row md:items-center gap-3">
            <div class="relative w-full flex-1">
                <label for="stock-search" class="sr-only">Cari produk atau SKU</label>
                <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
                <input id="stock-search" type="text" x-model.debounce.500ms="searchQuery" class="bg-[#F8FAFC] border border-slate-200 text-slate-900 placeholder-slate-400 text-sm rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2.5" placeholder="Cari nama produk atau SKU...">
            </div>
            
            <!-- Status Filter -->
            <select x-model="statusFilter" class="bg-[#F8FAFC] border border-slate-200 text-slate-800 text-sm rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 w-full md:w-48 shrink-0 px-3 py-2.5 font-medium">
                <option value="">Semua Status Stok</option>
                <option value="aman">Stok Aman</option>
                <option value="menipis">Stok Menipis</option>
                <option value="habis">Stok Habis</option>
            </select>
            
            <select x-model="perPage" class="bg-[#F8FAFC] border border-slate-200 text-slate-800 text-sm rounded-xl focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 w-full md:w-40 shrink-0 px-3 py-2.5 font-medium">
                <option value="10">10 Baris</option>
                <option value="20">20 Baris</option>
                <option value="30">30 Baris</option>
                <option value="40">40 Baris</option>
                <option value="50">50 Baris</option>
                <option value="all">Semua (Maks 250)</option>
            </select>
        </form>
    </div>

    <!-- Data Table Stok -->
    <div id="table-container" class="relative" @click="handlePaginationClick($event)">
        <!-- Loading overlay -->
        <div x-show="isTableLoading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/60 backdrop-blur-xs rounded-2xl" style="display: none;">
            <svg class="w-8 h-8 text-emerald-500 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
            </svg>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600">
                    <thead class="text-[11px] text-slate-500 uppercase tracking-wider bg-[#F8FAFC] border-b border-slate-200/80">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 font-semibold">Produk</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold text-center">Stok Sistem</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold text-center">Update Terakhir</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold text-right">Penyesuaian</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($stocks as $stock)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-3.5">
                                <p class="font-bold text-slate-900">{{ $stock->product?->name ?? 'Produk Dihapus' }}</p>
                                <p class="text-xs text-slate-500 mt-0.5">SKU: {{ $stock->product?->sku ?? '-' }} &bull; Batas Min: <strong class="text-slate-700 tabular-nums">{{ $stock->product?->min_stock ?? 10 }}</strong></p>
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                @if($stock->qty > 10)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold tabular-nums bg-green-50 text-green-700 border border-green-200">
                                        {{ tap($stock->product)->setAttribute('total_stock', $stock->qty)->formatted_stock ?? ($stock->qty . ' ' . ($stock->product?->unit?->name ?? 'Pcs')) }}
                                    </span>
                                @elseif($stock->qty > 0)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold tabular-nums bg-amber-50 text-amber-800 border border-amber-200">
                                        {{ tap($stock->product)->setAttribute('total_stock', $stock->qty)->formatted_stock ?? ($stock->qty . ' ' . ($stock->product?->unit?->name ?? 'Pcs')) }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 text-red-700 border border-red-200">
                                        Habis
                                    </span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-center text-xs text-slate-500 font-medium tabular-nums">
                                {{ $stock->updated_at->format('d M Y, H:i') }}
                            </td>
                            <td class="px-6 py-3.5 text-right flex items-center justify-end gap-2">
                                <button type="button" @click="openHistoryModal('{{ $stock->id }}', '{{ addslashes($stock->product?->name ?? 'Produk Dihapus') }}')" 
                                        class="p-2 bg-white hover:bg-slate-50 text-slate-600 rounded-xl transition-colors border border-slate-200" title="Riwayat Stok" aria-label="Riwayat Stok">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                                </button>
                                <button type="button" @click="openAdjustModal(
                                    '{{ $stock->id }}', 
                                    '{{ addslashes($stock->product?->name ?? 'Produk Dihapus') }}', 
                                    {{ $stock->qty }}, 
                                    {{ $stock->product?->min_stock ?? 10 }},
                                    {{ $stock->product?->is_multi_unit ? 'true' : 'false' }},
                                    '{{ addslashes($stock->product?->unit?->abbreviation ?? 'Ecer') }}',
                                    '{{ addslashes($stock->product?->altUnit?->name ?? 'Grosir') }}'
                                )" 
                                        class="px-3 py-1.5 bg-white hover:bg-slate-50 text-slate-700 rounded-xl text-xs font-semibold transition-colors border border-slate-200">
                                    Sesuaikan Stok
                                </button>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center">
                                <p class="text-slate-500 text-sm">Tidak ada data stok yang ditemukan.</p>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            @if($stocks->hasPages())
                <div class="p-4 border-t border-slate-200">
                    {{ $stocks->links() }}
                </div>
            @endif
        </div>
    </div>

    <!-- Modal Penyesuaian Stok -->
    <div x-show="isAdjustModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.away="isAdjustModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800">Sesuaikan Stok</h3>
                <button @click="isAdjustModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>

            <form action="{{ route('stock.adjust') }}" method="POST" class="px-6 py-4" @submit="isSubmitting = true">
                @csrf
                <input type="hidden" name="stock_id" x-bind:value="selectedStockId">
                
                <div class="space-y-5">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Produk</label>
                        <input type="text" readonly x-bind:value="selectedProductName" class="block w-full px-3 py-2 border border-slate-200 bg-slate-100 rounded-lg text-slate-600 sm:text-sm">
                        <p class="mt-1 text-xs text-slate-500">Stok saat ini: <span class="font-bold text-slate-800" x-text="currentQty"></span></p>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Parameter Batas Stok (Menipis)</label>
                        <input type="number" name="min_stock" x-model="currentMinStock" min="0" required class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                        <p class="mt-1 text-xs text-slate-500">Jika sisa stok menyentuh angka ini, indikator TV berubah Kuning (Menipis).</p>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Tindakan Fisik Stok</label>
                        <select name="type" x-model="adjustType" required class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                            <option value="none">Hanya Ubah Parameter Batas Stok (Tetap)</option>
                            <option value="add">Tambah Stok (Barang Masuk)</option>
                            <option value="subtract">Kurangi Stok (Barang Keluar / Rusak)</option>
                        </select>
                    </div>

                    <div x-show="adjustType !== 'none'">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Jumlah Perubahan Stok</label>
                        <div class="flex gap-2">
                            <input type="number" name="amount" min="1" x-bind:required="adjustType !== 'none'" class="block flex-1 px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                            
                            <!-- Unit Selector if Multi Unit -->
                            <select x-show="isMultiUnit" name="adjustment_unit" x-model="adjustmentUnit" class="block w-1/3 px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm bg-slate-50">
                                <option value="base" x-text="baseUnitName"></option>
                                <option value="alt" x-text="altUnitName"></option>
                            </select>
                            
                            <!-- Static Unit if Not Multi Unit -->
                            <div x-show="!isMultiUnit" class="flex items-center px-4 border border-slate-200 bg-slate-100 rounded-lg text-slate-500 sm:text-sm">
                                <span x-text="baseUnitName"></span>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Keterangan (Opsional)</label>
                        <input type="text" name="notes" placeholder="Misal: Barang retur, expired..." class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                    </div>
                </div>

                <div class="mt-8 pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" @click="isAdjustModalOpen = false" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors text-sm font-medium">
                        Batal
                    </button>
                    <button type="submit" :disabled="isSubmitting" class="px-4 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors shadow-sm text-sm font-medium shadow-emerald-500/20 disabled:opacity-70 disabled:cursor-not-allowed">
                        <span x-show="!isSubmitting">Simpan Stok</span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    <!-- History Modal -->
    <div x-show="isHistoryModalOpen" class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-6" style="display: none;" x-cloak>
        <!-- Backdrop -->
        <div x-show="isHistoryModalOpen" 
             x-transition:enter="transition ease-out duration-300"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="absolute inset-0 bg-slate-900/40" style="backdrop-filter: blur(4px);"
             @click="isHistoryModalOpen = false"></div>

        <!-- Modal Panel -->
        <div x-show="isHistoryModalOpen"
             x-transition:enter="transition ease-out duration-300 delay-75"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-200"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             class="bg-white w-full rounded-2xl shadow-2xl flex flex-col overflow-hidden relative" style="max-width: 42rem; max-height: 85vh;">
            
            <!-- Header (sticky) -->
            <div class="sticky top-0 bg-white border-b border-slate-200 px-5 sm:px-6 py-4 flex items-start justify-between z-10 shrink-0">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-slate-900">Kartu Riwayat Stok</h2>
                    <p class="text-xs sm:text-sm text-slate-500 mt-0.5" x-text="historyProductName + ' &middot; Penyesuaian manual, penjualan POS &amp; opname (50 terakhir)'"></p>
                </div>
                <button @click="isHistoryModalOpen = false" class="text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-lg p-1.5 -mr-1.5 -mt-1 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <!-- Filter chips -->
            <div class="px-5 sm:px-6 pt-3 pb-3 flex gap-2 border-b border-slate-100 shrink-0">
                <button @click="historyFilter = 'all'" :class="historyFilter === 'all' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="text-xs font-medium px-4 py-1.5 rounded-full transition">Semua</button>
                <button @click="historyFilter = 'in'" :class="historyFilter === 'in' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="text-xs font-medium px-4 py-1.5 rounded-full transition">Masuk</button>
                <button @click="historyFilter = 'out'" :class="historyFilter === 'out' ? 'bg-slate-900 text-white' : 'bg-slate-100 text-slate-600 hover:bg-slate-200'" class="text-xs font-medium px-4 py-1.5 rounded-full transition">Keluar</button>
            </div>

            <!-- Scrollable Body -->
            <div class="overflow-y-auto px-5 sm:px-6 py-4 space-y-6 flex-1 bg-white">
                <!-- Loading State -->
                <div x-show="isLoadingHistory" class="flex flex-col items-center justify-center py-12">
                    <svg class="w-8 h-8 text-blue-500 animate-spin mb-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>
                    <p class="text-sm font-medium text-slate-500">Memuat riwayat...</p>
                </div>

                <!-- Empty State -->
                <div x-show="!isLoadingHistory && !hasHistoryError && groupedHistory.length === 0" class="text-center py-12" style="display: none;">
                    <div class="w-16 h-16 bg-slate-100 rounded-full flex items-center justify-center mx-auto mb-3">
                        <svg class="w-8 h-8 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M20 12H4M8 16l-4-4 4-4" /></svg>
                    </div>
                    <h3 class="text-base font-bold text-slate-700">Belum Ada Riwayat</h3>
                    <p class="text-sm text-slate-500 mt-1">Stok produk ini belum pernah mengalami penyesuaian.</p>
                </div>

                <!-- Error State -->
                <div x-show="!isLoadingHistory && hasHistoryError" class="text-center py-12" style="display: none;">
                    <div class="w-16 h-16 bg-red-50 rounded-full flex items-center justify-center mx-auto mb-3 border border-red-100">
                        <svg class="w-8 h-8 text-red-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" /></svg>
                    </div>
                    <h3 class="text-base font-bold text-red-700">Gagal Memuat Riwayat</h3>
                    <p class="text-sm text-red-500 mt-1">Terjadi kesalahan pada server atau Anda tidak memiliki akses.</p>
                    <button @click="openHistoryModal(selectedStockId, historyProductName)" class="mt-4 px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-lg text-sm font-medium transition-colors">
                        Coba Lagi
                    </button>
                </div>

                <!-- Timeline grouped by date -->
                <template x-show="!isLoadingHistory && !hasHistoryError && groupedHistory.length > 0" x-for="(group, gIndex) in groupedHistory" :key="gIndex">
                    <div>
                        <!-- Date Header -->
                        <div class="sticky top-0 bg-white/95 backdrop-blur-sm font-semibold uppercase tracking-wide text-slate-400 py-1.5 -mx-1 px-1" style="font-size: 11px; z-index: 5;" x-text="group.date"></div>

                        <div class="relative mt-2">
                            <!-- connecting line -->
                            <div class="absolute" style="top: 8px; bottom: 8px; width: 2px; left: 15px; background-color: #e2e8f0;"></div>

                            <!-- Entries -->
                            <template x-for="(item, iIndex) in group.items" :key="iIndex">
                                <div class="relative pl-9 py-2.5">
                                    <span class="absolute w-2.5 h-2.5 rounded-full ring-4 ring-white"
                                          style="left: 11px; top: 14px;"
                                          :class="item.change.startsWith('+') ? 'bg-emerald-500' : 'bg-red-500'"></span>
                                    
                                    <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-1">
                                        <div class="min-w-0">
                                            <div class="flex items-center gap-1.5">
                                                <!-- Icon IN -->
                                                <svg x-show="item.change.startsWith('+')" class="w-3.5 h-3.5 text-emerald-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="19" x2="12" y2="5"/><polyline points="5 12 12 5 19 12"/></svg>
                                                <!-- Icon OUT -->
                                                <svg x-show="item.change.startsWith('-')" class="w-3.5 h-3.5 text-red-600 shrink-0" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><line x1="12" y1="5" x2="12" y2="19"/><polyline points="19 12 12 19 5 12"/></svg>
                                                
                                                <span class="text-sm font-semibold text-slate-900" x-text="item.change.replace('-', '−')"></span>
                                                <span x-show="item.source_label" class="text-[10px] font-bold uppercase px-1.5 py-0.5 rounded bg-slate-100 text-slate-600" x-text="item.source_label"></span>
                                            </div>
                                            <p class="text-sm text-slate-500 mt-0.5" x-text="item.reason || 'Penyesuaian Manual'"></p>
                                            <div class="flex items-center gap-2 mt-1.5">
                                                <span class="text-xs text-slate-500 font-medium" x-text="'by ' + item.user"></span>
                                                <span x-show="item.balance_after !== undefined" class="text-xs text-slate-400" x-text="'• Sisa: ' + item.balance_after"></span>
                                            </div>
                                        </div>
                                        <span class="text-xs text-slate-400 shrink-0 sm:text-right sm:pl-3" style="font-variant-numeric: tabular-nums;" x-text="item.time_label"></span>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>

</div>
</div>
@endsection
