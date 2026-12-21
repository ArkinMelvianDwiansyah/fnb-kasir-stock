@extends('layouts.app')

@section('title', 'Denah Meja')

@section('content')
<div class="space-y-6" x-data="{
    isModalOpen: {{ $errors->any() ? 'true' : 'false' }},
    modalMode: '{{ old('_method') === 'PUT' ? 'edit' : 'add' }}',
    editId: '{{ old('id', '') }}',
    formCode: '{{ addslashes(old('code', '')) }}',
    formName: '{{ addslashes(old('name', '')) }}',
    formZone: '{{ addslashes(old('zone', 'Indoor')) }}',
    formCapacity: '{{ old('capacity', 4) }}',
    formSortOrder: '{{ old('sort_order', 0) }}',
    formIsActive: true,
    openAddModal() {
        this.modalMode = 'add';
        this.editId = null;
        this.formCode = '';
        this.formName = '';
        this.formZone = 'Indoor';
        this.formCapacity = 4;
        this.formSortOrder = 0;
        this.formIsActive = true;
        this.isModalOpen = true;
    },
    openEditModal(table) {
        this.modalMode = 'edit';
        this.editId = table.id;
        this.formCode = table.code;
        this.formName = table.name;
        this.formZone = table.zone;
        this.formCapacity = table.capacity;
        this.formSortOrder = table.sort_order ?? 0;
        this.formIsActive = Boolean(table.is_active);
        this.isModalOpen = true;
    }
}">

    <!-- Header -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Denah Meja &amp; Open Bill</h1>
            <p class="text-sm text-slate-600 mt-1">Pantau status meja kosong, terisi, dan reservasi secara real-time lalu lanjutkan order langsung ke kasir.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('pos.index') }}" class="px-3.5 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-sm font-semibold text-slate-700 transition-colors inline-flex items-center gap-2">
                <svg class="w-4 h-4 text-sky-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/></svg>
                Buka Kasir
            </a>
            @if($canManageTables)
            <button type="button" @click="openAddModal()" class="px-4 py-2.5 bg-sky-600 hover:bg-sky-700 rounded-xl text-sm font-semibold text-white shadow-sm shadow-sky-600/20 transition-colors inline-flex items-center gap-2">
                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                Tambah Meja
            </button>
            @endif
        </div>
    </div>

    <!-- Bento KPI Summary -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <p class="text-xs font-semibold text-slate-500">Total Meja Aktif</p>
            <p class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">{{ $stats['total'] }}</p>
            <p class="text-xs text-slate-400 mt-0.5">{{ $zones->count() }} area / zona</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-slate-500">Meja Kosong</p>
                <span class="w-2.5 h-2.5 rounded-full bg-green-500"></span>
            </div>
            <p class="text-2xl font-extrabold text-green-700 tabular-nums mt-1">{{ $stats['available'] }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Siap menerima tamu</p>
        </div>
        <div class="bg-white rounded-2xl border border-sky-200/90 p-4">
            <div class="flex items-center justify-between">
                <p class="text-xs font-semibold text-sky-700">Terisi (Open Bill)</p>
                <span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span>
            </div>
            <p class="text-2xl font-extrabold text-sky-700 tabular-nums mt-1">{{ $stats['occupied'] }}</p>
            <p class="text-xs text-slate-500 mt-0.5">{{ $stats['reserved'] }} meja reservasi</p>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200/80 p-4">
            <p class="text-xs font-semibold text-slate-500">Tagihan Berjalan</p>
            <p class="text-2xl font-extrabold text-slate-900 tabular-nums mt-1">Rp {{ number_format($stats['active_revenue'], 0, ',', '.') }}</p>
            <p class="text-xs text-slate-400 mt-0.5">Belum dibayar (Open Bill)</p>
        </div>
    </div>

    <!-- Zone Filter & Legend Bar -->
    <div class="bg-white p-3.5 rounded-2xl border border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('tables.index') }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition-colors {{ $zoneFilter === '' ? 'bg-sky-600 text-white border-sky-600' : 'bg-[#F8FAFC] text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                Semua Zona
            </a>
            @foreach($zones as $zone)
            <a href="{{ route('tables.index', ['zone' => $zone]) }}"
               class="px-3.5 py-1.5 rounded-xl text-xs font-semibold border transition-colors {{ $zoneFilter === $zone ? 'bg-sky-600 text-white border-sky-600' : 'bg-[#F8FAFC] text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                {{ $zone }}
            </a>
            @endforeach
        </div>

        <div class="flex flex-wrap items-center gap-3 text-xs font-medium text-slate-600">
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-green-500"></span> Kosong</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-sky-500"></span> Terisi</span>
            <span class="inline-flex items-center gap-1.5"><span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Reservasi</span>
        </div>
    </div>

    <!-- Floor Plan Grid Grouped by Zone -->
    @php
        $groupedTables = $tables->groupBy('zone');
    @endphp

    @forelse($groupedTables as $zoneName => $zoneTables)
    <section class="space-y-3">
        <div class="flex items-center justify-between">
            <h2 class="text-sm font-bold uppercase tracking-wider text-slate-500">{{ $zoneName }}</h2>
            <span class="text-xs font-semibold text-slate-400 tabular-nums">{{ $zoneTables->count() }} meja</span>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 2xl:grid-cols-4 gap-4">
            @foreach($zoneTables as $table)
            @php
                $bill = $table->activeOpenBill;
                $status = $table->effective_status;
                $elapsedMinutes = $bill && $bill->created_at ? max(0, (int) $bill->created_at->diffInMinutes(now())) : 0;
                $itemsQty = $bill ? round((float) $bill->items->sum('qty'), 2) : 0;
                $unprintedQty = $bill ? round((float) $bill->unprinted_items_count, 2) : 0;
            @endphp
            <article class="rounded-2xl border p-4 flex flex-col justify-between transition-all {{ !$table->is_active ? 'bg-slate-50 border-slate-200 opacity-65' : ($status === 'occupied' ? 'bg-sky-50/40 border-sky-300 shadow-xs' : ($status === 'reserved' ? 'bg-amber-50/40 border-amber-300' : 'bg-white border-slate-200/80 hover:border-sky-300 hover:shadow-sm')) }}">
                <div>
                    <!-- Card Header -->
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2.5 min-w-0">
                            <div class="h-11 min-w-11 px-2 rounded-xl flex items-center justify-center font-extrabold text-xs whitespace-nowrap shrink-0 {{ $status === 'occupied' ? 'bg-sky-600 text-white shadow-sm shadow-sky-600/20' : ($status === 'reserved' ? 'bg-amber-500 text-white' : 'bg-[#F4F6F9] text-slate-800 border border-slate-200') }}">
                                {{ $table->code }}
                            </div>
                            <div class="min-w-0">
                                <h3 class="text-sm font-bold text-slate-900 truncate">{{ $table->name }}</h3>
                                <p class="text-xs text-slate-500 flex items-center gap-1 mt-0.5 whitespace-nowrap">
                                    <svg class="w-3.5 h-3.5 text-slate-400 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/></svg>
                                    <span>{{ $table->capacity }} kursi</span>
                                </p>
                            </div>
                        </div>

                        <div class="flex items-center gap-1 shrink-0">
                            @if(!$table->is_active)
                                <span class="px-2 py-0.5 rounded-md text-[11px] font-bold bg-slate-200 text-slate-600 whitespace-nowrap">Nonaktif</span>
                            @elseif($status === 'occupied')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-sky-100 text-sky-800 border border-sky-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-sky-600"></span>
                                    Terisi
                                </span>
                            @elseif($status === 'reserved')
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-amber-100 text-amber-800 border border-amber-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-amber-500"></span>
                                    Reservasi
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-green-50 text-green-700 border border-green-200 whitespace-nowrap">
                                    <span class="w-1.5 h-1.5 rounded-full bg-green-500"></span>
                                    Kosong
                                </span>
                            @endif
                        </div>
                    </div>

                    <!-- Active Open Bill Body -->
                    @if($bill)
                    <div class="mt-3.5 p-3 rounded-xl bg-white border border-sky-200/80 space-y-1.5 text-xs">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 truncate">{{ $bill->guest_name ?: 'Tamu Umum' }}</span>
                            <span class="text-[11px] font-semibold text-slate-500 tabular-nums shrink-0">{{ $elapsedMinutes }} mnt</span>
                        </div>
                        <div class="flex items-center justify-between text-slate-500">
                            <span class="truncate">{{ $bill->bill_number }}</span>
                            <span class="font-semibold text-slate-700 tabular-nums shrink-0">{{ $itemsQty }} item</span>
                        </div>
                        <div class="flex items-center justify-between pt-1.5 border-t border-slate-100">
                            <span class="text-slate-500 font-medium">Tagihan</span>
                            <span class="text-sm font-extrabold text-sky-700 tabular-nums">Rp {{ number_format($bill->grand_total, 0, ',', '.') }}</span>
                        </div>
                        @if($unprintedQty > 0)
                        <div class="pt-1">
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[10.5px] font-bold bg-amber-50 text-amber-800 border border-amber-200">
                                {{ $unprintedQty }} item belum cetak dapur
                            </span>
                        </div>
                        @endif
                    </div>
                    @else
                    <div class="mt-3.5 py-3 px-3 rounded-xl bg-[#F8FAFC] border border-dashed border-slate-200 text-xs text-slate-500">
                        {{ $status === 'reserved' ? 'Meja ditandai untuk tamu reservasi.' : 'Belum ada pesanan aktif di meja ini.' }}
                    </div>
                    @endif
                </div>

                <!-- Card Footer Actions -->
                <div class="mt-3.5 pt-3 border-t border-slate-100 flex items-center justify-between gap-1.5">
                    @if($bill)
                        <a href="{{ route('pos.index', ['bill_id' => $bill->id]) }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl bg-sky-600 hover:bg-sky-700 text-white text-xs font-bold whitespace-nowrap transition-colors">
                            Buka / Bayar
                        </a>
                        <a href="{{ route('open-bills.kitchen-ticket', ['openBill' => $bill->id, 'mode' => $unprintedQty > 0 ? 'new' : 'all']) }}"
                           target="_blank"
                           class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-700 text-xs font-semibold whitespace-nowrap transition-colors"
                           title="Cetak Struk Dapur">
                            Dapur
                        </a>
                    @elseif($table->is_active)
                        <a href="{{ route('pos.index', ['table_id' => $table->id]) }}"
                           class="flex-1 inline-flex items-center justify-center gap-1.5 px-2.5 py-2 rounded-xl bg-sky-50 hover:bg-sky-600 text-sky-700 hover:text-white border border-sky-200 hover:border-sky-600 text-xs font-bold whitespace-nowrap transition-colors">
                            Buat Order
                        </a>
                        <form action="{{ route('tables.status', $table->id) }}" method="POST" class="shrink-0">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="status" value="{{ $status === 'reserved' ? 'available' : 'reserved' }}">
                            <button type="submit"
                                    class="px-2.5 py-2 rounded-xl bg-white border border-slate-200 hover:bg-slate-50 text-slate-600 text-xs font-semibold whitespace-nowrap transition-colors"
                                    title="{{ $status === 'reserved' ? 'Tandai Kosong' : 'Tandai Reservasi' }}">
                                {{ $status === 'reserved' ? 'Kosongkan' : 'Reservasi' }}
                            </button>
                        </form>
                    @endif

                    @if($canManageTables)
                        <div class="flex items-center gap-0.5 shrink-0">
                            <button type="button"
                                    @click="openEditModal({{ json_encode($table->only(['id', 'code', 'name', 'zone', 'capacity', 'sort_order', 'is_active'])) }})"
                                    class="p-1.5 text-slate-400 hover:text-sky-600 hover:bg-sky-50 rounded-lg transition-colors"
                                    title="Edit Meja" aria-label="Edit Meja {{ $table->code }}">
                                <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                            </button>
                            @if(!$bill)
                            <form action="{{ route('tables.destroy', $table->id) }}" method="POST" onsubmit="event.preventDefault(); confirmDelete(this, 'Meja {{ $table->code }}');">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="p-1.5 text-slate-400 hover:text-red-600 hover:bg-red-50 rounded-lg transition-colors" title="Hapus Meja" aria-label="Hapus Meja {{ $table->code }}">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="3 6 5 6 21 6"/><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/></svg>
                                </button>
                            </form>
                            @endif
                        </div>
                    @endif
                </div>
            </article>
            @endforeach
        </div>
    </section>
    @empty
    <div class="bg-white rounded-2xl border border-slate-200/80 p-12 text-center">
        <p class="text-base font-bold text-slate-800">Belum ada data meja</p>
        <p class="text-sm text-slate-500 mt-1">Tambahkan meja pertama untuk mulai memantau status lantai cafe &amp; resto.</p>
    </div>
    @endforelse

    @if($canManageTables)
    <!-- Modal Add / Edit Table -->
    <div x-show="isModalOpen"
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/40 backdrop-blur-xs"
         x-transition.opacity
         style="display: none;">
        <div class="bg-white rounded-2xl w-full max-w-md shadow-xl overflow-hidden mx-4" @click.away="isModalOpen = false">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-[#F8FAFC]">
                <h3 class="text-base font-bold text-slate-900" x-text="modalMode === 'add' ? 'Tambah Meja Baru' : 'Edit Meja'"></h3>
                <button type="button" @click="isModalOpen = false" class="text-slate-400 hover:text-slate-700" aria-label="Tutup">
                    <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>
            </div>

            <form :action="modalMode === 'add' ? '{{ route('tables.store') }}' : '{{ url('tables') }}/' + editId" method="POST" class="p-6 space-y-4">
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="modalMode === 'add'">
                <input type="hidden" name="id" :value="editId">

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kode Meja</label>
                        <input type="text" name="code" x-model="formCode" required maxlength="20" placeholder="M-01" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm uppercase">
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Kapasitas (Kursi)</label>
                        <input type="number" name="capacity" x-model="formCapacity" required min="1" max="50" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1">Nama Meja</label>
                    <input type="text" name="name" x-model="formName" required maxlength="60" placeholder="Meja Indoor 01" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                </div>

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Area / Zona</label>
                        <input type="text" name="zone" x-model="formZone" required maxlength="40" list="zone-presets" placeholder="Indoor" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                        <datalist id="zone-presets">
                            <option value="Indoor">
                            <option value="Outdoor">
                            <option value="VIP">
                            <option value="Bar">
                            <option value="Lantai 2">
                        </datalist>
                    </div>
                    <div>
                        <label class="block text-sm font-semibold text-slate-700 mb-1">Urutan Tampil</label>
                        <input type="number" name="sort_order" x-model="formSortOrder" min="0" max="999" class="block w-full px-3 py-2 border border-slate-200 rounded-xl focus:ring-2 focus:ring-sky-500 text-sm">
                    </div>
                </div>

                <div x-show="modalMode === 'edit'" class="flex items-center gap-2 pt-1">
                    <input type="hidden" name="is_active" value="0">
                    <input id="table-active-check" type="checkbox" name="is_active" value="1" x-model="formIsActive" class="w-4 h-4 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                    <label for="table-active-check" class="text-sm font-medium text-slate-700">Meja Aktif &amp; Tampil di Kasir</label>
                </div>

                <div class="pt-4 border-t border-slate-100 flex justify-end gap-2">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-xl hover:bg-slate-50 text-sm font-semibold">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-semibold shadow-sm">
                        <span x-text="modalMode === 'add' ? 'Simpan Meja' : 'Perbarui Meja'"></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
    @endif
</div>
@endsection
