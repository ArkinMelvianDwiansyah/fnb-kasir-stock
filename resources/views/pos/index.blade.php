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
        <header class="h-16 bg-white border-b border-slate-200/80 px-5 sm:px-6 flex items-center justify-between gap-3 shrink-0">
            <div class="flex items-center gap-2.5 sm:gap-3 min-w-0">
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
                        <span class="hidden md:inline-block text-xs font-medium text-slate-400 truncate max-w-[200px]">&middot; {{ $globalStore->name }}</span>
                    @endif
                </div>
                @hasrole('Owner|Admin Toko')
                    <a href="{{ route('dashboard') }}"
                       class="hidden md:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg bg-[#F4F6F9] hover:bg-slate-200/70 text-xs font-semibold text-slate-700 transition-colors shrink-0 ml-1"
                       title="Kembali ke Overview">
                        <svg class="w-3.5 h-3.5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="15 18 9 12 15 6"/></svg>
                        <span>Overview</span>
                    </a>
                @endhasrole
            </div>

            <div class="flex items-center gap-2 sm:gap-2.5 min-w-0">
                <div class="relative w-40 sm:w-60 xl:w-72">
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
                        title="Refresh Stok Menu"
                        aria-label="Refresh Stok Menu">
                    <svg :class="isRefreshing ? 'animate-spin text-sky-600' : ''" class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 12a9 9 0 0 0-9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/><path d="M3 12a9 9 0 0 0 9 9 9.75 9.75 0 0 0 6.74-2.74L21 16"/><path d="M16 16h5v5"/></svg>
                </button>
            </div>
        </header>

        <!-- Category Tabs (Tave Clean Rectangular Pills) -->
        <div class="bg-white border-b border-slate-200/80 px-5 sm:px-6 py-3 shrink-0">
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
                                @click="if (product.stock > 0) addToCart(product, 'base')"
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
                        </button>

                        <!-- Bottom Row -->
                        <div class="mt-auto pt-3 flex items-end justify-between gap-2">
                            <div class="min-w-0 flex-1">
                                <h2 class="text-sm font-bold text-slate-900 leading-snug line-clamp-2 min-h-[38px]" x-text="product.name"></h2>
                                <p class="text-sm font-bold text-slate-700 tabular-nums mt-0.5" x-text="formatRupiah(product.price)"></p>
                            </div>

                            <button type="button"
                                    :disabled="product.stock == 0"
                                    @click="addToCart(product, 'base')"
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
                <span class="text-sm font-semibold">Lihat Detail Order</span>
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

    <!-- Right Panel: Detail Order (Tave Signature Drawer) -->
    <aside :class="mobileCartOpen ? 'translate-x-0' : 'translate-x-full lg:translate-x-0'"
           class="fixed inset-y-0 right-0 z-50 w-full sm:w-[390px] lg:static lg:w-[355px] xl:w-[380px] bg-white border-l border-slate-200/90 flex flex-col shrink-0 transition-transform duration-200 ease-out h-full">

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
                    <label for="fnb-table-number" class="block text-[11px] font-semibold text-slate-600 mb-0.5">No. Meja</label>
                    <input id="fnb-table-number"
                           type="text"
                           x-model="tableNumber"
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
        <div class="flex-1 min-h-[190px] overflow-y-auto px-4 py-2.5 space-y-2">
            <div class="flex items-center justify-between">
                <h3 class="text-[11px] font-bold uppercase tracking-wider text-slate-500">Daftar Pesanan</h3>
                <span class="text-xs font-semibold text-slate-600 tabular-nums" x-text="totalItemsCount + ' item'"></span>
            </div>

            <template x-if="cart.length === 0">
                <div class="py-8 text-center px-4 rounded-2xl border border-dashed border-slate-200 bg-[#F8FAFC]">
                    <svg class="w-9 h-9 mx-auto text-slate-300 mb-2" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/></svg>
                    <p class="text-sm font-semibold text-slate-700">Belum ada pesanan</p>
                    <p class="text-xs text-slate-500 mt-1">Ketuk tombol + pada kartu menu untuk menambahkan item.</p>
                </div>
            </template>

            <template x-for="(item, index) in cart" :key="item.cartId">
                <div class="p-2.5 rounded-xl border border-slate-200/80 bg-white space-y-2">
                    <div class="flex items-start gap-3">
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

                            <div class="flex items-center justify-between gap-2 mt-1">
                                <button type="button"
                                        @click="openNoteEditor(index)"
                                        class="inline-flex items-center gap-1 text-xs font-medium transition-colors text-left min-w-0"
                                        :class="item.notes ? 'text-sky-700 hover:text-sky-800' : 'text-slate-500 hover:text-slate-800'">
                                    <span class="truncate" x-text="item.notes ? item.notes : 'Tambah catatan'"></span>
                                    <svg class="w-3.5 h-3.5 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20h9"/><path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/></svg>
                                </button>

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
            <div class="space-y-1.5 pt-1 border-t border-slate-100 text-xs">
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

            <!-- Submit Button -->
            <button type="button"
                    :disabled="isSubmitting || cart.length === 0 || (paymentMethod === 'cash' && cashReceived > 0 && changeAmount < 0) || (paymentMethod === 'transfer' && !selectedBankAccountId)"
                    @click="if (paymentMethod === 'cash' && cashReceived === 0) { cashReceived = total; cashReceivedFormatted = formatRupiahNumber(total); } confirmPayment()"
                    class="w-full py-3 rounded-xl font-bold text-sm flex items-center justify-center gap-2 transition-colors bg-sky-600 hover:bg-sky-700 text-white shadow-sm shadow-sky-600/25 disabled:bg-slate-200 disabled:text-slate-500 disabled:shadow-none disabled:hover:bg-slate-200 disabled:cursor-not-allowed">
                <svg x-show="isSubmitting" style="display: none;" class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/></svg>
                <span x-text="isSubmitting ? 'Memproses...' : 'Konfirmasi &amp; Bayar'"></span>
            </button>
        </div>
    </aside>
</div>

<script>
    window.__POS_CONFIG__ = @json($posConfig);
</script>
@endsection
