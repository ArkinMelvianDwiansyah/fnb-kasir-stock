@extends('layouts.pos')

@section('content')
@php
    $categoryNames = $categories->pluck('name', 'id');
@endphp
<div class="flex-1 flex w-full h-full overflow-hidden relative"
     x-data="posSystem({ defaultOrderType: 'dine_in', defaultPerPage: '12' })"
     x-init="categoryMap = @js($categoryNames)">

    <!-- Center Menu Workspace -->
    <div class="flex-1 min-w-0 flex flex-col h-full bg-[#F6F8FB] overflow-hidden">

        <!-- Top Bar -->
        <header class="h-16 bg-white border-b border-slate-200/80 px-4 sm:px-6 flex items-center justify-between gap-2.5 shrink-0">
            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <button type="button"
                        @click="posNavOpen = true"
                        class="inline-flex items-center justify-center w-10 h-10 -ml-1 rounded-xl border border-slate-200 bg-white text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors shrink-0"
                        title="Buka Menu Navigasi"
                        aria-label="Buka Navigasi">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                </button>
                <div class="flex items-center gap-2 min-w-0">
                    <h1 class="text-base sm:text-lg font-bold text-slate-900 whitespace-nowrap">Order</h1>
                    @if(isset($globalStore) && $globalStore->name)
                        <span class="hidden xl:inline-block text-xs font-medium text-slate-400 truncate max-w-[160px]">&middot; {{ $globalStore->name }}</span>
                    @endif
                </div>
                @hasrole('Owner|Admin Toko')
                    <a href="{{ route('dashboard') }}"
                       class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#F4F6F9] hover:bg-slate-200/70 text-xs font-semibold text-slate-700 transition-colors shrink-0"
                       title="Kembali ke Overview">
                        <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                        <span>Overview</span>
                    </a>
                @endhasrole
            </div>

            <div class="flex items-center gap-2 min-w-0">
                <!-- Denah Meja Trigger -->
                <button type="button"
                        @click="tableModalOpen = true; refreshFloorAndBills()"
                        class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 h-10 rounded-xl border text-xs font-semibold transition-colors shrink-0"
                        :class="diningTableId ? 'bg-sky-50 border-sky-300 text-sky-700' : 'bg-[#F4F6F9] border-slate-200 text-slate-700 hover:bg-slate-100'"
                        title="Buka Denah Meja">
                    <svg class="w-4 h-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="6" rx="2"/><path d="M5 10v10"/><path d="M19 10v10"/><path d="M9 14h6"/></svg>
                    <span class="hidden sm:inline" x-text="tableNumber ? ('Meja ' + tableNumber) : 'Meja'"></span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10.5px] font-bold tabular-nums bg-white border border-slate-200/80 text-slate-700"
                          x-text="occupiedTablesCount + '/' + diningTables.length"></span>
                </button>

                <!-- Open Bills Drawer Trigger -->
                <button type="button"
                        @click="openBillsModalOpen = true; refreshFloorAndBills()"
                        class="inline-flex items-center gap-1.5 px-2.5 sm:px-3 h-10 rounded-xl border text-xs font-semibold transition-colors shrink-0"
                        :class="openBills.length > 0 ? 'bg-sky-50 border-sky-300 text-sky-700 hover:bg-sky-100' : 'bg-[#F4F6F9] border-slate-200 text-slate-700 hover:bg-slate-100'"
                        title="Daftar Open Bill Aktif">
                    <svg class="w-4 h-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/></svg>
                    <span class="hidden sm:inline">Open Bill</span>
                    <span class="px-1.5 py-0.5 rounded-md text-[10.5px] font-bold tabular-nums"
                          :class="openBills.length > 0 ? 'bg-sky-600 text-white' : 'bg-white border border-slate-200 text-slate-600'"
                          x-text="openBills.length"></span>
                </button>

                <!-- Search (Desktop/Tablet) -->
                <div class="relative hidden sm:block sm:w-48 xl:w-60">
                    <label for="pos-menu-search" class="sr-only">Cari menu, SKU, atau scan barcode</label>
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
                    </div>
                    <input id="pos-menu-search"
                           type="text"
                           x-model="searchQuery"
                           @keydown.enter.prevent="handleBarcodeEnter()"
                           class="w-full pl-9 pr-3 py-2 text-sm bg-[#F4F6F9] border border-slate-200 rounded-xl text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors"
                           placeholder="Cari menu...">
                </div>

                <button type="button"
                        @click="refreshProducts(false)"
                        class="inline-flex items-center justify-center w-10 h-10 rounded-xl bg-[#F4F6F9] hover:bg-slate-200/70 border border-slate-200 text-slate-600 hover:text-slate-900 transition-colors shrink-0"
                        title="Refresh Stok & Status Meja"
                        aria-label="Refresh Stok Menu">
                    <svg :class="isRefreshing ? 'animate-spin text-sky-600' : ''" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                </button>
            </div>
        </header>

        <!-- Category Tabs (+ Mobile Search) -->
        <div class="bg-white border-b border-slate-200/80 px-4 sm:px-6 py-2.5 sm:py-3 shrink-0 space-y-2.5 sm:space-y-0">
            <div class="relative sm:hidden">
                <label for="pos-menu-search-mobile" class="sr-only">Cari menu</label>
                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
                </div>
                <input id="pos-menu-search-mobile"
                       type="text"
                       x-model="searchQuery"
                       @keydown.enter.prevent="handleBarcodeEnter()"
                       class="w-full pl-9 pr-3 py-2 text-sm bg-[#F4F6F9] border border-slate-200 rounded-xl text-slate-900 placeholder-slate-500 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500 transition-colors"
                       placeholder="Cari menu, SKU, atau barcode...">
            </div>

            <div class="flex items-center gap-2 overflow-x-auto scrollbar-hide pb-0.5">
                <button type="button"
                        @click="selectedCategory = 'all'"
                        :class="selectedCategory === 'all' ? 'bg-sky-50 text-sky-700 border-sky-300 font-semibold shadow-2xs' : 'bg-[#F4F6F9] text-slate-600 border-slate-200 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border text-sm whitespace-nowrap transition-colors shrink-0">
                    <svg class="w-4 h-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect width="7" height="7" x="3" y="3" rx="1"/><rect width="7" height="7" x="14" y="3" rx="1"/><rect width="7" height="7" x="14" y="14" rx="1"/><rect width="7" height="7" x="3" y="14" rx="1"/></svg>
                    <span>Semua</span>
                </button>

                @foreach($categories as $category)
                <button type="button"
                        @click="selectedCategory = '{{ $category->id }}'"
                        :class="selectedCategory === '{{ $category->id }}' ? 'bg-sky-50 text-sky-700 border-sky-300 font-semibold shadow-2xs' : 'bg-[#F4F6F9] text-slate-600 border-slate-200 hover:bg-slate-100 hover:text-slate-900 font-medium'"
                        class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg border text-sm whitespace-nowrap transition-colors shrink-0">
                    <x-category-icon :icon="$category->icon" class="w-4 h-4 shrink-0" />
                    <span>{{ $category->name }}</span>
                </button>
                @endforeach
            </div>
        </div>

        <!-- Product Grid -->
        <div class="flex-1 overflow-y-auto px-5 sm:px-6 py-4">
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-3.5 pb-24 lg:pb-4">
                <template x-for="product in paginatedProducts" :key="product.id">
                    <article class="bg-white rounded-2xl border p-4 flex flex-col transition-all relative group"
                             :class="product.stock == 0 ? 'border-slate-200/70 opacity-75' : (getProductCartQty(product.id) > 0 ? 'border-sky-300 shadow-sm' : 'border-slate-200/80 hover:border-sky-300 hover:shadow-md')">

                        <!-- Top Card Header: Category & Stock -->
                        <div class="flex items-center justify-between gap-2 mb-2">
                            <span class="text-xs font-medium text-slate-500 truncate"
                                  x-text="(typeof categoryMap !== 'undefined' && categoryMap[product.category_id]) ? categoryMap[product.category_id] : 'Menu'"></span>

                            <div class="flex items-center gap-1.5 shrink-0">
                                <span x-show="getProductCartQty(product.id) > 0"
                                      style="display: none;"
                                      class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-600 text-white tabular-nums"
                                      x-text="getProductCartQty(product.id) + 'x'"></span>

                                <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold tabular-nums border"
                                      :class="product.stock == 0
                                          ? 'bg-red-50 text-red-700 border-red-200'
                                          : (product.stock <= product.min_stock
                                              ? 'bg-amber-50 text-amber-800 border-amber-200'
                                              : 'bg-slate-50 text-slate-600 border-slate-200')"
                                      x-text="product.stock == 0 ? 'Habis' : product.stock_formatted"></span>
                            </div>
                        </div>

                        <!-- Center Photo Stage -->
                        <button type="button"
                                :disabled="product.stock == 0"
                                @click="handleProductClick(product)"
                                :class="product.stock > 0 ? 'cursor-pointer' : 'cursor-default'"
                                class="h-36 w-full rounded-xl bg-white flex items-center justify-center overflow-hidden my-1 focus-visible:outline-2 focus-visible:outline-sky-600 relative">
                            <template x-if="product.photo_url">
                                <img :src="product.photo_url"
                                     :alt="product.name"
                                     loading="lazy"
                                     width="240"
                                     height="160"
                                     class="max-h-full max-w-full object-contain rounded-xl transition-transform duration-300"
                                     :class="product.stock > 0 ? 'group-hover:scale-105' : 'grayscale'">
                            </template>
                            <template x-if="!product.photo_url">
                                <div class="w-full h-full rounded-xl bg-[#F4F6F9] flex flex-col items-center justify-center text-slate-400 gap-1">
                                    <svg class="w-9 h-9" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                                    <span class="text-[11px] font-medium">Tanpa Foto</span>
                                </div>
                            </template>
                            <span x-show="product.modifier_groups && product.modifier_groups.length > 0"
                                  style="display: none;"
                                  class="absolute bottom-1.5 left-1.5 px-2 py-0.5 rounded-md text-[10px] font-bold bg-white/95 text-sky-700 border border-sky-200 shadow-2xs">
                                + Varian
                            </span>
                        </button>

                        <!-- Bottom Row -->
                        <div class="mt-auto pt-3 flex items-end justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h2 class="text-sm font-bold text-slate-900 leading-snug line-clamp-2 min-h-[38px]" x-text="product.name"></h2>
                                <p class="text-sm font-bold text-slate-700 tabular-nums mt-0.5" x-text="formatRupiah(product.price)"></p>
                            </div>

                            <button type="button"
                                    :disabled="product.stock == 0"
                                    @click="handleProductClick(product)"
                                    :aria-label="'Tambah ' + product.name"
                                    :class="product.stock == 0
                                        ? 'bg-slate-100 text-slate-400 border-slate-200 cursor-not-allowed'
                                        : 'bg-white text-slate-800 border-slate-200 hover:bg-sky-600 hover:border-sky-600 hover:text-white active:scale-95'"
                                    class="w-11 h-11 rounded-xl border flex items-center justify-center transition-all shrink-0 focus-visible:outline-2 focus-visible:outline-sky-600">
                                <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                            </button>
                        </div>
                    </article>
                </template>

                <!-- Empty State -->
                <div x-show="filteredProducts.length === 0" class="col-span-full bg-white rounded-2xl border border-slate-200 p-10 text-center" style="display: none;">
                    <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z"/></svg>
                    <p class="text-base font-bold text-slate-800">Menu tidak ditemukan</p>
                    <p class="text-sm text-slate-500 mt-1">Ubah kata kunci pencarian atau pilih kategori lain.</p>
                </div>
            </div>

            <!-- Pagination Controls -->
            <div x-show="filteredProducts.length > 0" class="mt-2 mb-20 lg:mb-0 flex flex-col sm:flex-row justify-between items-center gap-3 bg-white px-4 py-3 rounded-xl border border-slate-200/80">
                <div class="flex items-center gap-2 text-xs sm:text-sm text-slate-600">
                    <label for="pos-per-page">Tampil:</label>
                    <select id="pos-per-page" x-model="perPage" @change="currentPage = 1" class="bg-[#F4F6F9] border border-slate-200 rounded-lg text-slate-900 px-2.5 py-1.5 text-xs sm:text-sm font-medium focus:ring-2 focus:ring-sky-500">
                        <option value="12">12</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                        <option value="all">Semua</option>
                    </select>
                    <span>dari <strong class="text-slate-900 tabular-nums" x-text="filteredProducts.length"></strong> menu</span>
                </div>

                <div class="flex items-center gap-2" x-show="perPage !== 'all' && totalPages > 1">
                    <button type="button"
                            @click="if(currentPage > 1) currentPage--"
                            :disabled="currentPage === 1"
                            class="w-9 h-9 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                            aria-label="Halaman Sebelumnya">
                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                    </button>
                    <span class="text-xs sm:text-sm font-medium text-slate-600 tabular-nums px-1">
                        Hal <strong class="text-slate-900" x-text="currentPage"></strong> / <span x-text="totalPages"></span>
                    </span>
                    <button type="button"
                            @click="if(currentPage < totalPages) currentPage++"
                            :disabled="currentPage === totalPages"
                            class="w-9 h-9 inline-flex items-center justify-center rounded-lg border border-slate-200 bg-white text-slate-700 hover:bg-slate-50 disabled:opacity-40"
                            aria-label="Halaman Berikutnya">
                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="9 18 15 12 9 6"/></svg>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile Floating Order Bar -->
    <div class="lg:hidden fixed bottom-4 inset-x-4 z-30">
        <button type="button"
                @click="mobileCartOpen = true"
                class="w-full bg-sky-600 hover:bg-sky-700 text-white rounded-2xl px-4 py-3.5 shadow-lg shadow-sky-600/30 flex items-center justify-between gap-3">
            <div class="flex items-center gap-2.5">
                <span class="px-2.5 py-0.5 rounded-lg bg-white/20 text-xs font-bold tabular-nums" x-text="totalItemsCount + ' item'"></span>
                <span class="text-sm font-semibold" x-text="activeOpenBillNumber ? ('Bill ' + activeOpenBillNumber) : 'Lihat Detail Order'"></span>
            </div>
            <span class="text-base font-extrabold tabular-nums" x-text="formatRupiah(total)"></span>
        </button>
    </div>

    <!-- Mobile Drawer Backdrop -->
    <div x-show="mobileCartOpen"
         x-transition.opacity
         @click="mobileCartOpen = false"
         class="fixed inset-0 bg-slate-900/40 backdrop-blur-xs z-40 lg:hidden"
         style="display: none;"></div>

    <!-- Right Panel: Detail Order -->
    <aside :class="mobileCartOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 right-0 z-50 w-full sm:w-[390px] lg:static lg:w-[365px] xl:w-[395px] bg-white border-l border-slate-200/90 flex flex-col shrink-0 transition-transform duration-200 ease-out h-full">

        <!-- Header -->
        <div class="h-14 px-4 border-b border-slate-100 flex items-center justify-between gap-2 shrink-0">
            <div class="flex items-center gap-2 min-w-0">
                <h2 class="text-sm sm:text-base font-bold text-slate-900">Detail Order</h2>
                <span class="text-[11px] font-semibold text-slate-500 bg-slate-100 px-2 py-0.5 rounded-md tabular-nums">#Shift-{{ $activeShift->id }}</span>
            </div>
            <div class="flex items-center gap-1.5">
                <button type="button"
                        x-show="cart.length > 0"
                        @click="clearCart()"
                        style="display: none;"
                        class="px-2 py-1 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 transition-colors">
                    Kosongkan
                </button>
                <button type="button"
                        @click="mobileCartOpen = false"
                        class="lg:hidden inline-flex items-center justify-center w-9 h-9 rounded-lg text-slate-500 hover:bg-slate-100"
                        aria-label="Tutup Detail Order">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>
        </div>

        <!-- Active Open Bill Banner -->
        <div x-show="activeOpenBillId"
             style="display: none;"
             class="px-4 py-2 bg-sky-50 border-b border-sky-200/80 flex items-center justify-between gap-2 shrink-0">
            <div class="min-w-0">
                <p class="text-[11px] font-bold text-sky-800 truncate" x-text="'Open Bill Aktif · ' + activeOpenBillNumber"></p>
                <p class="text-[10.5px] text-sky-700/80 truncate">Tambah pesanan menyusul atau selesaikan pembayaran.</p>
            </div>
            <button type="button"
                    @click="startNewOrder()"
                    class="px-2.5 py-1 rounded-lg bg-white border border-sky-200 text-[11px] font-bold text-sky-700 hover:bg-sky-100 shrink-0">
                + Baru
            </button>
        </div>

        <!-- F&B Order Context: Dine-In / Takeaway / Delivery + Tamu / Meja -->
        <div class="px-4 py-2.5 border-b border-slate-100 space-y-2 shrink-0 bg-white">
            <div class="bg-[#F4F6F9] p-1 rounded-xl grid grid-cols-3 gap-1" role="group" aria-label="Tipe Order">
                <button type="button"
                        @click="setOrderType('dine_in')"
                        :class="orderType === 'dine_in' ? 'bg-white text-slate-900 shadow-xs border border-slate-200/80 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="py-1.5 rounded-lg text-xs transition-all">
                    Dine-In
                </button>
                <button type="button"
                        @click="setOrderType('takeaway')"
                        :class="orderType === 'takeaway' ? 'bg-white text-slate-900 shadow-xs border border-slate-200/80 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="py-1.5 rounded-lg text-xs transition-all">
                    Takeaway
                </button>
                <button type="button"
                        @click="setOrderType('delivery')"
                        :class="orderType === 'delivery' ? 'bg-white text-slate-900 shadow-xs border border-slate-200/80 font-semibold' : 'text-slate-600 hover:text-slate-900 font-medium'"
                        class="py-1.5 rounded-lg text-xs transition-all">
                    Delivery
                </button>
            </div>

            <div class="grid gap-2" :class="orderType === 'dine_in' ? 'grid-cols-3' : 'grid-cols-1'">
                <div :class="orderType === 'dine_in' ? 'col-span-2' : 'col-span-1'">
                    <label for="fnb-guest-name" class="block text-[11px] font-semibold text-slate-600 mb-0.5">Nama Tamu</label>
                    <input id="fnb-guest-name"
                           type="text"
                           x-model="guestName"
                           placeholder="Misal: Daffa / Umum"
                           class="w-full px-2.5 py-1.5 text-sm bg-white border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                </div>

                <div x-show="orderType === 'dine_in'">
                    <div class="flex items-center justify-between mb-0.5">
                        <label for="fnb-table-number" class="block text-[11px] font-semibold text-slate-600">No. Meja</label>
                        <button type="button" @click="tableModalOpen = true" class="text-[10.5px] font-bold text-sky-600 hover:underline">Pilih</button>
                    </div>
                    <input id="fnb-table-number"
                           type="text"
                           x-model="tableNumber"
                           @input="diningTableId = null"
                           placeholder="M-04"
                           class="w-full px-2.5 py-1.5 text-sm bg-white border border-slate-200 rounded-xl text-slate-900 placeholder-slate-400 focus:outline-none focus:ring-2 focus:ring-sky-500 focus:border-sky-500">
                </div>
            </div>

            @if($customers->count() > 0)
            <div>
                <label for="fnb-customer-member" class="block text-[11px] font-medium text-slate-500 mb-0.5">Pelanggan Terdaftar (Opsional)</label>
                <select id="fnb-customer-member"
                        x-model="customerId"
                        class="w-full px-2.5 py-1.5 text-xs bg-[#F4F6F9] border border-slate-200 rounded-lg text-slate-700 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                    <option value="">Pelanggan Umum (Non-Member)</option>
                    @foreach($customers as $customer)
                        <option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' — ' . $customer->phone : '' }}</option>
                    @endforeach
                </select>
            </div>
            @endif
        </div>

        <!-- Daftar Pesanan (Cart Items) -->
        <div class="flex-1 min-h-[160px] overflow-y-auto px-4 py-2.5 space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Daftar Pesanan</h3>
                <span class="text-xs font-semibold text-slate-600 tabular-nums" x-text="totalItemsCount + ' item'"></span>
            </div>

            <template x-if="cart.length === 0">
                <div class="py-8 text-center px-4 rounded-2xl border border-dashed border-slate-200 bg-[#F8FAFC]">
                    <svg class="w-9 h-9 mx-auto text-slate-300 mb-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <p class="text-sm font-semibold text-slate-700">Belum ada pesanan</p>
                    <p class="text-xs text-slate-500 mt-1">Ketuk kartu menu untuk menambah item atau buka Open Bill yang sedang berjalan.</p>
                </div>
            </template>

            <template x-for="(item, index) in cart" :key="item.cartId + '-' + index">
                <div class="p-2.5 rounded-xl border border-slate-200/80 bg-white space-y-1.5">
                    <div class="flex items-start gap-2.5">
                        <div class="w-11 h-11 rounded-xl bg-[#F4F6F9] border border-slate-100 overflow-hidden flex items-center justify-center shrink-0">
                            <template x-if="item.photo_url">
                                <img :src="item.photo_url" :alt="item.name" class="w-full h-full object-contain">
                            </template>
                            <template x-if="!item.photo_url">
                                <svg class="w-5 h-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14"/></svg>
                            </template>
                        </div>

                        <div class="min-w-0 flex-1">
                            <div class="flex items-start justify-between gap-2">
                                <h4 class="text-sm font-bold text-slate-900 leading-tight line-clamp-1" x-text="item.name"></h4>
                                <span class="text-sm font-bold text-slate-900 tabular-nums shrink-0" x-text="formatRupiah(item.price * item.quantity)"></span>
                            </div>

                            <!-- Chosen Modifiers Badge -->
                            <div x-show="item.modifiers_summary" style="display: none;" class="mt-0.5 flex items-center gap-1.5">
                                <button type="button"
                                        @click="editCartItemModifiers(index)"
                                        class="text-[11px] font-semibold text-sky-700 bg-sky-50 hover:bg-sky-100 border border-sky-200/80 px-1.5 py-0.5 rounded-md truncate max-w-full text-left">
                                    <span x-text="item.modifiers_summary"></span>
                                    <span x-show="Number(item.modifiers_total || 0) > 0" class="tabular-nums" x-text="' (+' + formatRupiah(item.modifiers_total) + ')'"></span>
                                </button>
                            </div>

                            <div class="flex items-center justify-between gap-2 mt-1">
                                <div class="flex items-center gap-1.5 min-w-0">
                                    <button type="button"
                                            @click="openNoteEditor(index)"
                                            class="inline-flex items-center gap-1 text-xs font-medium transition-colors text-left min-w-0"
                                            :class="item.notes ? 'text-amber-700 hover:text-amber-800 font-semibold' : 'text-slate-500 hover:text-slate-800'">
                                        <span class="truncate" x-text="item.notes ? item.notes : 'Catatan'"></span>
                                        <svg class="w-3 h-3 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                    </button>
                                    <span x-show="activeOpenBillId && Number(item.printed_qty || 0) > 0"
                                          style="display: none;"
                                          class="text-[10px] font-bold px-1.5 py-0.5 rounded bg-slate-100 text-slate-600 shrink-0"
                                          x-text="Number(item.quantity) > Number(item.printed_qty) ? ('+' + Number((Number(item.quantity) - Number(item.printed_qty)).toFixed(2)) + ' baru') : 'Dapur OK'"></span>
                                </div>

                                <!-- Qty Stepper -->
                                <div class="inline-flex items-center gap-1 bg-[#F4F6F9] rounded-lg p-0.5 border border-slate-200/80 shrink-0">
                                    <button type="button"
                                            @click="updateQuantity(index, -1)"
                                            class="w-7 h-7 rounded-md bg-white text-slate-700 hover:bg-slate-100 flex items-center justify-center text-sm font-bold border border-slate-200/60"
                                            aria-label="Kurangi jumlah">
                                        -
                                    </button>
                                    <input type="number"
                                           step="any"
                                           min="0.01"
                                           x-model="item.quantity"
                                           @change="validateQuantity(index)"
                                           class="w-10 text-center text-xs font-bold text-slate-900 bg-transparent border-none focus:outline-none tabular-nums p-0"
                                           aria-label="Jumlah item">
                                    <button type="button"
                                            @click="updateQuantity(index, 1)"
                                            class="w-7 h-7 rounded-md bg-white text-slate-700 hover:bg-sky-600 hover:text-white flex items-center justify-center text-sm font-bold border border-slate-200/60 transition-colors"
                                            aria-label="Tambah jumlah">
                                        +
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Inline Note Editor -->
                    <div x-show="editingNoteIndex === index"
                         x-effect="if (editingNoteIndex === index) $nextTick(() => $el.scrollIntoView({ behavior: 'smooth', block: 'nearest' }))"
                         x-transition
                         style="display: none;"
                         class="pt-2 border-t border-slate-100 space-y-2">
                        <div class="flex flex-wrap gap-1.5">
                            <template x-for="tag in quickNoteTags" :key="tag">
                                <button type="button"
                                        @click="toggleQuickNote(index, tag)"
                                        :class="hasQuickNote(index, tag) ? 'bg-sky-600 text-white border-sky-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100'"
                                        class="px-2 py-1 rounded-md text-[11px] font-medium border transition-colors"
                                        x-text="tag"></button>
                            </template>
                        </div>
                        <div class="flex items-center gap-2">
                            <input type="text"
                                   :value="item.notes"
                                   @input="updateCartItemNote(index, $event.target.value)"
                                   @keydown.enter.prevent="editingNoteIndex = null"
                                   maxlength="255"
                                   placeholder="Catatan khusus (misal: less ice, pedas sedang)..."
                                   class="flex-1 px-2.5 py-1.5 text-xs bg-slate-50 border border-slate-200 rounded-lg text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                            <button type="button"
                                    @click="editingNoteIndex = null"
                                    class="px-2.5 py-1.5 rounded-lg bg-sky-50 text-sky-700 text-xs font-semibold hover:bg-sky-100">
                                Selesai
                            </button>
                        </div>
                    </div>
                </div>
            </template>
        </div>

        <!-- Payment & Summary Footer -->
        <div class="border-t border-slate-200/80 bg-white px-4 py-3 space-y-2 shrink-0">
            <!-- Payment Method -->
            <div>
                <div class="flex items-center justify-between mb-1.5">
                    <span class="text-xs font-bold text-slate-700">Metode Pembayaran</span>
                    <div class="flex items-center gap-2 text-xs">
                        <button type="button" @click="showDiscount = !showDiscount" class="font-semibold text-sky-600 hover:text-sky-700">
                            <span x-text="showDiscount || calculatedDiscount > 0 ? 'Edit Diskon' : '+ Diskon'"></span>
                        </button>
                        <span class="text-slate-300">|</span>
                        <button type="button" @click="showShipping = !showShipping" class="font-semibold text-slate-600 hover:text-slate-900">
                            <span x-text="showShipping || Number(shippingInput) > 0 ? 'Edit Packaging/Delivery' : '+ Packaging/Delivery'"></span>
                        </button>
                    </div>
                </div>

                <div class="grid grid-cols-3 gap-2">
                    <button type="button"
                            @click="paymentMethod = 'cash'"
                            :class="paymentMethod === 'cash' ? 'bg-sky-50 border-sky-500 text-sky-700 font-bold' : 'bg-[#F4F6F9] border-slate-200 text-slate-600 hover:bg-slate-100 font-medium'"
                            class="py-1.5 rounded-xl border text-xs transition-colors">
                        Tunai
                    </button>
                    <button type="button"
                            @click="paymentMethod = 'qris'"
                            :class="paymentMethod === 'qris' ? 'bg-sky-50 border-sky-500 text-sky-700 font-bold' : 'bg-[#F4F6F9] border-slate-200 text-slate-600 hover:bg-slate-100 font-medium'"
                            class="py-1.5 rounded-xl border text-xs transition-colors">
                        QRIS
                    </button>
                    <button type="button"
                            @click="paymentMethod = 'transfer'"
                            :class="paymentMethod === 'transfer' ? 'bg-sky-50 border-sky-500 text-sky-700 font-bold' : 'bg-[#F4F6F9] border-slate-200 text-slate-600 hover:bg-slate-100 font-medium'"
                            class="py-1.5 rounded-xl border text-xs transition-colors">
                        Transfer
                    </button>
                </div>
            </div>

            <!-- Discount Input -->
            <div x-show="showDiscount" style="display: none;" class="flex items-center gap-2 bg-[#F4F6F9] p-2 rounded-xl border border-slate-200">
                <select x-model="discountType"
                        @change="discountInput = 0; discountInputFormatted = ''"
                        class="bg-white border border-slate-200 rounded-lg px-2 py-1 text-xs font-semibold text-slate-700">
                    <option value="nominal">Rp</option>
                    <option value="percent">%</option>
                </select>
                <input type="text"
                       x-model="discountInputFormatted"
                       @input="formatDiscountInput($event)"
                       placeholder="Nominal diskon"
                       class="flex-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <!-- Packaging / Delivery Fee Input -->
            <div x-show="showShipping" style="display: none;" class="flex items-center gap-2 bg-[#F4F6F9] p-2 rounded-xl border border-slate-200">
                <span class="text-xs font-semibold text-slate-600 pl-1 whitespace-nowrap">Packaging / Delivery (Rp)</span>
                <input type="text"
                       x-model="shippingInputFormatted"
                       @input="formatShippingInput($event)"
                       placeholder="0"
                       class="min-w-0 flex-1 bg-white border border-slate-200 rounded-lg px-2.5 py-1 text-xs font-semibold text-slate-900 focus:outline-none focus:ring-2 focus:ring-sky-500">
            </div>

            <!-- Cash Input -->
            <div x-show="paymentMethod === 'cash' && cart.length > 0" style="display: none;" class="flex items-center gap-1.5">
                <input id="fnb-cash-input"
                       type="text"
                       aria-label="Nominal Tunai Diterima"
                       x-model="cashReceivedFormatted"
                       @input="formatCashInput($event)"
                       placeholder="Uang pas / isi nominal"
                       class="min-w-0 flex-1 px-2.5 py-1.5 text-xs font-bold text-slate-900 bg-[#F4F6F9] border border-slate-200 rounded-lg tabular-nums focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                <button type="button" @click="applyQuickCash(total)" aria-label="Uang Pas" title="Gunakan Uang Pas" class="px-2 py-1.5 rounded-lg bg-sky-50 text-sky-700 border border-sky-200 text-[11px] font-semibold hover:bg-sky-100 shrink-0">Pas</button>
                <template x-for="quickAmt in quickCashSuggestions" :key="quickAmt">
                    <button type="button"
                            @click="applyQuickCash(quickAmt)"
                            :title="'Bayar ' + formatRupiah(quickAmt)"
                            class="px-2 py-1.5 rounded-lg bg-slate-100 text-slate-700 border border-slate-200 text-[11px] font-semibold hover:bg-slate-200 shrink-0 tabular-nums"
                            x-text="formatQuickCashLabel(quickAmt)"></button>
                </template>
            </div>

            <!-- Transfer Bank Selector -->
            <div x-show="paymentMethod === 'transfer'" style="display: none;">
                @if($store->bankAccounts->count() > 0)
                    <select x-model="selectedBankAccountId" class="w-full px-3 py-1.5 text-xs bg-[#F4F6F9] border border-slate-200 rounded-lg font-medium text-slate-800 focus:ring-2 focus:ring-sky-500">
                        @foreach($store->bankAccounts as $bank)
                            <option value="{{ $bank->id }}">{{ $bank->bank_name }} — {{ $bank->account_number }} ({{ $bank->account_name }})</option>
                        @endforeach
                    </select>
                @else
                    <p class="text-xs text-red-600 font-medium">Rekening bank belum diatur di Pengaturan Pembayaran.</p>
                @endif
            </div>

            <!-- QRIS Hint -->
            <div x-show="paymentMethod === 'qris'" style="display: none;" class="flex items-center justify-between gap-2 bg-[#F4F6F9] px-3 py-2 rounded-xl border border-slate-200">
                <span class="text-xs text-slate-600 font-medium">Siapkan scan QRIS toko saat konfirmasi.</span>
                @if($store->qris_image_path)
                    <a href="{{ asset('storage/' . $store->qris_image_path) }}" target="_blank" class="text-xs font-bold text-sky-600 hover:underline shrink-0">Lihat QR</a>
                @endif
            </div>

            <!-- Breakdown -->
            <div class="space-y-1 pt-1 border-t border-slate-100 text-xs">
                <div class="flex justify-between text-slate-600">
                    <span>Subtotal (<span class="tabular-nums" x-text="totalItemsCount"></span> item)</span>
                    <span class="font-semibold text-slate-800 tabular-nums" x-text="formatRupiah(subtotal)"></span>
                </div>
                <div x-show="calculatedDiscount > 0" style="display: none;" class="flex justify-between text-slate-600">
                    <span>Diskon</span>
                    <span class="font-semibold text-red-600 tabular-nums" x-text="'-' + formatRupiah(calculatedDiscount)"></span>
                </div>
                <div x-show="taxEnabled && taxRate > 0" style="display: none;" class="flex justify-between text-slate-600">
                    <span x-text="taxName + ' (' + taxRate + '%)'"></span>
                    <span class="font-semibold text-slate-800 tabular-nums" x-text="formatRupiah(taxAmount)"></span>
                </div>
                <div x-show="Number(shippingInput) > 0" style="display: none;" class="flex justify-between text-slate-600">
                    <span>Packaging / Delivery</span>
                    <span class="font-semibold text-slate-800 tabular-nums" x-text="formatRupiah(Number(shippingInput) || 0)"></span>
                </div>
                <div class="flex justify-between items-center pt-1.5 border-t border-slate-100">
                    <span class="text-sm font-bold text-slate-900">Total Tagihan</span>
                    <span class="text-lg font-extrabold text-slate-900 tabular-nums" x-text="formatRupiah(total)"></span>
                </div>
                <div x-show="paymentMethod === 'cash' && cart.length > 0" style="display: none;" class="flex justify-between text-slate-600">
                    <span x-text="cashReceived === 0 ? 'Pembayaran Tunai' : (changeAmount < 0 ? 'Kurang Bayar' : 'Kembalian')"></span>
                    <span class="font-bold tabular-nums"
                          :class="cashReceived === 0 ? 'text-sky-700' : (changeAmount >= 0 ? 'text-emerald-600' : 'text-red-600')"
                          x-text="cashReceived === 0 ? ('Uang Pas (' + formatRupiah(total) + ')') : formatRupiah(Math.abs(changeAmount))"></span>
                </div>
            </div>

            <!-- Open Bill & Kitchen Checker Actions -->
            <div x-show="cart.length > 0" style="display: none;" class="grid grid-cols-2 gap-2">
                <button type="button"
                        :disabled="isSavingBill || isSubmitting"
                        @click="saveOpenBill()"
                        class="py-2 px-3 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 border border-sky-200 bg-sky-50 hover:bg-sky-100 text-sky-800 transition-colors disabled:opacity-50">
                    <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/></svg>
                    <span x-text="isSavingBill ? 'Menyimpan...' : (activeOpenBillId ? 'Update Bill' : 'Simpan Open Bill')"></span>
                </button>
                <button type="button"
                        :disabled="isSavingBill || isSubmitting"
                        @click="saveAndPrintKitchen()"
                        class="py-2 px-3 rounded-xl font-bold text-xs flex items-center justify-center gap-1.5 border border-slate-200 bg-[#F4F6F9] hover:bg-slate-200/80 text-slate-800 transition-colors disabled:opacity-50"
                        title="Simpan ke Open Bill lalu cetak struk khusus dapur/barista">
                    <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                    <span>Struk Dapur</span>
                </button>
            </div>

            <!-- Primary Submit Payment Button -->
            <button type="button"
                    :disabled="isSubmitting || isSavingBill || cart.length === 0 || (paymentMethod === 'cash' && cashReceived > 0 && changeAmount < 0) || (paymentMethod === 'transfer' && !selectedBankAccountId)"
                    @click="if (paymentMethod === 'cash' && cashReceived === 0) { cashReceived = total; cashReceivedFormatted = formatRupiahNumber(total); } confirmPayment()"
                    class="w-full py-3 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-colors bg-sky-600 hover:bg-sky-700 text-white shadow-sm shadow-sky-600/25 disabled:bg-slate-200 disabled:text-slate-500 disabled:shadow-none disabled:hover:bg-slate-200 disabled:cursor-not-allowed">
                <svg x-show="isSubmitting" style="display: none;" class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span x-text="isSubmitting ? 'Memproses...' : (activeOpenBillId ? 'Bayar Open Bill' : 'Konfirmasi & Bayar')"></span>
            </button>
        </div>
    </aside>

    <!-- ==================== MODAL 1: VARIAN & TOPPING PICKER ==================== -->
    <div x-show="modifierModalOpen"
         x-transition.opacity
         @keydown.escape.window="if (modifierModalOpen) closeModifierModal()"
         style="display: none;"
         class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] flex flex-col shadow-2xl overflow-hidden" @click.away="closeModifierModal()">
            <template x-if="modifierProduct">
                <div class="flex flex-col max-h-[90vh]">
                    <div class="px-5 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-center justify-between gap-3 shrink-0">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-12 h-12 rounded-xl bg-white border border-slate-200 flex items-center justify-center overflow-hidden shrink-0">
                                <template x-if="modifierProduct.photo_url">
                                    <img :src="modifierProduct.photo_url" :alt="modifierProduct.name" class="w-full h-full object-contain">
                                </template>
                                <template x-if="!modifierProduct.photo_url">
                                    <svg class="w-5 h-5 text-slate-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16"/></svg>
                                </template>
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-base font-bold text-slate-900 truncate" x-text="modifierProduct.name"></h3>
                                <p class="text-xs font-semibold text-slate-500 tabular-nums" x-text="'Harga dasar ' + formatRupiah(modifierProduct.price)"></p>
                            </div>
                        </div>
                        <button type="button" @click="closeModifierModal()" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" aria-label="Tutup">
                            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                        </button>
                    </div>

                    <div class="p-5 overflow-y-auto space-y-4">
                        <template x-for="group in modifierProduct.modifier_groups" :key="group.id">
                            <div class="space-y-2">
                                <div class="flex items-center justify-between gap-2">
                                    <h4 class="text-sm font-bold text-slate-800" x-text="group.name"></h4>
                                    <span class="text-[11px] font-semibold px-2 py-0.5 rounded-md"
                                          :class="group.is_required ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600'"
                                          x-text="(group.is_required ? 'Wajib · ' : 'Opsional · ') + (group.selection_type === 'single' ? 'Pilih 1' : 'Multi')"></span>
                                </div>

                                <div class="grid grid-cols-2 gap-2">
                                    <template x-for="opt in group.options" :key="opt.id">
                                        <button type="button"
                                                @click="toggleModifierOption(group, opt.id)"
                                                :class="isModifierOptionSelected(group, opt.id)
                                                    ? 'bg-sky-50 border-sky-500 text-sky-900 ring-1 ring-sky-500'
                                                    : 'bg-white border-slate-200 text-slate-700 hover:bg-slate-50'"
                                                class="px-3 py-2.5 rounded-xl border text-left flex items-center justify-between gap-2 transition-all">
                                            <span class="text-xs font-bold truncate" x-text="opt.name"></span>
                                            <span class="text-[11px] font-semibold tabular-nums shrink-0"
                                                  :class="Number(opt.price_delta) > 0 ? 'text-sky-700' : 'text-slate-400'"
                                                  x-text="Number(opt.price_delta) > 0 ? ('+' + formatRupiah(opt.price_delta)) : 'Gratis'"></span>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </template>

                        <!-- Catatan Dapur / Barista -->
                        <div class="pt-2 border-t border-slate-100 space-y-2">
                            <label class="block text-xs font-bold text-slate-700">Catatan Dapur / Barista (Opsional)</label>
                            <div class="flex flex-wrap gap-1.5">
                                <template x-for="tag in quickNoteTags" :key="tag">
                                    <button type="button"
                                            @click="toggleModifierQuickNote(tag)"
                                            :class="hasModifierQuickNote(tag) ? 'bg-sky-600 text-white border-sky-600' : 'bg-[#F4F6F9] text-slate-600 border-slate-200 hover:bg-slate-100'"
                                            class="px-2 py-1 rounded-md text-[11px] font-medium border transition-colors"
                                            x-text="tag"></button>
                                </template>
                            </div>
                            <input type="text"
                                   x-model="modifierNote"
                                   maxlength="255"
                                   placeholder="Misal: less ice, tanpa bawang, pisah saus..."
                                   class="w-full px-3 py-2 text-xs bg-[#F8FAFC] border border-slate-200 rounded-xl text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500">
                        </div>
                    </div>

                    <div class="px-5 py-3.5 border-t border-slate-100 bg-white flex items-center justify-between gap-3 shrink-0">
                        <div class="inline-flex items-center gap-1.5 bg-[#F4F6F9] p-1 rounded-xl border border-slate-200">
                            <button type="button" @click="if (modifierQty > 1) modifierQty--" class="w-8 h-8 rounded-lg bg-white border border-slate-200 font-bold text-slate-700 hover:bg-slate-50">-</button>
                            <span class="w-8 text-center text-sm font-extrabold text-slate-900 tabular-nums" x-text="modifierQty"></span>
                            <button type="button" @click="modifierQty++" class="w-8 h-8 rounded-lg bg-white border border-slate-200 font-bold text-slate-700 hover:bg-sky-600 hover:text-white transition-colors">+</button>
                        </div>

                        <button type="button"
                                :disabled="!modifierModalCanConfirm"
                                @click="confirmModifierSelection()"
                                class="flex-1 py-2.5 px-4 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-sm font-bold shadow-sm shadow-sky-600/25 disabled:bg-slate-200 disabled:text-slate-500 disabled:shadow-none transition-colors tabular-nums">
                            <span x-text="(modifierEditCartIndex !== null ? 'Perbarui — ' : 'Tambah — ') + formatRupiah(modifierModalUnitPrice * modifierQty)"></span>
                        </button>
                    </div>
                </div>
            </template>
        </div>
    </div>

    <!-- ==================== MODAL 2: DENAH MEJA PICKER ==================== -->
    <div x-show="tableModalOpen"
         x-transition.opacity
         @keydown.escape.window="if (tableModalOpen) tableModalOpen = false"
         style="display: none;"
         class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl w-full max-w-3xl max-h-[88vh] flex flex-col shadow-2xl overflow-hidden" @click.away="tableModalOpen = false">
            <div class="px-6 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Denah Meja</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Pilih meja kosong untuk order baru, atau klik meja terisi untuk memuat Open Bill-nya.</p>
                </div>
                <div class="flex items-center gap-2">
                    <a href="{{ route('tables.index') }}" class="px-3 py-1.5 rounded-lg bg-white border border-slate-200 text-xs font-semibold text-slate-700 hover:bg-slate-50">
                        Kelola Denah
                    </a>
                    <button type="button" @click="tableModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" aria-label="Tutup">
                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                    </button>
                </div>
            </div>

            <!-- Zone Filter Pills -->
            <div class="px-6 py-3 border-b border-slate-100 flex flex-wrap items-center justify-between gap-2 shrink-0 bg-white">
                <div class="flex flex-wrap gap-1.5">
                    <template x-for="zone in tableZones" :key="zone">
                        <button type="button"
                                @click="selectedTableZone = zone"
                                :class="selectedTableZone === zone ? 'bg-sky-600 text-white border-sky-600' : 'bg-[#F4F6F9] text-slate-600 border-slate-200 hover:bg-slate-100'"
                                class="px-3 py-1.5 rounded-lg border text-xs font-semibold transition-colors"
                                x-text="zone === 'all' ? 'Semua Zona' : zone"></button>
                    </template>
                </div>
                <div class="flex items-center gap-3 text-[11px] font-semibold text-slate-500">
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-green-500"></span> Kosong</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-sky-500"></span> Terisi</span>
                    <span class="inline-flex items-center gap-1"><span class="w-2 h-2 rounded-full bg-amber-500"></span> Reservasi</span>
                </div>
            </div>

            <div class="p-6 overflow-y-auto">
                <div class="grid grid-cols-2 sm:grid-cols-3 md:grid-cols-4 gap-3">
                    <template x-for="table in filteredTables" :key="table.id">
                        <button type="button"
                                @click="selectDiningTable(table)"
                                :class="Number(diningTableId) === Number(table.id)
                                    ? 'bg-sky-50 border-sky-500 ring-2 ring-sky-500/30'
                                    : (table.status === 'occupied'
                                        ? 'bg-sky-50/50 border-sky-300 hover:border-sky-500'
                                        : (table.status === 'reserved'
                                            ? 'bg-amber-50/50 border-amber-300 hover:border-amber-500'
                                            : 'bg-white border-slate-200 hover:border-sky-400 hover:shadow-xs'))"
                                class="p-3.5 rounded-2xl border text-left flex flex-col justify-between transition-all min-h-[116px]">
                            <div class="flex items-start justify-between gap-2">
                                <span class="text-sm font-extrabold text-slate-900" x-text="table.code"></span>
                                <span class="w-2.5 h-2.5 rounded-full mt-1 shrink-0"
                                      :class="table.status === 'occupied' ? 'bg-sky-500' : (table.status === 'reserved' ? 'bg-amber-500' : 'bg-green-500')"></span>
                            </div>
                            <div class="my-1">
                                <p class="text-xs font-semibold text-slate-700 truncate" x-text="table.name"></p>
                                <p class="text-[11px] text-slate-400" x-text="table.zone + ' · ' + table.capacity + ' kursi'"></p>
                            </div>
                            <template x-if="table.active_open_bill">
                                <div class="pt-1.5 border-t border-sky-200/70 flex items-center justify-between gap-1 text-[11px]">
                                    <span class="font-bold text-sky-800 truncate" x-text="table.active_open_bill.guest_name"></span>
                                    <span class="font-extrabold text-sky-700 tabular-nums shrink-0" x-text="formatRupiah(table.active_open_bill.grand_total)"></span>
                                </div>
                            </template>
                            <template x-if="!table.active_open_bill">
                                <span class="text-[11px] font-bold"
                                      :class="table.status === 'reserved' ? 'text-amber-700' : 'text-green-700'"
                                      x-text="table.status === 'reserved' ? 'Reservasi' : 'Kosong'"></span>
                            </template>
                        </button>
                    </template>
                </div>

                <div x-show="filteredTables.length === 0" style="display: none;" class="py-10 text-center text-sm text-slate-500">
                    Belum ada meja pada zona ini.
                </div>
            </div>
        </div>
    </div>

    <!-- ==================== MODAL 3: DAFTAR OPEN BILL AKTIF ==================== -->
    <div x-show="openBillsModalOpen"
         x-transition.opacity
         @keydown.escape.window="if (openBillsModalOpen) openBillsModalOpen = false"
         style="display: none;"
         class="fixed inset-0 z-[60] flex items-center justify-center bg-slate-900/45 backdrop-blur-xs p-4">
        <div class="bg-white rounded-2xl w-full max-w-2xl max-h-[88vh] flex flex-col shadow-2xl overflow-hidden" @click.away="openBillsModalOpen = false">
            <div class="px-6 py-4 border-b border-slate-100 bg-[#F8FAFC] flex items-center justify-between gap-3 shrink-0">
                <div>
                    <h3 class="text-base font-bold text-slate-900">Daftar Open Bill Aktif (<span class="tabular-nums" x-text="openBills.length"></span>)</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Muat tagihan meja untuk menambah pesanan menyusul, cetak struk dapur, atau bayar saat tamu selesai.</p>
                </div>
                <button type="button" @click="openBillsModalOpen = false" class="p-1.5 rounded-lg text-slate-400 hover:text-slate-700 hover:bg-slate-100" aria-label="Tutup">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <div class="p-5 overflow-y-auto space-y-3">
                <template x-if="openBills.length === 0">
                    <div class="py-12 text-center rounded-2xl border border-dashed border-slate-200 bg-[#F8FAFC]">
                        <p class="text-sm font-bold text-slate-700">Belum ada Open Bill aktif</p>
                        <p class="text-xs text-slate-500 mt-1">Tambahkan pesanan di kasir lalu klik <strong>Simpan Open Bill</strong> untuk menahan tagihan tamu.</p>
                    </div>
                </template>

                <template x-for="bill in openBills" :key="bill.id">
                    <div class="p-4 rounded-2xl border transition-colors"
                         :class="Number(activeOpenBillId) === Number(bill.id) ? 'bg-sky-50/50 border-sky-300' : 'bg-white border-slate-200/90 hover:border-sky-300'">
                        <div class="flex flex-wrap items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <span class="text-sm font-extrabold text-slate-900" x-text="bill.bill_number"></span>
                                    <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-100 text-sky-800"
                                          x-text="bill.order_type_label + (bill.table_number ? (' · Meja ' + bill.table_number) : '')"></span>
                                    <span x-show="Number(bill.unprinted_items_count) > 0"
                                          style="display: none;"
                                          class="px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-amber-100 text-amber-800"
                                          x-text="bill.unprinted_items_count + ' item belum cetak dapur'"></span>
                                </div>
                                <p class="text-xs text-slate-500 mt-1">
                                    Tamu: <strong class="text-slate-700" x-text="bill.guest_name || 'Umum'"></strong>
                                    &middot; <span class="tabular-nums" x-text="bill.items_count + ' item'"></span>
                                    &middot; <span class="tabular-nums" x-text="bill.elapsed_minutes + ' mnt'"></span>
                                </p>
                            </div>
                            <div class="text-right shrink-0">
                                <p class="text-base font-extrabold text-sky-700 tabular-nums" x-text="formatRupiah(bill.grand_total)"></p>
                                <p class="text-[11px] text-slate-400" x-text="'Kasir: ' + bill.cashier_name"></p>
                            </div>
                        </div>

                        <div class="mt-3 pt-3 border-t border-slate-100 flex flex-wrap items-center justify-end gap-2">
                            <button type="button"
                                    @click="cancelOpenBill(bill)"
                                    class="px-3 py-1.5 rounded-lg text-xs font-semibold text-red-600 hover:bg-red-50 border border-transparent hover:border-red-200 transition-colors">
                                Batalkan
                            </button>
                            <button type="button"
                                    @click="printKitchenTicket('open_bill', bill.id, Number(bill.unprinted_items_count) > 0 ? 'new' : 'all')"
                                    class="px-3 py-1.5 rounded-lg bg-[#F4F6F9] hover:bg-slate-200/80 text-slate-800 border border-slate-200 text-xs font-semibold transition-colors">
                                <span x-text="Number(bill.unprinted_items_count) > 0 ? 'Cetak Dapur (Baru)' : 'Cetak Dapur'"></span>
                            </button>
                            <button type="button"
                                    @click="applyOpenBillToCart(bill)"
                                    class="px-3.5 py-1.5 rounded-lg bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold transition-colors">
                                Muat ke Kasir / Bayar
                            </button>
                        </div>
                    </div>
                </template>
            </div>
        </div>
    </div>
</div>

<script>
    window.__POS_CONFIG__ = @json($posConfig);
</script>
@endsection
