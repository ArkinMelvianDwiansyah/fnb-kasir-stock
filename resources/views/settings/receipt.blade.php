@extends('layouts.app')

@section('title', 'Struk & Printer')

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

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8" x-data="{ 
            selectedWidth: '{{ old('receipt_printer_width', $store->receipt_printer_width ?? '58') }}',
            autoPrint: '{{ old('receipt_auto_print', $store->receipt_auto_print) ? '1' : '0' }}',
            isSubmitting: false 
        }">
        
        <!-- Left: Form Pengaturan -->
        <div class="lg:col-span-7 space-y-6">
            <form action="{{ route('settings.receipt.update') }}" method="POST" @submit="isSubmitting = true">
                @csrf

                <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
                    <div class="bg-slate-50 px-6 py-4 border-b border-slate-200 flex items-center gap-3">
                        <div class="bg-indigo-100 text-indigo-600 p-2 rounded-lg">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                        </div>
                        <div>
                            <h2 class="text-lg font-bold text-slate-800">Perilaku Cetak Struk</h2>
                            <p class="text-sm text-slate-500">Atur ukuran struk dan mode otomatis popup printer.</p>
                        </div>
                    </div>
                    
                    <div class="p-6 space-y-6">
                        <!-- Ukuran Kertas -->
                        <div>
                            <label class="block text-sm font-medium text-slate-700 mb-3">Ukuran Kertas Default *</label>
                            
                            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-2 xl:grid-cols-4 gap-4">
                                <!-- 58mm -->
                                <label @click="selectedWidth = '58'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="selectedWidth === '58' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_printer_width" value="58" x-model="selectedWidth" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1">58mm (Kecil)</span>
                                    <span class="text-[11px] leading-tight text-slate-500">Cocok untuk printer thermal bluetooth kecil.</span>
                                    
                                    <div x-show="selectedWidth === '58'" class="absolute top-3 right-3 text-emerald-500">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    </div>
                                </label>

                                <!-- 80mm -->
                                <label @click="selectedWidth = '80'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="selectedWidth === '80' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_printer_width" value="80" x-model="selectedWidth" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1">80mm (Standar)</span>
                                    <span class="text-[11px] leading-tight text-slate-500">Printer kasir thermal ukuran desktop standar.</span>
                                    
                                    <div x-show="selectedWidth === '80'" class="absolute top-3 right-3 text-emerald-500">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    </div>
                                </label>

                                <!-- 100mm -->
                                <label @click="selectedWidth = '100'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="selectedWidth === '100' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_printer_width" value="100" x-model="selectedWidth" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1">100mm (Matrix)</span>
                                    <span class="text-[11px] leading-tight text-slate-500">Kertas lebar untuk dot matrix/continous form.</span>
                                    
                                    <div x-show="selectedWidth === '100'" class="absolute top-3 right-3 text-emerald-500">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    </div>
                                </label>

                                <!-- Halfpage (9.5" x 5.5") -->
                                <label @click="selectedWidth = 'halfpage'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="selectedWidth === 'halfpage' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_printer_width" value="halfpage" x-model="selectedWidth" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1">Cont. Bagi 2</span>
                                    <span class="text-[11px] leading-tight text-slate-500">Kertas 9.5" x 5.5" (Continuous Form dibagi dua).</span>
                                    
                                    <div x-show="selectedWidth === 'halfpage'" class="absolute top-3 right-3 text-emerald-500">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                    </div>
                                </label>
                            </div>
                            @error('receipt_printer_width')
                                <p class="mt-1 text-sm text-red-500">{{ $message }}</p>
                            @enderror
                        </div>
                        
                        <hr class="border-slate-100">

                        <!-- Mode Cetak Otomatis -->
                        <div>
                            <label class="block text-sm font-semibold text-slate-800 mb-3">Auto Print (Cetak Otomatis)</label>
                            <div class="flex gap-6 items-center mb-3 flex-wrap">
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="receipt_auto_print" value="1" x-model="autoPrint" class="w-4 h-4 text-emerald-500 border-slate-300 focus:ring-emerald-500">
                                    <span class="text-sm font-medium text-slate-700">YA - Cetak Otomatis</span>
                                </label>
                                
                                <label class="flex items-center gap-2 cursor-pointer">
                                    <input type="radio" name="receipt_auto_print" value="0" x-model="autoPrint" class="w-4 h-4 text-emerald-500 border-slate-300 focus:ring-emerald-500">
                                    <span class="text-sm font-medium text-slate-700">TIDAK - Nonaktifkan</span>
                                </label>
                            </div>
                            <p class="text-xs text-slate-500 leading-relaxed">Jika disetel ke <b>YA</b>, dialog print browser akan otomatis meluncur sesaat setelah pembayaran sukses. Kasir cukup menekan <kbd class="px-1.5 py-0.5 bg-slate-100 border border-slate-200 rounded text-[10px] font-sans shadow-sm">Enter</kbd>.</p>
                        </div>
                        
                        <hr class="border-slate-100">

                        <!-- Metode Cetak Default -->
                        <div x-data="{ printMethod: '{{ old('receipt_print_method', $store->receipt_print_method ?? 'browser') }}' }">
                            <label class="block text-sm font-semibold text-slate-800 mb-3">Metode Cetak Struk Default</label>
                            
                            <div class="bg-amber-50 border border-amber-200 p-4 rounded-xl mb-4">
                                <h4 class="text-amber-800 font-bold text-sm mb-1 flex items-center gap-2">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"></path><line x1="12" y1="9" x2="12" y2="13"></line><line x1="12" y1="17" x2="12.01" y2="17"></line></svg>
                                    INFORMASI PENTING
                                </h4>
                                <p class="text-amber-700 text-xs leading-relaxed">
                                    Fitur <b>QZ Tray</b> dan <b>RawBT</b> mencetak struk secara senyap tanpa dialog browser.<br>
                                    Fitur ini membutuhkan <b>QZ Tray</b> yang harus di-install di PC Kasir nanti, dan <b>RawBT</b> untuk HP Android. Pastikan Anda menginfokan ini ke pihak toko.<br>
                                    Saat testing secara lokal di tempat Anda sekarang, Anda bisa menggunakan mode cetak biasa (Browser) atau bereksperimen menginstal QZ Tray di laptop Anda sendiri.
                                </p>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                <label @click="printMethod = 'browser'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="printMethod === 'browser' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_print_method" value="browser" x-model="printMethod" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1 flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="3" width="20" height="14" rx="2" ry="2"></rect><line x1="8" y1="21" x2="16" y2="21"></line><line x1="12" y1="17" x2="12" y2="21"></line></svg>
                                        Pop-up Browser
                                    </span>
                                    <span class="text-[11px] leading-tight text-slate-500">Standar. Membuka dialog print browser.</span>
                                </label>

                                <label @click="printMethod = 'qz'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="printMethod === 'qz' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_print_method" value="qz" x-model="printMethod" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1 flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="16" rx="2" ry="2"></rect><path d="M7 15h0M2 9.5h20"></path></svg>
                                        QZ Tray (Windows)
                                    </span>
                                    <span class="text-[11px] leading-tight text-slate-500">Direct print via aplikasi QZ Tray di PC kasir.</span>
                                </label>

                                <label @click="printMethod = 'rawbt'" class="relative flex flex-col bg-white border rounded-xl p-4 cursor-pointer hover:bg-slate-50 transition-colors" 
                                       :class="printMethod === 'rawbt' ? 'border-emerald-500 bg-emerald-50/30 ring-1 ring-emerald-500' : 'border-slate-200'">
                                    <input type="radio" name="receipt_print_method" value="rawbt" x-model="printMethod" class="hidden">
                                    <span class="font-bold text-slate-800 mb-1 flex items-center gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect><line x1="12" y1="18" x2="12.01" y2="18"></line></svg>
                                        RawBT (Android)
                                    </span>
                                    <span class="text-[11px] leading-tight text-slate-500">Membuka aplikasi RawBT di Android via Intent.</span>
                                </label>
                            </div>

                            <div x-show="printMethod === 'qz'" x-transition class="bg-slate-50 p-4 rounded-xl border border-slate-200">
                                <label for="receipt_qz_printer_name" class="block text-sm font-medium text-slate-700 mb-1">Nama Printer QZ Tray</label>
                                <input type="text" name="receipt_qz_printer_name" id="receipt_qz_printer_name" 
                                       value="{{ old('receipt_qz_printer_name', $store->receipt_qz_printer_name) }}"
                                       class="w-full px-4 py-2 border border-slate-300 rounded-lg focus:ring-emerald-500 focus:border-emerald-500" 
                                       placeholder="Misal: POS-58 atau EPSON TM-T82">
                                <p class="text-xs text-slate-500 mt-1">Isi dengan nama persis printer yang terdaftar di Windows/Mac Control Panel. Jika kosong, QZ Tray akan mencari printer default.</p>
                            </div>
                        </div>
                    </div>
                </div>

            <!-- Action Buttons -->
            <div class="flex justify-end mt-4">
                <button type="submit" 
                        class="px-6 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-sm font-medium shadow-sm shadow-emerald-500/20 transition-all disabled:opacity-70 disabled:cursor-not-allowed flex items-center gap-2"
                        :disabled="isSubmitting">
                    <svg x-show="!isSubmitting" xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path><polyline points="17 21 17 13 7 13 7 21"></polyline><polyline points="7 3 7 8 15 8"></polyline></svg>
                    
                    <svg x-show="isSubmitting" style="display: none;" class="animate-spin w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                    
                    <span x-show="!isSubmitting">Simpan Pengaturan</span>
                    <span x-show="isSubmitting" style="display: none;">Menyimpan...</span>
                </button>
            </div>
            </form>
        </div>

        <!-- Right: Live Preview Nota -->
        <div class="lg:col-span-5 relative">
            <div class="sticky top-6">
                <h3 class="font-bold text-sm text-slate-500 uppercase tracking-wider mb-4 flex items-center gap-2">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12h20"></path><path d="M12 2v20"></path></svg>
                    Pratinjau <span x-text="selectedWidth === 'halfpage' ? '9.5 x 5.5 in' : selectedWidth + 'mm'"></span>
                </h3>
                
                <div class="bg-slate-200 rounded-2xl border border-slate-300 p-6 flex items-start justify-center shadow-inner min-h-[400px] overflow-x-auto">
                    <!-- Kertas Struk -->
                        <style>
                            .preview-receipt {
                                background: #ffffff;
                                box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1);
                                font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
                                font-size: 8.5pt;
                                line-height: 1.35;
                                padding: 4mm 3.5mm;
                                color: #000;
                                margin: 0 auto;
                            }
                            .preview-receipt.preview-w-58 { width: 58mm; }
                            .preview-receipt.preview-w-80 { width: 80mm; }
                            .preview-receipt.preview-w-100 { width: 100mm; }
                            
                            .preview-receipt .center { text-align: center; }
                            .preview-receipt .bold { font-weight: 700; }
                            .preview-receipt .store-name { font-size: 10.5pt; letter-spacing: 0.5px; }
                            .preview-receipt .store-meta { font-size: 7.8pt; color: #222; }
                            .preview-receipt .divider { border-top: 1px dashed #000; margin: 5px 0; }
                            .preview-receipt .divider-double { border-top: 2px double #000; margin: 5px 0; }
                            
                            .preview-receipt .item-name { margin-top: 4px; font-weight: 600; }
                            .preview-receipt .item-detail { display: flex; justify-content: space-between; margin-bottom: 2px; }
                            .preview-receipt .qty-price { color: #333; }
                            .preview-receipt .line-total { font-weight: 600; }

                            .preview-receipt .item-table { width: 100%; border-collapse: collapse; font-size: 7.3pt; margin: 4px 0; }
                            .preview-receipt .item-table th, .preview-receipt .item-table td { border: 1px solid #000; padding: 2px 3px; vertical-align: top; }
                            .preview-receipt .item-table th { text-align: center; background: #ececec; }
                            .preview-receipt .item-table td.col-no { text-align: center; white-space: nowrap; }
                            .preview-receipt .item-table td.col-name { text-align: left; word-break: break-word; }
                            .preview-receipt .item-table td.col-num { text-align: right; white-space: nowrap; }
                        </style>


                        <!-- Mode Thermal (58mm / 80mm) -->
                        <div x-show="selectedWidth === '58' || selectedWidth === '80'" style="display: none;">
                            <div :class="{'preview-receipt': true, 'preview-w-58': selectedWidth === '58', 'preview-w-80': selectedWidth === '80'}">
                                @if($store->logo_path)
                                    <div class="center">
                                        <img src="{{ asset('storage/' . $store->logo_path) }}" style="display: inline-block; max-height: 40px; margin-bottom: 4px; filter: grayscale(100%);">
                                    </div>
                                @endif
                                <div class="center bold store-name">{{ $store->name ?? 'TOKO KAMI' }}</div>
                                <div class="center store-meta">
                                    {{ $store->address ?? 'Alamat Toko' }}<br>
                                    Telp: {{ $store->phone ?? '-' }}<br>
                                    @if($store->tax_id)
                                        NPWP: {{ $store->tax_id }}
                                    @endif
                                </div>
                                <div class="divider"></div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>
                                        No: TRX-1-260804-0075<br>
                                        Kasir: Owner
                                    </div>
                                    <div style="text-align: right;">
                                        <br>
                                        {{ date('d/m/y H:i') }}
                                    </div>
                                </div>
                                <div class="store-meta">
                                    Pelanggan: P. Ridwan (08123445667)
                                </div>
                                <div class="divider"></div>

                                <!-- Item List -->
                                <div class="item-name">Pelet Lele Super</div>
                                <div class="item-detail">
                                    <span class="qty-price">2 x Rp280.000</span>
                                    <span class="line-total">Rp560.000</span>
                                </div>

                                <!-- Footer Summary -->
                                <div class="divider"></div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Subtotal</div>
                                    <div>Rp560.000</div>
                                </div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Diskon</div>
                                    <div>-Rp10.000</div>
                                </div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Ongkir</div>
                                    <div>Rp15.000</div>
                                </div>
                                <div class="divider-double"></div>
                                <div class="store-meta bold" style="display: flex; justify-content: space-between;">
                                    <div>TOTAL</div>
                                    <div>Rp565.000</div>
                                </div>
                                <div class="divider"></div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Metode</div>
                                    <div style="text-transform: uppercase;">TRANSFER</div>
                                </div>
                                <div class="divider"></div>
                                <div class="center store-meta" style="margin-top: 10px;">
                                    Terima kasih telah berbelanja!<br>
                                    Barang yang sudah dibeli tidak<br>
                                    dapat ditukar/dikembalikan.
                                </div>
                                <div class="center" style="margin-top: 15px; text-align: center;">
                                    @php
                                        $barcodeSvg = '';
                                        if(class_exists('\Picqer\Barcode\BarcodeGeneratorSVG')) {
                                            $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
                                            $barcodeSvg = $generator->getBarcode('TRX-1-260804-0075', $generator::TYPE_CODE_128, 1, 30);
                                        }
                                    @endphp
                                    <div style="display: inline-block;">
                                        {!! $barcodeSvg !!}
                                        <div style="font-size: 6pt; margin-top: 2px; letter-spacing: 1px;">TRX-1-260804-0075</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mode Dot Matrix (100mm) -->
                        <div x-show="selectedWidth === '100'" style="display: none;">
                            <div class="preview-receipt preview-w-100">
                                @if($store->logo_path)
                                    <div class="center">
                                        <img src="{{ asset('storage/' . $store->logo_path) }}" style="display: inline-block; max-height: 40px; margin-bottom: 4px; filter: grayscale(100%);">
                                    </div>
                                @endif
                                <div class="center bold store-name">{{ $store->name ?? 'TOKO KAMI' }}</div>
                                <div class="center store-meta">
                                    {{ $store->address ?? 'Alamat Toko' }}<br>
                                    Telp: {{ $store->phone ?? '-' }}<br>
                                    @if($store->tax_id)
                                        NPWP: {{ $store->tax_id }}
                                    @endif
                                </div>
                                <div class="divider"></div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>
                                        No: TRX-1-260804-0075<br>
                                        Kasir: Owner
                                    </div>
                                    <div style="text-align: right;">
                                        <br>
                                        {{ date('d/m/y H:i') }}
                                    </div>
                                </div>
                                <div class="store-meta">
                                    Pelanggan: P. Ridwan (08123445667)
                                </div>
                                <div class="divider"></div>
                                
                                <table class="item-table">
                                    <thead>
                                        <tr>
                                            <th>No</th>
                                            <th>Nama Barang</th>
                                            <th>Qty</th>
                                            <th>Harga</th>
                                            <th>Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td class="col-no">1</td>
                                            <td class="col-name">Pelet Lele Super</td>
                                            <td class="col-num">2</td>
                                            <td class="col-num">280.000</td>
                                            <td class="col-num">560.000</td>
                                        </tr>
                                    </tbody>
                                </table>

                                <div class="divider"></div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Subtotal</div>
                                    <div>Rp560.000</div>
                                </div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Diskon</div>
                                    <div>-Rp10.000</div>
                                </div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Ongkir</div>
                                    <div>Rp15.000</div>
                                </div>
                                <div class="divider-double"></div>
                                <div class="store-meta bold" style="display: flex; justify-content: space-between;">
                                    <div>TOTAL</div>
                                    <div>Rp565.000</div>
                                </div>
                                <div class="divider"></div>
                                <div class="store-meta" style="display: flex; justify-content: space-between;">
                                    <div>Metode</div>
                                    <div style="text-transform: uppercase;">TRANSFER</div>
                                </div>
                                <div class="divider"></div>
                                <div class="center store-meta" style="margin-top: 10px;">
                                    Terima kasih telah berbelanja!<br>
                                    Barang yang sudah dibeli tidak<br>
                                    dapat ditukar/dikembalikan.
                                </div>
                                <div class="center" style="margin-top: 15px; text-align: center;">
                                    @php
                                        $barcodeSvg = '';
                                        if(class_exists('\Picqer\Barcode\BarcodeGeneratorSVG')) {
                                            $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
                                            $barcodeSvg = $generator->getBarcode('TRX-1-260804-0075', $generator::TYPE_CODE_128, 1, 30);
                                        }
                                    @endphp
                                    <div style="display: inline-block;">
                                        {!! $barcodeSvg !!}
                                        <div style="font-size: 6pt; margin-top: 2px; letter-spacing: 1px;">TRX-1-260804-0075</div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Mode Halfpage (Invoice) -->
                        <div x-show="selectedWidth === 'halfpage'" style="display: none; width: 100%; aspect-ratio: 9.5/5.5; overflow: hidden;" x-ref="hpContainer" x-init="new ResizeObserver(entries => { $refs.hpInner.style.transform = `scale(${entries[0].contentRect.width / 912})` }).observe($refs.hpContainer)">
                            <div x-ref="hpInner" style="width: 912px; height: 528px; transform-origin: top left; font-family: 'Courier New', Courier, ui-monospace, SFMono-Regular, monospace; color: #000; background: #fff; box-shadow: 0 4px 6px -1px rgba(0,0,0,0.1); padding: 5mm 8mm; font-size: 10pt; line-height: 1.25;">
                                {{-- === LOGO & NOTA PENJUALAN === --}}
                                <div style="text-align: center; margin-bottom: 12px; border-bottom: 2px solid #000; padding-bottom: 8px;">
                                    @if($store && $store->logo_path)
                                        <img src="{{ asset('storage/' . $store->logo_path) }}" style="display: inline-block; max-height: 50px; margin-bottom: 4px; filter: grayscale(100%);">
                                    @endif
                                    <div style="font-size: 13.5pt; font-weight: 700; letter-spacing: 2px; text-transform: uppercase;">NOTA PENJUALAN</div>
                                </div>
                                
                                {{-- === DARI / LAPORAN UNTUK === --}}
                                <div style="display: flex; justify-content: space-between; border-bottom: 2px solid #000; padding-bottom: 4px; margin-bottom: 4px;">
                                    <div style="width: 48%;">
                                        <div style="font-size: 9pt; font-weight: 700; letter-spacing: 0.5px; color: #444;">DARI</div>
                                        <div style="font-size: 11.5pt; font-weight: 700; margin-top: 1px;">{{ $store->name ?? 'TOKO KAMI' }}</div>
                                        <div style="font-size: 9.5pt;">{{ $store->address ?? 'Alamat Toko' }}</div>
                                        <div style="font-size: 9.5pt;"><b>Telepon:</b> {{ $store->phone ?? '-' }}</div>
                                    </div>
                                    <div style="width: 48%; text-align: right;">
                                        <div style="font-size: 9pt; font-weight: 700; letter-spacing: 0.5px; color: #444;">LAPORAN UNTUK</div>
                                        <div style="font-size: 11.5pt; font-weight: 700; margin-top: 1px;">P. Ridwan</div>
                                        <div style="font-size: 9.5pt;">nusa indah no 21</div>
                                        <div style="font-size: 9.5pt;"><b>No HP:</b> 08123445667</div>
                                    </div>
                                </div>

                                {{-- === Meta Row === --}}
                                <div style="display: flex; justify-content: space-between; font-size: 9pt; margin-bottom: 4px;">
                                    <div>No Transaksi: <span>TRX-1-260804-0075</span></div>
                                    <div>Tanggal: <span>{{ date('d/m/Y H:i') }}</span> | Kasir: <span>Owner</span></div>
                                </div>

                                {{-- === Item Table === --}}
                                <table style="width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 4px;">
                                    <thead>
                                        <tr>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700; width: 30px;">No.</th>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700; width: 85px;">Kode</th>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700;">Nama Barang</th>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700; width: 65px;">Jumlah</th>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700; width: 95px;">Harga</th>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700; width: 70px;">Disc(Rp)</th>
                                            <th style="border: 1px solid #000; padding: 2.5px 4px; text-align: center; font-weight: 700; width: 95px;">Subtotal</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px; text-align: center;">1</td>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px;">YCYBTM</td>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px;">Pelet Lele Super</td>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px; text-align: center;">2 Kg</td>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px; text-align: right;">280.000</td>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px; text-align: right;">0</td>
                                            <td style="border: 1px solid #000; padding: 2.5px 4px; text-align: right;">560.000</td>
                                        </tr>
                                    </tbody>
                                </table>

                                {{-- === Bottom Area: Catatan + Summary === --}}
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-top: 4px;">
                                    <div style="width: 54%; font-size: 9pt;">
                                        <div style="font-weight: 700;">Catatan:</div>
                                        <div style="font-style: italic;">Terima kasih telah berbelanja.</div>
                                        <div style="font-weight: 700; font-style: italic; text-decoration: underline; margin-top: 4px; font-size: 9.5pt;">Lima Ratus Enam Puluh Lima Ribu Rupiah</div>
                                    </div>
                                    <div style="width: 42%; font-size: 9.5pt;">
                                        <div style="display: flex; justify-content: space-between; padding: 0.5px 0;"><span>SubTotal :</span><span style="min-width: 90px; text-align: right;">560.000</span></div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.5px 0;"><span>Disc :</span><span style="min-width: 90px; text-align: right;">10.000</span></div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.5px 0;"><span>Ongkir :</span><span style="min-width: 90px; text-align: right;">15.000</span></div>
                                        <div style="display: flex; justify-content: space-between; padding: 0.5px 0; font-weight: 700; font-size: 10.5pt; border-top: 1px solid #000; margin-top: 2px; padding-top: 2px;"><span>TOTAL :</span><span style="min-width: 90px; text-align: right;">565.000</span></div>
                                    </div>
                                </div>

                                {{-- === Tanda Tangan === --}}
                                <div style="text-align: center; font-weight: 700; font-size: 9.5pt; letter-spacing: 0.5px; margin-top: 10px;">TANDA TANGAN</div>
                                <div style="display: flex; justify-content: space-between; margin-top: 24px; font-size: 9pt; text-align: center;">
                                    <div style="width: 31%;">
                                        <div style="margin-top: 30px; border-top: 1px solid #000; padding-top: 2px;"></div>
                                        <div style="font-weight: 700; text-transform: uppercase;">P. RIDWAN</div>
                                        <div style="color: #555; font-size: 8.5pt;">Konsumen</div>
                                    </div>
                                    <div style="width: 31%;">
                                        <div style="margin-top: 30px; border-top: 1px solid #000; padding-top: 2px;"></div>
                                        <div style="font-weight: 700; text-transform: uppercase;">OWNER</div>
                                        <div style="color: #555; font-size: 8.5pt;">Sales PIC</div>
                                    </div>
                                    <div style="width: 31%;">
                                        <div style="margin-top: 30px; border-top: 1px solid #000; padding-top: 2px;"></div>
                                        <div style="font-weight: 700; text-transform: uppercase;">ADMIN PUSAT</div>
                                        <div style="color: #555; font-size: 8.5pt;">{{ $store->name ?? 'Toko' }}</div>
                                    </div>
                                </div>
                                <div style="font-size: 8pt; text-align: right; margin-top: auto; padding-top: 4px; color: #333;">Halaman 1 / 1 — TRX-1-260804-0075</div>
                            </div>
                        </div>
                </div>
        </div>
    </div>
</div>
@endsection
