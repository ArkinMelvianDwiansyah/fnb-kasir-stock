@extends('layouts.app')

@section('title', 'Akun Karyawan')

@section('content')
<div x-data="tableAjax('{{ addslashes(request('search')) }}', '')">
<div class="space-y-6" x-data="{ 
    isModalOpen: {{ $errors->any() ? 'true' : 'false' }},
    modalMode: '{{ old('_method') == 'PUT' ? 'edit' : 'add' }}',
    editId: '{{ old('id') ?? '' }}',
    formName: '{{ addslashes(old('name', '')) }}',
    formEmail: '{{ addslashes(old('email', '')) }}',
    formRole: '{{ addslashes(old('role', '')) }}',
    isOwner: false,
    isSubmitting: false,
    openAddModal() {
        this.modalMode = 'add';
        this.editId = null;
        this.formName = '';
        this.formEmail = '';
        this.formRole = '';
        this.isOwner = false;
        this.isModalOpen = true;
        this.isSubmitting = false;
    },
    openEditModal(employee) {
        this.modalMode = 'edit';
        this.editId = employee.id;
        this.formName = employee.name;
        this.formEmail = employee.email;
        this.formRole = employee.roles.length > 0 ? employee.roles[0].name : '';
        this.isOwner = this.formRole === 'Owner';
        this.isModalOpen = true;
        this.isSubmitting = false;
    }
}">
    
    @include('settings.partials.tabs')

    <!-- Filter & Search Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 flex flex-col sm:flex-row items-stretch sm:items-center justify-between gap-3">
        <div class="relative w-full md:max-w-md">
            <label for="employee-search" class="sr-only">Cari karyawan</label>
            <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
            </div>
            <input id="employee-search" type="text" x-model.debounce.500ms="searchQuery"
                   class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm" 
                   placeholder="Cari nama atau email...">
        </div>

        <button type="button" @click="openAddModal()" class="shrink-0 px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 rounded-xl text-sm font-semibold text-white shadow-sm shadow-emerald-500/20 transition-colors inline-flex items-center justify-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            <span>Tambah Karyawan</span>
        </button>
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
                        <th scope="col" class="px-6 py-3.5 font-semibold">Karyawan</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Role</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-center">Status</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    
                    @forelse($employees as $employee)
                    <tr class="transition-colors {{ $employee->is_active ? 'hover:bg-slate-50/70' : 'bg-slate-50/50 opacity-75' }}">
                        <td class="px-6 py-4">
                            <div class="flex items-center gap-3">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center border border-slate-200 shrink-0 text-slate-400 overflow-hidden">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="w-6 h-6 text-slate-400" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 9a3 3 0 100-6 3 3 0 000 6zm-7 9a7 7 0 1114 0H3z" clip-rule="evenodd" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-bold text-slate-800">{{ $employee->name }}</p>
                                    <p class="text-xs text-slate-500 mt-0.5">{{ $employee->email }}</p>
                                </div>
                            </div>
                        </td>
                        <td class="px-6 py-4">
                            @php
                                $roleName = $employee->roles->first()->name ?? 'Tidak Ada';
                                $roleClass = 'bg-slate-100 text-slate-700';
                                if ($roleName === 'Owner') $roleClass = 'bg-purple-100 text-purple-700';
                                elseif ($roleName === 'Admin Toko') $roleClass = 'bg-blue-100 text-blue-700';
                                elseif ($roleName === 'Kasir') $roleClass = 'bg-green-100 text-green-700';
                            @endphp
                            <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold border border-slate-200/80 {{ $roleClass }}">
                                {{ $roleName }}
                            </span>
                        </td>
                        <td class="px-6 py-3.5 text-center">
                            @if($employee->is_active)
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-green-50 text-green-700 border border-green-200">
                                    Aktif
                                </span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-semibold bg-slate-100 text-slate-600">
                                    Nonaktif
                                </span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-2">
                                <button @click="openEditModal({{ json_encode($employee) }})" class="p-2 text-blue-600 hover:bg-blue-50 rounded-lg transition-colors tooltip-btn" title="Edit Profil">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"></path><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"></path></svg>
                                </button>
                                
                                <form action="{{ route('settings.employees.reset-password', $employee->id) }}" method="POST" class="inline-block" onsubmit="event.preventDefault(); if(confirm('Reset password untuk {{ $employee->name }}?')) this.submit();">
                                    @csrf
                                    <button type="submit" class="p-2 text-amber-500 hover:bg-amber-50 rounded-lg transition-colors tooltip-btn" title="Reset Password">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect><path d="M7 11V7a5 5 0 0 1 10 0v4"></path></svg>
                                    </button>
                                </form>

                                @if(!$employee->hasRole('Owner'))
                                <form action="{{ route('settings.employees.toggle-status', $employee->id) }}" method="POST" class="inline-block" onsubmit="event.preventDefault(); if(confirm('Yakin ingin {{ $employee->is_active ? 'menonaktifkan' : 'mengaktifkan kembali' }} akun {{ $employee->name }}?')) this.submit();">
                                    @csrf
                                    <button type="submit" class="p-2 {{ $employee->is_active ? 'text-red-500 hover:bg-red-50' : 'text-emerald-500 hover:bg-emerald-50' }} rounded-lg transition-colors tooltip-btn" title="{{ $employee->is_active ? 'Nonaktifkan Akun' : 'Aktifkan Akun' }}">
                                        @if($employee->is_active)
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M18.36 6.64a9 9 0 1 1-12.73 0"></path><line x1="12" y1="2" x2="12" y2="12"></line></svg>
                                        @else
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v10"></path><path d="M18.36 6.64A9 9 0 1 1 5.64 6.64"></path></svg>
                                        @endif
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="4" class="px-6 py-12 text-center">
                            <div class="flex flex-col items-center justify-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="w-12 h-12 text-slate-300 mb-3" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                                </svg>
                                <h3 class="text-sm font-semibold text-slate-700">Tidak ada data karyawan</h3>
                                <p class="text-xs text-slate-500 mt-1">Belum ada karyawan yang ditambahkan ke sistem.</p>
                            </div>
                        </td>
                    </tr>
                    @endforelse
                    
                </tbody>
            </table>
        </div>
        
        <!-- Pagination -->
        @if($employees->hasPages())
            <div class="p-4 border-t border-slate-200">
                {{ $employees->links() }}
            </div>
            @endif
        </div>
    </div>

    <!-- Modal Tambah/Edit Karyawan -->
    <div x-show="isModalOpen" 
         class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 backdrop-blur-sm"
         x-transition:enter="transition ease-out duration-200"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-150"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         style="display: none;">
        
        <div class="bg-white rounded-2xl w-full max-w-md shadow-xl overflow-hidden" @click.away="isModalOpen = false"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95"
             x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
             x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95">
            
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center bg-slate-50">
                <h3 class="text-lg font-bold text-slate-800" x-text="modalMode == 'add' ? 'Tambah Karyawan Baru' : 'Edit Karyawan'"></h3>
                <button @click="isModalOpen = false" class="text-slate-400 hover:text-slate-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"></line><line x1="6" y1="6" x2="18" y2="18"></line></svg>
                </button>
            </div>

            <form :action="modalMode == 'add' ? '{{ route('settings.employees.store') }}' : '{{ url('settings/employees') }}/' + editId" method="POST" class="px-6 py-4" @submit="isSubmitting = true">
                @csrf
                <input type="hidden" name="_method" value="PUT" x-bind:disabled="modalMode == 'add'">
                
                <div class="space-y-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Nama Lengkap</label>
                        <input type="text" name="name" x-model="formName" required class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm bg-white text-slate-900">
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1">Email</label>
                        <input type="email" name="email" x-model="formEmail" required class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm bg-white text-slate-900">
                    </div>

                    <div x-show="!isOwner">
                        <label class="block text-sm font-medium text-slate-700 mb-1">Role (Hak Akses)</label>
                        <select name="role" x-model="formRole" :required="!isOwner" class="block w-full px-3 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm bg-white text-slate-900">
                            <option value="">Pilih Role...</option>
                            @foreach($availableRoles as $role)
                                <option value="{{ $role }}">{{ $role }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div x-show="isOwner" class="bg-purple-50 text-purple-700 p-3 rounded-lg border border-purple-100 text-sm mt-4 flex items-start gap-2">
                        <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        <p>Role Owner tidak dapat diubah. Anda hanya dapat memperbarui Nama dan Email profil ini.</p>
                    </div>

                    <div x-show="modalMode == 'add'" class="bg-amber-50 text-amber-700 p-3 rounded-lg border border-amber-100 text-sm mt-4">
                        <p class="font-semibold mb-1">Informasi Password:</p>
                        <p>Sistem akan membuatkan password acak secara otomatis. Password tersebut akan ditampilkan di layar setelah akun berhasil disimpan, dan tidak dapat dilihat lagi setelahnya.</p>
                    </div>
                </div>

                <div class="mt-8 pt-4 border-t border-slate-100 flex justify-end gap-3">
                    <button type="button" @click="isModalOpen = false" class="px-4 py-2 bg-white border border-slate-200 text-slate-700 rounded-lg hover:bg-slate-50 transition-colors text-sm font-medium">
                        Batal
                    </button>
                    <button type="submit" :disabled="isSubmitting" class="px-4 py-2 bg-emerald-500 text-white rounded-lg hover:bg-emerald-600 transition-colors shadow-sm text-sm font-medium shadow-emerald-500/20 disabled:opacity-70 disabled:cursor-not-allowed">
                        <span x-show="!isSubmitting" x-text="modalMode == 'add' ? 'Simpan Akun' : 'Perbarui Akun'"></span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>
</div>

@if(session('temp_password'))
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        Swal.fire({
            title: 'Password Sementara',
            html: `
                <div class="mt-2 text-sm text-slate-500 mb-4">
                    Karyawan Anda dapat login menggunakan password berikut. <strong>Harap simpan atau salin sekarang</strong> karena sistem tidak akan menampilkannya lagi. Karyawan akan diminta mengganti password ini saat login pertama kali.
                </div>
                <div class="flex items-center justify-center gap-2">
                    <code class="px-4 py-2 bg-slate-100 text-slate-800 rounded-lg text-lg font-mono border border-slate-200" id="temp-pwd">{{ session('temp_password') }}</code>
                    <button onclick="navigator.clipboard.writeText('{{ session('temp_password') }}'); Swal.showValidationMessage('Tersalin!');" class="p-2 text-emerald-600 hover:bg-emerald-50 rounded-lg border border-emerald-200 transition-colors" title="Salin ke Clipboard">
                        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="9" y="9" width="13" height="13" rx="2" ry="2"></rect><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path></svg>
                    </button>
                </div>
            `,
            icon: 'info',
            confirmButtonText: 'Saya Sudah Menyalinnya',
            confirmButtonColor: '#10b981',
            allowOutsideClick: false,
            allowEscapeKey: false
        });
    });
</script>
@endif

@endsection
