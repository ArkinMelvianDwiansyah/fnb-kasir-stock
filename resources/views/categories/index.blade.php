@extends('layouts.app')

@section('title', 'Kategori')

@section('content')
<div x-data="tableAjax('{{ addslashes(request('search')) }}')">
<div class="space-y-6" x-data="{ 
    isModalOpen: {{ $errors->any() ? 'true' : 'false' }}, 
    modalMode: '{{ old('_method') == 'PUT' ? 'edit' : 'add' }}',
    editId: '{{ old('id') ?? '' }}',
    formName: '{{ addslashes(old('name', '')) }}',
    formIcon: '{{ addslashes(old('icon', '')) }}',
    isSubmitting: false,
    openAddModal() {
        this.modalMode = 'add';
        this.editId = null;
        this.formName = '';
        this.formIcon = '';
        this.isModalOpen = true;
    },
    openEditModal(category) {
        this.modalMode = 'edit';
        this.editId = category.id;
        this.formName = category.name;
        this.formIcon = category.icon || '';
        this.isModalOpen = true;
        this.isSubmitting = false;
    }
}">
    
    <!-- Flash Messages (Dihapus karena pindah ke app.blade.php) -->

    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Kategori Menu &amp; Produk</h1>
            <p class="text-sm text-slate-600 mt-1">Atur kelompok kategori dan ikon tampilan untuk memudahkan kasir.</p>
        </div>
        <button type="button" @click="openAddModal()" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-semibold transition-colors shadow-sm shadow-emerald-500/20 inline-flex items-center gap-2 shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Tambah Kategori
        </button>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
        <form @submit.prevent>
            <div class="relative w-full md:max-w-md">
                <label for="category-search" class="sr-only">Cari kategori</label>
                <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
                <input id="category-search" type="text" x-model.debounce.500ms="searchQuery" class="bg-[#F8FAFC] border border-slate-200 text-slate-900 placeholder-slate-400 text-sm rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2.5" placeholder="Cari kategori...">
            </div>
        </form>
    </div>

    <!-- Data Table -->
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
                        <th scope="col" class="px-6 py-3.5 font-semibold">Nama Kategori</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-center">Jumlah Produk</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($categories as $category)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-6 py-3.5 font-bold text-slate-900">
                            <div class="flex items-center gap-3">
                                <div class="w-9 h-9 rounded-xl flex items-center justify-center border shrink-0 {{ $category->icon ? 'bg-emerald-50 border-emerald-200 text-emerald-600' : 'bg-[#F8FAFC] border-slate-200 text-slate-400' }}">
                                    <x-category-icon :icon="$category->icon" class="w-4 h-4" />
                                </div>
                                <div>
                                    <p class="font-bold text-slate-900">{{ $category->name }}</p>
                                    @if($category->icon && isset($categoryIcons[$category->icon]))
                                        <p class="text-[11px] font-normal text-slate-500">{{ $categoryIcons[$category->icon]['label'] }}</p>
                                    @endif
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-3.5 text-center">
                            <span class="inline-flex items-center justify-center px-2.5 py-1 text-xs font-semibold tabular-nums text-slate-700 bg-slate-100 rounded-lg">
                                {{ $category->products_count }} Produk
                            </span>
                        </td>
                        <td class="px-6 py-3.5 text-right">
                            <div class="flex justify-end gap-1.5">
                                <button type="button" @click="openEditModal({{ json_encode($category) }})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors tooltip-btn" title="Edit Kategori" aria-label="Edit Kategori">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>
                                <form action="{{ route('categories.destroy', $category->id) }}" method="POST" class="inline-block" onsubmit="event.preventDefault(); confirmDelete(this, 'Kategori {{ $category->name }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors tooltip-btn" title="Hapus Kategori" aria-label="Hapus Kategori">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2-2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-6 py-10 text-center text-slate-500">
                            Belum ada kategori.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($categories->hasPages())
            <div class="px-6 py-4 border-t border-slate-200/80 bg-[#F8FAFC]">
                {{ $categories->links() }}
            </div>
        @endif
        </div>
    </div>

    <!-- Modal Form (Create/Edit) -->
    <div x-show="isModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-2xl w-full max-w-xl max-h-[90vh] flex flex-col shadow-xl overflow-hidden mx-4" @click.away="isModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50 shrink-0">
                <h3 class="text-lg font-bold text-slate-800" x-text="modalMode == 'add' ? 'Tambah Kategori' : 'Edit Kategori'"></h3>
                <button @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>

            <!-- Formulir dinamis berdasarkan mode -->
            <form :action="modalMode == 'add' ? '{{ route('categories.store') }}' : '{{ url('categories') }}/' + editId" method="POST" class="px-6 py-4 overflow-y-auto" @submit="isSubmitting = true">
                @csrf
                <!-- Mengubah x-if menjadi disabled binding untuk memastikan nilai tidak hilang saat submit form -->
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="modalMode == 'add'">
                <input type="hidden" name="id" x-bind:value="editId">
                <input type="hidden" name="icon" x-bind:value="formIcon">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Kategori <span class="text-red-500">*</span></label>
                        <input type="text" name="name" x-model="formName" required class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                    </div>

                    <div>
                        <div class="flex items-center justify-between mb-2">
                            <label class="block text-sm font-medium text-slate-700">Ikon Kategori <span class="text-xs font-normal text-slate-400">(Opsional)</span></label>
                            <button type="button" x-show="formIcon !== ''" @click="formIcon = ''" style="display: none;" class="text-xs text-slate-500 hover:text-red-600 transition-colors">
                                Reset ke Default
                            </button>
                        </div>
                        <div class="grid grid-cols-3 sm:grid-cols-4 gap-2.5">
                            @foreach($categoryIcons as $iconKey => $iconMeta)
                            <button type="button"
                                    @click="formIcon = formIcon === '{{ $iconKey }}' ? '' : '{{ $iconKey }}'"
                                    :class="formIcon === '{{ $iconKey }}' ? 'border-emerald-500 bg-emerald-50 text-emerald-700 ring-2 ring-emerald-500/20' : 'border-slate-200 bg-white text-slate-600 hover:border-slate-300 hover:bg-slate-50'"
                                    class="flex flex-col items-center justify-center gap-1.5 px-2 py-2.5 rounded-xl border transition-all text-center"
                                    title="{{ $iconMeta['label'] }}"
                                    aria-label="{{ $iconMeta['label'] }}">
                                <x-category-icon :icon="$iconKey" class="w-5 h-5 shrink-0" />
                                <span class="text-[11px] leading-tight w-full">{{ $iconMeta['label'] }}</span>
                            </button>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-8 pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors text-sm font-medium">
                        Batal
                    </button>
                    <button type="submit" :disabled="isSubmitting" class="px-4 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors shadow-sm text-sm font-medium shadow-emerald-500/20 disabled:opacity-70 disabled:cursor-not-allowed">
                        <span x-show="!isSubmitting" x-text="modalMode == 'add' ? 'Simpan' : 'Perbarui'"></span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection
