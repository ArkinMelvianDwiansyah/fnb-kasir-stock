@extends('layouts.app')

@section('title', 'Varian & Topping')

@section('content')
<div class="space-y-6" x-data="{
    isModalOpen: false,
    modalMode: 'add',
    editId: null,
    formName: '',
    formSelectionType: 'single',
    formIsRequired: false,
    formSortOrder: 0,
    formOptions: [{ id: null, name: '', price_delta: 0 }],
    formProductIds: [],
    openAddModal() {
        this.modalMode = 'add';
        this.editId = null;
        this.formName = '';
        this.formSelectionType = 'single';
        this.formIsRequired = false;
        this.formSortOrder = 0;
        this.formOptions = [
            { id: null, name: '', price_delta: 0 },
            { id: null, name: '', price_delta: 0 }
        ];
        this.formProductIds = [];
        this.isModalOpen = true;
    },
    openEditModal(group) {
        this.modalMode = 'edit';
        this.editId = group.id;
        this.formName = group.name;
        this.formSelectionType = group.selection_type;
        this.formIsRequired = Boolean(group.is_required);
        this.formSortOrder = group.sort_order ?? 0;
        this.formOptions = (group.options && group.options.length > 0)
            ? group.options.map(o => ({ id: o.id, name: o.name, price_delta: Number(o.price_delta || 0) }))
            : [{ id: null, name: '', price_delta: 0 }];
        this.formProductIds = (group.products || []).map(p => String(p.id));
        this.isModalOpen = true;
    },
    addOptionRow() {
        this.formOptions.push({ id: null, name: '', price_delta: 0 });
    },
    removeOptionRow(idx) {
        if (this.formOptions.length <= 1) return;
        this.formOptions.splice(idx, 1);
    },
    toggleAllProducts(allIds, checked) {
        this.formProductIds = checked ? allIds.map(id => String(id)) : [];
    }
}">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Varian &amp; Topping (Modifier)</h1>
            <p class="text-sm text-slate-600 mt-1">Atur opsi kustomisasi menu seperti Suhu (Hot/Ice), Ukuran (Regular/Large), Extra Shot, atau Oat Milk.</p>
        </div>

        <button type="button" @click="openAddModal()" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-700 rounded-xl text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition-colors inline-flex items-center gap-2">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
            Tambah Grup Varian
        </button>
    </div>

    <!-- Modifier Groups Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
        @forelse($modifierGroups as $group)
        <article class="bg-white rounded-2xl border border-slate-200/80 p-5 flex flex-col justify-between">
            <div>
                <div class="flex items-start justify-between gap-3">
                    <div class="min-w-0">
                        <h2 class="text-base font-bold text-slate-900 truncate">{{ $group->name }}</h2>
                        <div class="flex flex-wrap items-center gap-1.5 mt-1.5">
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $group->selection_type === 'single' ? 'bg-sky-50 text-sky-700 border border-sky-200' : 'bg-indigo-50 text-indigo-700 border border-indigo-200' }}">
                                {{ $group->selection_type === 'single' ? 'Pilih 1 (Single)' : 'Pilih Banyak (Multi)' }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold {{ $group->is_required ? 'bg-amber-50 text-amber-800 border border-amber-200' : 'bg-slate-100 text-slate-600' }}">
                                {{ $group->is_required ? 'Wajib' : 'Opsional' }}
                            </span>
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-50 text-slate-600 border border-slate-200 tabular-nums">
                                {{ $group->products_count }} menu
                            </span>
                        </div>
                    </div>

                    <div class="flex items-center gap-1 shrink-0">
                        <button type="button"
                                @click="openEditModal({{ json_encode([
                                    'id' => $group->id,
                                    'name' => $group->name,
                                    'selection_type' => $group->selection_type,
                                    'is_required' => $group->is_required,
                                    'sort_order' => $group->sort_order,
                                    'options' => $group->options->map(fn ($o) => ['id' => $o->id, 'name' => $o->name, 'price_delta' => (float) $o->price_delta])->values(),
                                    'products' => $group->products->map(fn ($p) => ['id' => $p->id])->values(),
                                ]) }})"
                                class="p-2 text-sky-600 hover:bg-sky-50 rounded-lg transition-colors"
                                title="Edit Grup Varian">
                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                        </button>
                        <form action="{{ route('modifiers.destroy', $group->id) }}" method="POST" onsubmit="event.preventDefault(); confirmDelete(this, 'Grup varian {{ $group->name }}');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Grup Varian">
                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                            </button>
                        </form>
                    </div>
                </div>

                <!-- Options List -->
                <div class="mt-4 divide-y divide-slate-100 border border-slate-100 rounded-xl bg-[#F8FAFC] px-3">
                    @foreach($group->options as $opt)
                    <div class="py-2 flex items-center justify-between gap-2 text-sm">
                        <span class="font-medium text-slate-800">{{ $opt->name }}</span>
                        <span class="text-xs font-bold tabular-nums {{ (float) $opt->price_delta > 0 ? 'text-sky-700' : 'text-slate-400' }}">
                            {{ (float) $opt->price_delta > 0 ? '+Rp ' . number_format($opt->price_delta, 0, ',', '.') : 'Gratis' }}
                        </span>
                    </div>
                    @endforeach
                </div>
            </div>

            @if($group->products->count() > 0)
            <div class="mt-4 pt-3 border-t border-slate-100">
                <p class="text-[11px] font-semibold text-slate-400 uppercase tracking-wider mb-1.5">Diterapkan pada menu:</p>
                <div class="flex flex-wrap gap-1">
                    @foreach($group->products->take(4) as $p)
                        <span class="px-2 py-0.5 rounded-md bg-slate-100 text-slate-700 text-[11px] font-medium">{{ $p->name }}</span>
                    @endforeach
                    @if($group->products->count() > 4)
                        <span class="px-2 py-0.5 rounded-md bg-sky-50 text-sky-700 text-[11px] font-semibold">+{{ $group->products->count() - 4 }} lainnya</span>
                    @endif
                </div>
            </div>
            @endif
        </article>
        @empty
        <div class="col-span-full bg-white rounded-2xl border border-slate-200/80 p-12 text-center">
            <p class="text-base font-bold text-slate-800">Belum ada grup varian atau topping</p>
            <p class="text-sm text-slate-500 mt-1">Buat grup seperti Suhu, Ukuran, atau Topping untuk memperkaya pilihan menu di kasir.</p>
        </div>
        @endforelse
    </div>

    <!-- Modal Add / Edit Modifier Group -->
    <div x-show="isModalOpen"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs"
         x-transition.opacity
         style="display: none;">
        <div class="bg-white rounded-2xl w-full max-w-xl max-h-[90vh] flex flex-col shadow-xl overflow-hidden mx-4" @click.away="isModalOpen = false">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-[#F8FAFC] shrink-0">
                <h3 class="text-base font-bold text-slate-900" x-text="modalMode === 'add' ? 'Tambah Grup Varian / Topping' : 'Edit Grup Varian / Topping'"></h3>
                <button type="button" @click="isModalOpen = false" class="text-slate-400 hover:text-slate-700" aria-label="Tutup">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form :action="modalMode === 'add' ? '{{ route('modifiers.store') }}' : '{{ url('modifiers') }}/' + editId" method="POST" class="p-6 overflow-y-auto space-y-5">
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="modalMode === 'add'">

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Grup</label>
                        <input type="text" name="name" x-model="formName" required maxlength="80" placeholder="Misal: Ukuran / Topping" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Tipe Pilihan</label>
                        <select name="selection_type" x-model="formSelectionType" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                            <option value="single">Pilih 1 Saja (Single)</option>
                            <option value="multiple">Bisa Pilih Banyak (Multiple)</option>
                        </select>
                    </div>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3 bg-[#F8FAFC] p-3 rounded-xl border border-slate-200/80">
                    <label class="inline-flex items-center gap-2 text-sm font-medium text-slate-700 cursor-pointer">
                        <input type="hidden" name="is_required" value="0">
                        <input type="checkbox" name="is_required" value="1" x-model="formIsRequired" class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                        <span>Wajib dipilih kasir saat menambah menu</span>
                    </label>
                    <div class="flex items-center gap-2">
                        <label class="text-xs font-semibold text-slate-500">Urutan</label>
                        <input type="number" name="sort_order" x-model="formSortOrder" min="0" max="999" class="w-20 px-2.5 py-1 border border-slate-200 rounded-lg bg-white text-xs font-semibold">
                    </div>
                </div>

                <!-- Dynamic Options Repeater -->
                <div class="space-y-2.5">
                    <div class="flex items-center justify-between">
                        <label class="text-sm font-bold text-slate-800">Daftar Pilihan &amp; Tambahan Harga</label>
                        <button type="button" @click="addOptionRow()" class="px-2.5 py-1 rounded-lg bg-sky-50 text-sky-700 hover:bg-sky-100 text-xs font-semibold border border-sky-200">
                            + Tambah Opsi
                        </button>
                    </div>

                    <div class="space-y-2">
                        <template x-for="(opt, idx) in formOptions" :key="idx">
                            <div class="flex items-center gap-2">
                                <input type="hidden" :name="'options[' + idx + '][id]'" :value="opt.id || ''">
                                <input type="text"
                                       :name="'options[' + idx + '][name]'"
                                       x-model="opt.name"
                                       required
                                       maxlength="80"
                                       placeholder="Nama opsi (misal: Oat Milk)"
                                       class="flex-1 px-3 py-2 border border-slate-200 rounded-xl text-sm focus:ring-2 focus:ring-sky-500">
                                <div class="relative w-36 shrink-0">
                                    <span class="absolute inset-y-0 left-0 pl-2.5 flex items-center text-xs font-semibold text-slate-400">+Rp</span>
                                    <input type="number"
                                           :name="'options[' + idx + '][price_delta]'"
                                           x-model="opt.price_delta"
                                           min="0"
                                           step="500"
                                           placeholder="0"
                                           class="w-full pl-9 pr-2.5 py-2 border border-slate-200 rounded-xl text-sm font-semibold tabular-nums focus:ring-2 focus:ring-sky-500">
                                </div>
                                <button type="button"
                                        @click="removeOptionRow(idx)"
                                        :disabled="formOptions.length <= 1"
                                        class="p-2 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg disabled:opacity-30"
                                        aria-label="Hapus Opsi">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                                </button>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Attach to Menus -->
                @if($products->count() > 0)
                <div class="space-y-2">
                    <div class="flex items-center justify-between">
                        <label class="text-sm font-bold text-slate-800">Terapkan ke Menu</label>
                        <div class="flex items-center gap-2 text-xs">
                            <button type="button" @click="toggleAllProducts({{ json_encode($products->pluck('id')->all()) }}, true)" class="font-semibold text-sky-600 hover:underline">Pilih Semua</button>
                            <span class="text-slate-300">|</span>
                            <button type="button" @click="toggleAllProducts([], false)" class="font-semibold text-slate-500 hover:underline">Kosongkan</button>
                        </div>
                    </div>
                    <div class="max-h-40 overflow-y-auto grid grid-cols-1 sm:grid-cols-2 gap-1.5 p-3 rounded-xl border border-slate-200 bg-[#F8FAFC]">
                        @foreach($products as $prod)
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-slate-700 cursor-pointer py-0.5">
                            <input type="checkbox" name="product_ids[]" value="{{ $prod->id }}" x-model="formProductIds" class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                            <span class="truncate">{{ $prod->name }}</span>
                        </label>
                        @endforeach
                    </div>
                </div>
                @endif

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 text-sm font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-semibold shadow-sm">
                        <span x-text="modalMode === 'add' ? 'Simpan Grup' : 'Perbarui Grup'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
