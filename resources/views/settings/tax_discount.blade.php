@extends('layouts.app')

@section('title', 'Pajak & Diskon')

@section('content')
<div class="space-y-6">
    @include('settings.partials.tabs')

    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden w-full">
        <div class="px-6 py-4 border-b border-slate-200/80 bg-[#F8FAFC]">
            <h2 class="text-base font-bold text-slate-900">Pengaturan Pajak &amp; Batas Diskon Kasir</h2>
            <p class="text-xs text-slate-600 mt-0.5">Atur tarif pajak transaksi (misal PPN 11%) dan batas diskon maksimal yang boleh diberikan kasir di POS.</p>
        </div>

        <form action="{{ route('settings.tax-discount.update') }}" method="POST" class="p-6 space-y-6" x-data="{ taxEnabled: {{ $config['tax_enabled'] ? 'true' : 'false' }} }">
            @csrf

            <!-- Toggle Pajak -->
            <div class="p-4 rounded-xl border border-slate-200 bg-slate-50/60 flex items-center justify-between gap-4">
                <div>
                    <h3 class="text-sm font-bold text-slate-800">Aktifkan Pajak Otomatis di POS</h3>
                    <p class="text-xs text-slate-500 mt-0.5">Jika aktif, pajak dihitung otomatis dari (Subtotal - Diskon) dan tercetak pada struk.</p>
                </div>
                <label class="relative inline-flex items-center cursor-pointer shrink-0">
                    <input type="checkbox" name="tax_enabled" value="1" x-model="taxEnabled" class="sr-only peer">
                    <div class="w-11 h-6 bg-slate-300 peer-focus:outline-none peer-focus:ring-2 peer-focus:ring-emerald-500 rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-emerald-500"></div>
                </label>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="tax_name" class="block text-sm font-medium text-slate-700 mb-1.5">Nama / Label Pajak</label>
                    <input type="text" id="tax_name" name="tax_name" value="{{ old('tax_name', $config['tax_name']) }}" required maxlength="30"
                           class="block w-full px-3.5 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500"
                           placeholder="Contoh: PPN">
                    @error('tax_name') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="tax_rate" class="block text-sm font-medium text-slate-700 mb-1.5">Tarif Pajak (%)</label>
                    <div class="relative">
                        <input type="number" step="0.01" min="0" max="100" id="tax_rate" name="tax_rate" value="{{ old('tax_rate', $config['tax_rate']) }}" required
                               class="block w-full px-3.5 py-2.5 pr-10 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 text-sm font-bold">%</span>
                    </div>
                    @error('tax_rate') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="max_discount_percent" class="block text-sm font-medium text-slate-700 mb-1.5">Batas Maksimal Diskon Kasir (%)</label>
                    <div class="relative">
                        <input type="number" step="0.01" min="0" max="100" id="max_discount_percent" name="max_discount_percent" value="{{ old('max_discount_percent', $config['max_discount_percent']) }}" required
                               class="block w-full px-3.5 py-2.5 pr-10 border border-slate-200 rounded-xl bg-[#F8FAFC] text-sm focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
                        <span class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-400 text-sm font-bold">%</span>
                    </div>
                    @error('max_discount_percent') <p class="text-xs text-red-600 mt-1">{{ $message }}</p> @enderror
                </div>
            </div>

            <p class="text-xs text-slate-500">
                Isi batas diskon <strong>100</strong> bila tanpa batas, atau misal <strong>15</strong> untuk membatasi diskon kasir/admin maksimal 15% dari subtotal (akun <strong>Owner</strong> tidak dibatasi).
            </p>

            <div class="pt-4 border-t border-slate-100 flex justify-end">
                <button type="submit" class="px-6 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm shadow-emerald-500/20 transition-colors">
                    Simpan Pengaturan Pajak &amp; Diskon
                </button>
            </div>
        </form>
    </div>
</div>
@endsection
