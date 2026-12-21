@extends('layouts.app')

@section('title', 'Kelola Menu & Produk')

@section('content')
<div x-data="tableAjax('{{ addslashes(request('search')) }}', '{{ addslashes(request('status')) }}')">
<div class="space-y-6" x-data="{
    isModalOpen: {{ $errors->any() ? 'true' : 'false' }},
    modalMode: '{{ old('_method') == 'PUT' ? 'edit' : 'add' }}',
    editId: '{{ old('id') ?? '' }}',
    formName: '{{ addslashes(old('name', '')) }}',
    formSku: '{{ addslashes(old('sku', '')) }}',
    formBuyPrice: '{{ addslashes(old('buy_price', '')) }}',
    formBuyPriceFormatted: '{{ old('buy_price') ? number_format(old('buy_price'), 0, '', '') : '' }}',
    formPrice: '{{ addslashes(old('sell_price', '')) }}',
    formPriceFormatted: '{{ old('sell_price') ? number_format(old('sell_price'), 0, '', '') : '' }}',
    formCategoryId: '{{ addslashes(old('category_id', '')) }}',
    formUnitId: '{{ addslashes(old('unit_id', '')) }}',
    formModifierGroupIds: @json(collect(old('modifier_group_ids', []))->map(fn ($id) => (string) $id)->values()),
    formPhotoPreview: '',
    formRemovePhoto: false,
    photoBlobUrl: null,
    isSubmitting: false,
    openAddModal() {
        this.modalMode = 'add';
        this.editId = null;
        this.formName = '';
        this.formSku = '';
        this.formBuyPrice = '';
        this.formBuyPriceFormatted = '';
        this.formPrice = '';
        this.formPriceFormatted = '';
        this.formCategoryId = '';
        this.formUnitId = '';
        this.formModifierGroupIds = [];
        this.clearPhotoState(false);
        this.isModalOpen = true;
        this.isSubmitting = false;
    },
    openEditModal(product) {
        this.modalMode = 'edit';
        this.editId = product.id;
        this.formName = product.name;
        this.formSku = product.sku;
        this.formBuyPrice = product.buy_price;
        this.formBuyPriceFormatted = product.buy_price ? new Intl.NumberFormat('id-ID').format(product.buy_price) : '';
        this.formPrice = product.sell_price;
        this.formPriceFormatted = product.sell_price ? new Intl.NumberFormat('id-ID').format(product.sell_price) : '';
        this.formCategoryId = product.category_id;
        this.formUnitId = product.unit_id;
        this.formModifierGroupIds = (product.modifier_groups || []).map(g => String(g.id));
        this.clearPhotoState(false);
        this.formPhotoPreview = product.photo_url || '';
        this.isModalOpen = true;
        this.isSubmitting = false;
    },
    handlePhotoChange(event) {
        const file = event.target.files[0];
        if (!file) return;
        if (this.photoBlobUrl) {
            URL.revokeObjectURL(this.photoBlobUrl);
        }
        this.photoBlobUrl = URL.createObjectURL(file);
        this.formPhotoPreview = this.photoBlobUrl;
        this.formRemovePhoto = false;
    },
    clearPhotoState(markRemoved = true) {
        if (this.photoBlobUrl) {
            URL.revokeObjectURL(this.photoBlobUrl);
            this.photoBlobUrl = null;
        }
        this.formPhotoPreview = '';
        this.formRemovePhoto = markRemoved;
        if (this.$refs.photoInput) {
            this.$refs.photoInput.value = '';
        }
    },
    formatRupiahInput(val) {
        val = val.toString().replace(/\D/g, '');
        if (val !== '') {
            return { raw: parseInt(val), formatted: new Intl.NumberFormat('id-ID').format(parseInt(val)) };
        }
        return { raw: '', formatted: '' };
    }
}">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kelola Menu &amp; Produk</h1>
            <p class="text-sm text-slate-600 mt-1">Atur daftar menu, foto produk, kategori, dan harga jual.</p>
        </div>

        <div class="flex flex-wrap gap-2">
            <a href="{{ route('settings.imports.index') }}" class="px-3.5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-sm font-semibold text-slate-700 transition-colors inline-flex items-center gap-2">
                Import Excel
            </a>
            <button type="button" @click="openAddModal()" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-700 rounded-xl text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition-colors inline-flex items-center gap-2">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Menu
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
        <form @submit.prevent class="w-full flex flex-col md:flex-row md:items-center gap-3">
            <div class="relative flex-1">
                <label for="tave-product-search" class="sr-only">Cari produk</label>
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
                </div>
                <input id="tave-product-search" type="text" x-model.debounce.500ms="searchQuery"
                       class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm"
                       placeholder="Cari nama menu, SKU, atau barcode...">
            </div>

            <div class="w-full md:w-52 shrink-0">
                <select x-model="statusFilter" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm font-medium">
                    <option value="">Semua Kategori</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="w-full md:w-36 shrink-0">
                <select x-model="perPage" class="w-full px-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-800 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm font-medium">
                    <option value="10">10 Baris</option>
                    <option value="20">20 Baris</option>
                    <option value="30">30 Baris</option>
                    <option value="50">50 Baris</option>
                    <option value="all">Semua</option>
                </select>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div id="table-container" class="relative" @click="handlePaginationClick($event)">
        <div x-show="isTableLoading" class="absolute inset-0 z-10 flex items-center justify-center bg-white/60 backdrop-blur-xs rounded-2xl" style="display: none;">
            <span class="px-3 py-1.5 rounded-xl bg-white border border-slate-200 text-xs font-semibold text-slate-600 shadow-xs">Memuat data...</span>
        </div>

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600">
                    <thead class="text-[11px] text-slate-500 uppercase tracking-wider bg-[#F8FAFC] border-b border-slate-200/80">
                        <tr>
                            <th scope="col" class="px-6 py-3.5 font-semibold">Menu / Produk</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold">Kategori</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold">Harga Jual</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold text-center">Stok</th>
                            <th scope="col" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($products as $product)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="px-6 py-3.5">
                                <div class="flex items-center gap-3">
                                    @if($product->photo_url)
                                        <img src="{{ $product->photo_url }}" alt="{{ $product->name }}" loading="lazy" width="44" height="44" class="w-11 h-11 rounded-xl object-contain border border-slate-200 shrink-0 bg-white p-0.5">
                                    @else
                                        <div class="w-11 h-11 rounded-xl bg-[#F4F6F9] flex items-center justify-center border border-slate-200 shrink-0 text-slate-400">
                                            <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                                        </div>
                                    @endif
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900">{{ $product->name }}</p>
                                        <div class="flex flex-wrap items-center gap-1.5 mt-0.5">
                                            <span class="text-xs text-slate-500">SKU: {{ $product->sku }}</span>
                                            @if($product->modifierGroups->count() > 0)
                                                <span class="px-1.5 py-0.5 rounded bg-sky-50 text-sky-700 border border-sky-200/80 text-[10.5px] font-semibold">
                                                    {{ $product->modifierGroups->count() }} Varian
                                                </span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td class="px-6 py-3.5">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-semibold bg-sky-50 text-sky-700 border border-sky-100">
                                    @if($product->category)
                                        <x-category-icon :icon="$product->category->icon" class="w-3.5 h-3.5 shrink-0" />
                                    @endif
                                    {{ $product->category->name ?? 'Tanpa Kategori' }}
                                </span>
                            </td>
                            <td class="px-6 py-3.5 font-bold text-slate-900 tabular-nums">
                                Rp {{ number_format($product->sell_price, 0, ',', '.') }}
                            </td>
                            <td class="px-6 py-3.5 text-center">
                                @php $totalStock = $product->productStocks->sum('qty'); @endphp
                                @if($totalStock > 10)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-green-50 text-green-700 border border-green-200 tabular-nums">{{ $product->formatted_stock }}</span>
                                @elseif($totalStock > 0)
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-amber-50 text-amber-800 border border-amber-200 tabular-nums">{{ $product->formatted_stock }}</span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-red-50 text-red-700 border border-red-200">Habis</span>
                                @endif
                            </td>
                            <td class="px-6 py-3.5 text-right">
                                <div class="flex justify-end gap-1.5">
                                    <button type="button" @click="openEditModal({{ json_encode($product) }})" class="p-2 text-sky-600 hover:bg-sky-50 rounded-lg transition-colors" title="Edit Menu" aria-label="Edit Menu">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                                    </button>
                                    <form action="{{ route('products.destroy', $product->id) }}" method="POST" class="inline-block" onsubmit="event.preventDefault(); confirmDelete(this, 'Produk {{ $product->name }}');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Menu" aria-label="Hapus Menu">
                                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                                Belum ada data menu/produk.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if($products->hasPages())
            <div class="p-4 border-t border-slate-100 bg-[#F8FAFC]">
                {{ $products->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Modal Add/Edit -->
    <div x-show="isModalOpen"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs"
         x-transition.opacity
         style="display: none;">

        <div class="bg-white rounded-2xl w-full max-w-lg max-h-[90vh] flex flex-col shadow-xl overflow-hidden mx-4" @click.away="isModalOpen = false">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-[#F8FAFC] shrink-0">
                <h3 class="text-lg font-bold text-slate-900" x-text="modalMode == 'add' ? 'Tambah Menu Baru' : 'Edit Menu'"></h3>
                <button type="button" @click="isModalOpen = false" class="text-slate-400 hover:text-slate-700" aria-label="Tutup">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form :action="modalMode == 'add' ? '{{ route('products.store') }}' : '{{ url('products') }}/' + editId" method="POST" enctype="multipart/form-data" class="px-6 py-4 overflow-y-auto" @submit="isSubmitting = true">
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="modalMode == 'add'">
                <input type="hidden" name="id" x-bind:value="editId">
                <input type="hidden" name="remove_photo" :value="formRemovePhoto ? '1' : '0'">
                <input type="hidden" name="sync_modifiers" value="1">

                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1.5">Foto Menu <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                        <div class="flex items-center gap-4">
                            <div class="w-16 h-16 rounded-xl border-2 bg-[#F8FAFC] flex items-center justify-center overflow-hidden shrink-0"
                                 :class="formPhotoPreview ? 'border-sky-200 border-solid' : 'border-dashed border-slate-200'">
                                <template x-if="formPhotoPreview">
                                    <img :src="formPhotoPreview" alt="Preview foto menu" class="w-full h-full object-contain">
                                </template>
                                <template x-if="!formPhotoPreview">
                                    <svg class="w-6 h-6 text-slate-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z"/></svg>
                                </template>
                            </div>
                            <div class="flex-1 min-w-0">
                                <div class="flex flex-wrap items-center gap-2">
                                    <label class="inline-flex items-center gap-1.5 px-3 py-1.5 bg-sky-50 hover:bg-sky-100 text-sky-700 border border-sky-200 text-xs font-semibold rounded-lg cursor-pointer transition-colors">
                                        <span x-text="formPhotoPreview ? 'Ganti Foto' : 'Pilih Foto'"></span>
                                        <input type="file" name="photo" x-ref="photoInput" accept="image/jpeg,image/png,image/jpg,image/webp" @change="handlePhotoChange($event)" class="hidden">
                                    </label>
                                    <button type="button" x-show="formPhotoPreview" @click="clearPhotoState(true)" style="display: none;" class="px-2.5 py-1.5 text-xs font-semibold text-red-600 hover:bg-red-50 border border-red-200 rounded-lg transition-colors">
                                        Hapus Foto
                                    </button>
                                </div>
                                <p class="text-[11px] text-slate-500 mt-1.5">Format JPG, PNG, atau WEBP (maks. 2 MB).</p>
                            </div>
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Menu / Produk</label>
                        <input type="text" name="name" x-model="formName" required class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 focus:border-sky-500 text-sm">
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Kode SKU</label>
                            <input type="text" name="sku" x-model="formSku" required class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Harga Modal (Rp)</label>
                            <input type="hidden" name="buy_price" x-bind:value="formBuyPrice">
                            <input type="text" x-model="formBuyPriceFormatted" @input="let res = formatRupiahInput($event.target.value); formBuyPrice = res.raw; formBuyPriceFormatted = res.formatted" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm" autocomplete="off">
                        </div>
                        <div>
                            <label class="block text-sm font-semibold text-slate-700 mb-1">Harga Jual (Rp)</label>
                            <input type="hidden" name="sell_price" x-bind:value="formPrice">
                            <input type="text" x-model="formPriceFormatted" @input="let res = formatRupiahInput($event.target.value); formPrice = res.raw; formPriceFormatted = res.formatted" required class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm" autocomplete="off">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-semibold text-slate-700">Kategori</label>
                                <a href="{{ route('categories.index') }}" class="text-xs text-sky-600 font-semibold">+ Kelola</a>
                            </div>
                            <select name="category_id" x-model="formCategoryId" required class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                                <option value="">Pilih Kategori...</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <div class="flex justify-between items-center mb-1">
                                <label class="block text-sm font-semibold text-slate-700">Satuan Dasar</label>
                                <a href="{{ route('units.index') }}" class="text-xs text-sky-600 font-semibold">+ Kelola</a>
                            </div>
                            <select name="unit_id" x-model="formUnitId" required class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                                <option value="">Pilih Satuan...</option>
                                @foreach($units as $unit)
                                    <option value="{{ $unit->id }}">{{ $unit->name }} ({{ $unit->abbreviation }})</option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    @if(isset($modifierGroups) && $modifierGroups->count() > 0)
                    <div>
                        <div class="flex justify-between items-center mb-1.5">
                            <label class="block text-sm font-semibold text-slate-700">Varian &amp; Topping (Modifier)</label>
                            <a href="{{ route('modifiers.index') }}" class="text-xs text-sky-600 font-semibold">+ Kelola Varian</a>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 p-3 rounded-xl border border-slate-200 bg-[#F8FAFC]">
                            @foreach($modifierGroups as $mg)
                            <label class="inline-flex items-start gap-2 text-xs text-slate-700 cursor-pointer">
                                <input type="checkbox" name="modifier_group_ids[]" value="{{ $mg->id }}" x-model="formModifierGroupIds" class="w-4 h-4 mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>
                                    <strong class="block text-slate-800">{{ $mg->name }}</strong>
                                    <span class="text-[11px] text-slate-500">{{ $mg->options->pluck('name')->take(3)->implode(', ') }}{{ $mg->options->count() > 3 ? '...' : '' }}</span>
                                </span>
                            </label>
                            @endforeach
                        </div>
                    </div>
                    @endif
                </div>

                <div class="mt-6 pt-4 border-t border-slate-100 flex justify-end gap-2.5">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 text-sm font-semibold">Batal</button>
                    <button type="submit" :disabled="isSubmitting" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-semibold shadow-sm disabled:opacity-60">
                        <span x-show="!isSubmitting" x-text="modalMode == 'add' ? 'Simpan Menu' : 'Perbarui Menu'"></span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection
