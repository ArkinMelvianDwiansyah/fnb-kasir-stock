@extends('layouts.app')

@section('title', 'Metode Pembayaran')

@section('content')
<div class="space-y-6">
    
    @include('settings.partials.tabs')
    
    <!-- Flash Messages -->
    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg flex items-center gap-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        {{ session('success') }}
    </div>
    @endif
    
    @if(session('error'))
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg flex items-center gap-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="15" y1="9" x2="9" y2="15"></line><line x1="9" y1="9" x2="15" y2="15"></line></svg>
        {{ session('error') }}
    </div>
    @endif

    @if($errors->any())
    <div class="bg-red-50 border border-red-200 text-red-700 px-4 py-3 rounded-lg flex flex-col gap-1">
        <div class="flex items-center gap-2 font-semibold">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
            Terdapat Kesalahan:
        </div>
        <ul class="list-disc list-inside ml-7 text-sm">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 items-start">
        <!-- Kolom Kiri: Transfer (Rekening Bank) -->
        <div class="space-y-6">
            <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
                <div class="px-6 py-3.5 bg-[#F8FAFC] border-b border-slate-200/80 flex justify-between items-center">
                    <div class="flex items-center gap-2.5">
                        <div class="w-7 h-7 rounded-lg bg-blue-100 flex items-center justify-center">
                            <svg class="w-3.5 h-3.5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="2" y="5" width="20" height="14" rx="2"></rect><line x1="2" y1="10" x2="22" y2="10"></line></svg>
                        </div>
                        <h3 class="text-sm font-bold text-slate-800">Daftar Rekening Bank (Transfer)</h3>
                    </div>
                </div>
                
                <div class="p-0">
                    @forelse($store->bankAccounts as $account)
                        <div class="p-5 border-b border-slate-100 last:border-0 hover:bg-slate-50 flex items-start justify-between group transition-colors">
                            <div class="flex items-start gap-4">
                                <div class="w-10 h-10 rounded-full bg-slate-100 flex items-center justify-center font-bold text-slate-500 shrink-0">
                                    {{ substr($account->bank_name, 0, 2) }}
                                </div>
                                <div>
                                    <div class="flex items-center gap-2">
                                        <h4 class="font-bold text-slate-800">{{ $account->bank_name }}</h4>
                                        @if($account->is_primary)
                                            <span class="px-2 py-0.5 rounded-md text-[10px] font-bold bg-green-100 text-green-700 uppercase tracking-wide">Utama</span>
                                        @endif
                                    </div>
                                    <p class="text-slate-600 font-mono mt-0.5 tracking-wide">{{ $account->account_number }}</p>
                                    <p class="text-sm text-slate-500 mt-1">a.n {{ $account->account_name }}</p>
                                </div>
                            </div>
                            <div class="flex flex-col gap-2 opacity-0 group-hover:opacity-100 transition-opacity">
                                @if(!$account->is_primary)
                                <form action="{{ route('settings.payment.bank-accounts.primary', $account) }}" method="POST">
                                    @csrf @method('PUT')
                                    <button type="submit" class="text-xs text-blue-600 hover:text-blue-800 font-medium">Jadikan Utama</button>
                                </form>
                                @endif
                                <form action="{{ route('settings.payment.bank-accounts.destroy', $account) }}" method="POST" onsubmit="return confirm('Hapus rekening ini?');">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="text-xs text-red-500 hover:text-red-700 font-medium">Hapus</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <div class="p-8 text-center text-slate-400">
                            <svg class="w-12 h-12 mx-auto mb-3 text-slate-200" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                            <p>Belum ada rekening bank.</p>
                            <p class="text-sm mt-1">Tambahkan rekening melalui form di bawah.</p>
                        </div>
                    @endforelse
                </div>
            </div>

            <!-- Form Tambah Rekening -->
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-6">
                <h4 class="font-bold text-slate-800 mb-4 text-sm">Tambah Rekening Baru</h4>
                <form action="{{ route('settings.payment.bank-accounts.store') }}" method="POST" class="space-y-4">
                    @csrf
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Bank (Cth: BCA, BNI)</label>
                        <input type="text" name="bank_name" required value="{{ old('bank_name') }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm placeholder-slate-400" placeholder="BCA">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor Rekening</label>
                        <input type="text" name="account_number" required value="{{ old('account_number') }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm placeholder-slate-400" placeholder="123 456 7890">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Atas Nama</label>
                        <input type="text" name="account_name" required value="{{ old('account_name') }}" class="block w-full px-3 py-2 border border-slate-300 rounded-lg bg-white text-slate-900 focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm placeholder-slate-400" placeholder="Nusa Indah">
                    </div>
                    <div class="pt-2 text-right">
                        <button type="submit" class="px-5 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-sm font-medium shadow-sm transition-colors">
                            Tambah Rekening
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- Kolom Kanan: QRIS -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex justify-between items-center">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><rect x="7" y="7" width="3" height="3"></rect><rect x="14" y="7" width="3" height="3"></rect><rect x="7" y="14" width="3" height="3"></rect><rect x="14" y="14" width="3" height="3"></rect></svg>
                    </div>
                    <h3 class="text-sm font-semibold text-slate-700">Kode QRIS Toko</h3>
                </div>
            </div>
            
            <form action="{{ route('settings.payment.qris.update') }}" method="POST" enctype="multipart/form-data" class="p-6 space-y-6"
                  x-data="{
                      qrisPreview: '{{ $store->qris_image_path ? asset('storage/' . $store->qris_image_path) : '' }}',
                      isSubmitting: false,
                      updateQrisPreview(event) {
                          const file = event.target.files[0];
                          if (file) this.qrisPreview = URL.createObjectURL(file);
                      }
                  }"
                  @submit="isSubmitting = true">
                @csrf
                
                <div class="flex flex-col items-center gap-4">
                    <!-- QRIS Preview Box -->
                    <div style="width: 250px; height: 250px;" class="rounded-xl border-2 bg-white flex items-center justify-center overflow-hidden relative shadow-sm"
                         :class="qrisPreview ? 'border-emerald-200 border-solid' : 'border-dashed border-slate-200'">
                        <template x-if="qrisPreview">
                            <img :src="qrisPreview" class="w-full h-full object-contain p-2">
                        </template>
                        <template x-if="!qrisPreview">
                            <div class="text-center w-full h-full flex flex-col items-center justify-center text-slate-300 bg-slate-50">
                                <svg class="w-12 h-12 mx-auto mb-2 text-slate-300" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><rect x="7" y="7" width="3" height="3"></rect><rect x="14" y="7" width="3" height="3"></rect><rect x="7" y="14" width="3" height="3"></rect><rect x="14" y="14" width="3" height="3"></rect></svg>
                                <p class="text-xs font-medium text-slate-400 px-4">Upload screenshot/gambar QRIS resmi Anda.</p>
                            </div>
                        </template>
                    </div>

                    <div class="flex flex-col items-center gap-2">
                        <label class="inline-flex items-center gap-2 px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white text-sm font-medium rounded-lg cursor-pointer transition-colors shadow-sm">
                            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                            Pilih Gambar QRIS
                            <input type="file" name="qris_image" accept="image/jpeg,image/png,image/jpg,image/webp" @change="updateQrisPreview" class="hidden" required>
                        </label>
                        <p class="text-xs text-slate-400 text-center">Format JPEG/PNG/WEBP. Maksimal 2MB.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100 text-right">
                    <button type="submit" :disabled="isSubmitting" class="w-full px-6 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-sm font-medium shadow-sm shadow-emerald-500/20 transition-all disabled:opacity-70 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                        <svg x-show="isSubmitting" class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                        <span x-show="!isSubmitting">Simpan QRIS</span>
                        <span x-show="isSubmitting">Menyimpan...</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
