@extends('layouts.app')

@section('title', 'Pengaturan Sistem')

@section('content')
<div class="space-y-6">
    
    @include('settings.partials.tabs')
    
    <!-- Flash Message -->
    @if(session('success'))
    <div class="bg-emerald-50 border border-emerald-200 text-emerald-700 px-4 py-3 rounded-lg flex items-center gap-3">
        <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path><polyline points="22 4 12 14.01 9 11.01"></polyline></svg>
        {{ session('success') }}
    </div>
    @endif

    <form action="{{ route('settings.store.update') }}" method="POST" enctype="multipart/form-data"
          x-data="{
              isSubmitting: false,
              logoPreview: '{{ $store->logo_path ? asset('storage/' . $store->logo_path) : '' }}',
              bannerPreview: '{{ $store->login_banner ? asset('storage/' . $store->login_banner) : '' }}',
              updateLogoPreview(event) {
                  const file = event.target.files[0];
                  if (file) this.logoPreview = URL.createObjectURL(file);
              },
              updateBannerPreview(event) {
                  const file = event.target.files[0];
                  if (file) this.bannerPreview = URL.createObjectURL(file);
              }
          }"
          @submit="isSubmitting = true"
          class="w-full space-y-6">
        @csrf

        <!-- Section 1: Identitas Toko & Branding -->
        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-3.5 bg-[#F8FAFC] border-b border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-emerald-100 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-emerald-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M13.5 21v-7.5a.75.75 0 0 1 .75-.75h3a.75.75 0 0 1 .75.75V21m-4.5 0H2.36m11.14 0H18m0 0h3.64m-1.39 0V9.349M3.75 21V9.349m0 0a3.001 3.001 0 0 0 3.75-.615A2.993 2.993 0 0 0 9.75 9.75c.896 0 1.7-.393 2.25-1.016a2.993 2.993 0 0 0 2.25 1.016c.896 0 1.7-.393 2.25-1.015a3.001 3.001 0 0 0 3.75.614m-16.5 0a3.004 3.004 0 0 1-.621-4.72l1.189-1.19A1.5 1.5 0 0 1 5.378 3h13.243a1.5 1.5 0 0 1 1.06.44l1.19 1.189a3 3 0 0 1-.621 4.72M6.75 18h3.75a.75.75 0 0 0 .75-.75V13.5a.75.75 0 0 0-.75-.75H6.75a.75.75 0 0 0-.75.75v3.75c0 .414.336.75.75.75Z" /></svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">Identitas Toko &amp; Branding</h3>
                </div>
            </div>
            <div class="p-6 space-y-8">
                
                <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                    <!-- Logo Upload -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Logo Toko (Kecil)</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <!-- Preview Box -->
                            <div style="width: 80px; height: 80px; flex: 0 0 80px;" class="rounded-xl border-2 bg-white flex items-center justify-center overflow-hidden"
                                 :class="logoPreview ? 'border-emerald-200 border-solid' : 'border-dashed border-slate-200'">
                                <template x-if="logoPreview">
                                    <img :src="logoPreview" style="width: 100%; height: 100%; object-fit: contain; padding: 6px;">
                                </template>
                                <template x-if="!logoPreview">
                                    <div class="text-center w-full h-full flex items-center justify-center text-slate-300">
                                        <svg class="w-6 h-6 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" /></svg>
                                    </div>
                                </template>
                            </div>
                            <!-- Upload Control -->
                            <div class="flex-1 min-w-0 flex flex-col items-start gap-2">
                                <label class="inline-flex items-center gap-2 px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded-lg cursor-pointer transition-colors shadow-sm">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                                    Pilih Gambar
                                    <input type="file" name="logo" accept="image/jpeg,image/png,image/jpg,image/webp" @change="updateLogoPreview" class="hidden">
                                </label>
                                <p class="text-[11px] text-slate-400">Maks. 2MB, transparan (PNG).</p>
                            </div>
                        </div>
                    </div>

                    <!-- Login Banner Upload -->
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-2">Gambar Banner Login (Besar)</label>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                            <!-- Preview Box -->
                            <div style="width: 72px; height: 108px; flex: 0 0 72px;" class="rounded-xl border-2 bg-slate-100 flex items-center justify-center overflow-hidden relative"
                                 :class="bannerPreview ? 'border-emerald-200 border-solid' : 'border-dashed border-slate-200'">
                                <template x-if="bannerPreview">
                                    <img :src="bannerPreview" class="w-full h-full object-cover">
                                </template>
                                <template x-if="!bannerPreview">
                                    <div class="text-center w-full h-full flex flex-col items-center justify-center text-slate-400 gap-1 bg-slate-50">
                                        <svg class="w-5 h-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="m2.25 15.75 5.159-5.159a2.25 2.25 0 0 1 3.182 0l5.159 5.159m-1.5-1.5 1.409-1.409a2.25 2.25 0 0 1 3.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0 0 22.5 18.75V5.25A2.25 2.25 0 0 0 20.25 3H3.75A2.25 2.25 0 0 0 1.5 5.25v13.5A2.25 2.25 0 0 0 3.75 21Z" /></svg>
                                        <span class="text-[10px]">Default</span>
                                    </div>
                                </template>
                            </div>
                            <!-- Upload Control -->
                            <div class="flex-1 min-w-0 flex flex-col items-start gap-2">
                                <label class="inline-flex items-center gap-2 px-3 py-1.5 bg-emerald-500 hover:bg-emerald-600 text-white text-xs font-medium rounded-lg cursor-pointer transition-colors shadow-sm">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5m-13.5-9L12 3m0 0 4.5 4.5M12 3v13.5" /></svg>
                                    Pilih Gambar
                                    <input type="file" name="login_banner" accept="image/jpeg,image/png,image/jpg,image/webp" @change="updateBannerPreview" class="hidden">
                                </label>
                                <p class="text-[11px] text-slate-400">Rasio 9:16 (Potret). Maks 4MB.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Nama Toko -->
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Nama Toko <span class="text-red-500">*</span></label>
                    <input type="text" name="name" required value="{{ old('name', $store->name) }}" class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                </div>
            </div>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        <!-- Section 2: Kontak & Legalitas -->
        <div class="lg:col-span-7 bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            <div class="px-6 py-3.5 bg-[#F8FAFC] border-b border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-blue-100 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-blue-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 6.75c0 8.284 6.716 15 15 15h2.25a2.25 2.25 0 0 0 2.25-2.25v-1.372c0-.516-.351-.966-.852-1.091l-4.423-1.106c-.44-.11-.902.055-1.173.417l-.97 1.293c-.282.376-.769.542-1.21.38a12.035 12.035 0 0 1-7.143-7.143c-.162-.441.004-.928.38-1.21l1.293-.97c.363-.271.527-.734.417-1.173L6.963 3.102a1.125 1.125 0 0 0-1.091-.852H4.5A2.25 2.25 0 0 0 2.25 4.5v2.25Z" /></svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">Kontak &amp; Legalitas</h3>
                </div>
            </div>
            <div class="p-6 space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Nomor Telepon / WhatsApp</label>
                        <input type="text" name="phone" value="{{ old('phone', $store->phone) }}" class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-slate-700 mb-1.5">Email Toko</label>
                        <input type="email" name="email" value="{{ old('email', $store->email) }}" class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                    </div>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">NPWP / Nomor Legal Pajak</label>
                    <input type="text" name="tax_number" value="{{ old('tax_number', $store->tax_number) }}" class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm">
                    <p class="mt-1 text-xs text-slate-500">Format bebas. Tampil di struk jika diisi.</p>
                </div>

                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Alamat Lengkap</label>
                    <textarea name="address" rows="2" class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm resize-none">{{ old('address', $store->address) }}</textarea>
                </div>
            </div>
        </div>

        <!-- Section 3: Pengaturan Nota -->
        <div class="lg:col-span-5 bg-white rounded-2xl border border-slate-200/80 overflow-hidden flex flex-col">
            <div class="px-6 py-3.5 bg-[#F8FAFC] border-b border-slate-200/80">
                <div class="flex items-center gap-2.5">
                    <div class="w-7 h-7 rounded-lg bg-amber-100 flex items-center justify-center">
                        <svg class="w-3.5 h-3.5 text-amber-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" /></svg>
                    </div>
                    <h3 class="text-sm font-bold text-slate-800">Pengaturan Nota</h3>
                </div>
            </div>
            <div class="p-6 flex-1 flex flex-col justify-between">
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1.5">Pesan Penutup Nota</label>
                    <textarea name="receipt_footer" rows="5" class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 focus:bg-white focus:outline-none focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 sm:text-sm resize-none" placeholder="Misal: Terima kasih atas kunjungan Anda, selamat menikmati hidangan!">{{ old('receipt_footer', $store->receipt_footer) }}</textarea>
                    <p class="mt-2 text-xs text-slate-500 leading-relaxed">Teks ini muncul di bagian bawah struk cetak. Kosongkan untuk menggunakan pesan bawaan sistem.</p>
                </div>
            </div>
        </div>
        </div>

        <!-- Submit Button -->
        <div class="flex justify-end">
            <button type="submit" :disabled="isSubmitting" class="px-6 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-sm font-medium shadow-sm shadow-emerald-500/20 transition-all disabled:opacity-70 disabled:cursor-not-allowed flex items-center gap-2">
                <svg x-show="isSubmitting" class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                <span x-show="!isSubmitting">Simpan Perubahan</span>
                <span x-show="isSubmitting">Menyimpan...</span>
            </button>
        </div>

    </form>

</div>
@endsection
