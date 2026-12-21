@extends('layouts.app')

@section('title', 'Daftar Pelanggan')

@section('content')
<div x-data="tableAjax('{{ addslashes(request('search')) }}')">
<div class="space-y-6" x-data="{ 
    isModalOpen: {{ $errors->any() ? 'true' : 'false' }}, 
    modalMode: '{{ old('_method') == 'PUT' ? 'edit' : 'add' }}',
    editId: '{{ old('id') ?? '' }}',
    formName: '{{ addslashes(old('name', '')) }}',
    formNik: '{{ addslashes(old('nik', '')) }}',
    formPhone: '{{ addslashes(old('phone', '')) }}',
    formEmail: '{{ addslashes(old('email', '')) }}',
    formAddress: '{{ addslashes(old('address', '')) }}',
    formNotes: '{{ addslashes(old('notes', '')) }}',
    formIsActive: {{ old('is_active') ? 'true' : (old('_token') ? 'false' : 'true') }},
    isSubmitting: false,
    openAddModal() {
        this.modalMode = 'add';
        this.editId = null;
        this.formName = '';
        this.formNik = '';
        this.formPhone = '';
        this.formEmail = '';
        this.formAddress = '';
        this.formNotes = '';
        this.formIsActive = true;
        this.isModalOpen = true;
        this.isSubmitting = false;
    },
    openEditModal(customer) {
        this.modalMode = 'edit';
        this.editId = customer.id;
        this.formName = customer.name;
        this.formNik = customer.nik || '';
        this.formPhone = customer.phone || '';
        this.formEmail = customer.email || '';
        this.formAddress = customer.address || '';
        this.formNotes = customer.notes || '';
        this.formIsActive = customer.is_active;
        this.isModalOpen = true;
        this.isSubmitting = false;
    }
}">
    
    <!-- Flash Messages (Dihapus karena pindah ke app.blade.php) -->

    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Manajemen Pelanggan</h1>
            <p class="text-sm text-slate-600 mt-1">Kelola data pelanggan untuk dicatat pada riwayat transaksi.</p>
        </div>

        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('settings.customers.imports.export') }}" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl font-semibold text-sm text-slate-700 hover:bg-slate-50 transition-colors shrink-0">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"></path></svg>
                Export
            </a>
            
            @hasrole('Owner|Admin Toko')
            <a href="{{ route('settings.customers.imports.index') }}" class="inline-flex items-center justify-center gap-2 px-3.5 py-2.5 bg-white border border-slate-200 rounded-xl font-semibold text-sm text-slate-700 hover:bg-slate-50 transition-colors shrink-0">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-4l-4 4m0 0l-4-4m4 4V4"></path></svg>
                Import
            </a>
            @endhasrole

            <button type="button" @click="openAddModal()" class="inline-flex items-center justify-center gap-2 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 rounded-xl font-semibold text-sm text-white shadow-sm shadow-emerald-500/20 transition-colors shrink-0">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4" /></svg>
                Tambah Pelanggan
            </button>
        </div>
    </div>

    <!-- Filter Card -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
        <form @submit.prevent>
            <div class="relative w-full md:max-w-md">
                <label for="customer-search" class="sr-only">Cari pelanggan</label>
                <div class="absolute inset-y-0 left-0 flex items-center pl-3.5 pointer-events-none text-slate-400">
                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-5.197-5.197m0 0A7.5 7.5 0 105.196 5.196a7.5 7.5 0 0010.607 10.607z" />
                    </svg>
                </div>
                <input id="customer-search" type="text" x-model.debounce.500ms="searchQuery" class="bg-[#F8FAFC] border border-slate-200 text-slate-900 placeholder-slate-400 text-sm rounded-xl focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 block w-full pl-10 pr-3 py-2.5" placeholder="Cari nama, email, atau telepon...">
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
                        <th scope="col" class="px-6 py-3.5 font-semibold">Pelanggan</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">NIK</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Kontak</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Status</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($customers as $customer)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-6 py-3.5">
                            <p class="font-bold text-slate-900">{{ $customer->name }}</p>
                            <p class="text-xs text-slate-500 mt-0.5 truncate max-w-[200px]">{{ $customer->address ?? '-' }}</p>
                        </td>
                        <td class="px-6 py-3.5">
                            @if($customer->nik)
                                <p class="text-slate-600 font-mono text-xs">{{ substr($customer->nik, 0, 4) . str_repeat('*', 8) . substr($customer->nik, -4) }}</p>
                            @else
                                <p class="text-slate-400 text-xs">-</p>
                            @endif
                        </td>
                        <td class="px-6 py-3.5">
                            <p class="text-slate-700">{{ $customer->phone ?? '-' }}</p>
                            <p class="text-xs text-slate-500">{{ $customer->email ?? '-' }}</p>
                        </td>
                        <td class="px-6 py-3.5">
                            @if($customer->is_active)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-green-50 text-green-700 border border-green-200">Aktif</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600">Nonaktif</span>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-right">
                            <div class="flex justify-end gap-1.5">
                                <a href="{{ route('customers.show', $customer->id) }}" class="p-2 text-indigo-600 hover:bg-indigo-50 rounded-lg transition-colors tooltip-btn" title="Detail" aria-label="Detail Pelanggan">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                </a>
                                <button type="button" @click="openEditModal({{ json_encode($customer) }})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors tooltip-btn" title="Edit" aria-label="Edit Pelanggan">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>
                                <form action="{{ route('customers.destroy', $customer->id) }}" method="POST" class="inline-block" onsubmit="event.preventDefault(); confirmDelete(this, 'Pelanggan {{ $customer->name }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="p-2 text-red-600 hover:bg-red-50 rounded-lg transition-colors tooltip-btn" title="Hapus" aria-label="Hapus Pelanggan">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><polyline points="3 6 5 6 21 6"></polyline><path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2-2v2"></path><line x1="10" y1="11" x2="10" y2="17"></line><line x1="14" y1="11" x2="14" y2="17"></line></svg>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-10 text-center text-slate-500">
                            Belum ada pelanggan terdaftar.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($customers->hasPages())
        <div class="px-6 py-4 border-t border-slate-200/80 bg-[#F8FAFC]">
            {{ $customers->links() }}
        </div>
        @endif
        </div>
    </div>

    <!-- Modal Form (Create/Edit) -->
    <div x-show="isModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm p-4"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-2xl w-full max-w-lg shadow-xl overflow-hidden max-h-[90vh] flex flex-col" @click.away="isModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50 shrink-0">
                <h3 class="text-lg font-bold text-slate-800" x-text="modalMode == 'add' ? 'Tambah Pelanggan' : 'Edit Pelanggan'"></h3>
                <button @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>

            <!-- Formulir dinamis berdasarkan mode -->
            <form :action="modalMode == 'add' ? '{{ route('customers.store') }}' : '{{ url('customers') }}/' + editId" method="POST" class="flex flex-col flex-1 overflow-hidden" @submit="isSubmitting = true">
                @csrf
                <!-- Mengubah x-if menjadi disabled binding -->
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="modalMode == 'add'">
                <input type="hidden" name="id" x-bind:value="editId">
                
                <div class="px-6 py-4 overflow-y-auto space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nama Pelanggan <span class="text-red-500">*</span></label>
                            <input type="text" name="name" x-model="formName" required class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">NIK (KTP)</label>
                            <input type="text" name="nik" x-model="formNik" maxlength="16" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm font-mono" placeholder="16 digit angka">
                        </div>
                    </div>
                    
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Nomor Telepon</label>
                            <input type="text" name="phone" x-model="formPhone" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                            <input type="email" name="email" x-model="formEmail" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                        </div>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Alamat</label>
                        <textarea name="address" x-model="formAddress" rows="2" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm"></textarea>
                    </div>

                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Catatan</label>
                        <textarea name="notes" x-model="formNotes" rows="2" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm"></textarea>
                    </div>

                    <div class="flex items-center gap-2 mt-2">
                        <input type="checkbox" name="is_active" id="is_active" x-model="formIsActive" value="1" class="rounded border-slate-300 text-emerald-500 focus:ring-emerald-500">
                        <label for="is_active" class="text-sm text-slate-700">Pelanggan Aktif</label>
                    </div>
                </div>

                <div class="px-6 py-4 border-t border-slate-100 flex justify-end gap-3 bg-slate-50 shrink-0">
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
