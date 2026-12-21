@extends('layouts.app')

@section('title', 'Riwayat Order')

@section('content')
<div class="space-y-6">

    <!-- Header -->
    <div class="flex flex-wrap justify-between items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Riwayat Order</h1>
            <p class="text-sm text-slate-600 mt-1">Pantau pesanan Dine-In, Takeaway, Delivery, dan cetak ulang struk kasir.</p>
        </div>
        <a href="{{ route('transactions.export', request()->all()) }}" class="inline-flex items-center gap-2 px-4 py-2.5 bg-white border border-slate-200 hover:bg-slate-50 rounded-xl text-sm font-semibold text-slate-800 transition-colors whitespace-nowrap">
            <svg class="w-4 h-4 text-sky-600" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><polyline points="7 10 12 15 17 10"/><line x1="12" y1="15" x2="12" y2="3"/></svg>
            Unduh Laporan CSV
        </a>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80">
        <form id="filterForm" method="GET" action="{{ route('transactions.index') }}">
            <div class="flex flex-wrap items-center gap-2.5">
                <div class="relative flex-1 min-w-[190px]" x-data>
                    <label for="trx-search" class="sr-only">Cari ID Transaksi</label>
                    <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                        <svg class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M8 4a4 4 0 100 8 4 4 0 000-8zM2 8a6 6 0 1110.89 3.476l4.817 4.817a1 1 0 01-1.414 1.414l-4.816-4.816A6 6 0 012 8z" clip-rule="evenodd" /></svg>
                    </div>
                    <input id="trx-search" type="text" name="search" value="{{ request('search') }}"
                           @input.debounce.600ms="$event.target.form.submit()"
                           class="block w-full pl-10 pr-3 py-2.5 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-900 placeholder-slate-400 focus:bg-white focus:outline-none focus:ring-2 focus:ring-sky-500 text-sm"
                           placeholder="Cari nomor struk...">
                </div>

                <select name="order_type" onchange="this.form.submit()" class="py-2.5 px-3 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 text-sm font-medium w-full sm:w-auto shrink-0 whitespace-nowrap">
                    <option value="">Semua Tipe Order</option>
                    <option value="dine_in" {{ request('order_type') == 'dine_in' ? 'selected' : '' }}>Dine-In</option>
                    <option value="takeaway" {{ request('order_type') == 'takeaway' ? 'selected' : '' }}>Takeaway</option>
                    <option value="delivery" {{ request('order_type') == 'delivery' ? 'selected' : '' }}>Delivery</option>
                </select>

                <select name="payment_method" onchange="this.form.submit()" class="py-2.5 px-3 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 text-sm font-medium w-full sm:w-auto shrink-0 whitespace-nowrap">
                    <option value="">Semua Metode</option>
                    <option value="cash" {{ request('payment_method') == 'cash' ? 'selected' : '' }}>Tunai</option>
                    <option value="qris" {{ request('payment_method') == 'qris' ? 'selected' : '' }}>QRIS</option>
                    <option value="transfer" {{ request('payment_method') == 'transfer' ? 'selected' : '' }}>Transfer</option>
                </select>

                <select name="per_page" onchange="this.form.submit()" class="py-2.5 px-3 border border-slate-200 rounded-xl bg-[#F8FAFC] text-slate-800 focus:bg-white focus:ring-2 focus:ring-sky-500 text-sm font-medium w-full sm:w-auto shrink-0 whitespace-nowrap">
                    <option value="10" {{ request('per_page', '10') == '10' ? 'selected' : '' }}>10 Baris</option>
                    <option value="20" {{ request('per_page') == '20' ? 'selected' : '' }}>20 Baris</option>
                    <option value="30" {{ request('per_page') == '30' ? 'selected' : '' }}>30 Baris</option>
                    <option value="50" {{ request('per_page') == '50' ? 'selected' : '' }}>50 Baris</option>
                    <option value="all" {{ request('per_page') == 'all' ? 'selected' : '' }}>Semua</option>
                </select>

                <div class="flex items-center gap-1.5 border border-slate-200 rounded-xl bg-[#F8FAFC] px-2.5 py-2 w-full sm:w-auto shrink-0">
                    <span class="text-xs font-medium text-slate-500 whitespace-nowrap">Dari</span>
                    <input type="date" name="start_date" value="{{ request()->has('start_date') ? request('start_date') : date('Y-m-d') }}" onchange="this.form.submit()" class="border-none bg-transparent text-xs sm:text-sm focus:ring-0 p-0 text-slate-800">
                    <span class="text-xs font-medium text-slate-500 whitespace-nowrap">s/d</span>
                    <input type="date" name="end_date" value="{{ request()->has('end_date') ? request('end_date') : date('Y-m-d') }}" onchange="this.form.submit()" class="border-none bg-transparent text-xs sm:text-sm focus:ring-0 p-0 text-slate-800">
                </div>

                <div class="flex items-center gap-2 shrink-0">
                    <button type="submit" class="px-3.5 py-2.5 bg-sky-600 hover:bg-sky-700 text-white rounded-xl text-sm font-semibold transition-colors whitespace-nowrap">Filter</button>
                    <a href="{{ route('transactions.index') }}" class="px-3.5 py-2.5 bg-white border border-slate-200 text-slate-700 rounded-xl text-sm font-semibold hover:bg-slate-50 transition-colors whitespace-nowrap">Reset</a>
                </div>
            </div>
        </form>
    </div>

    <!-- Table -->
    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-600">
                <thead class="text-[11px] text-slate-500 uppercase tracking-wider bg-[#F8FAFC] border-b border-slate-200/80">
                    <tr>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Order / Struk</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Waktu</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Kasir</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold">Pembayaran</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-right">Total</th>
                        <th scope="col" class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $trx)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-6 py-4">
                            <p class="font-bold text-slate-900">{{ $trx->receipt_number }}</p>
                            @if($trx->order_type_label || $trx->guest_name)
                                <div class="flex flex-wrap items-center gap-1.5 mt-1">
                                    @if($trx->order_type_label)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[11px] font-semibold bg-sky-50 text-sky-700 border border-sky-200">
                                            {{ $trx->order_type_label }}@if($trx->table_number) &middot; Meja {{ $trx->table_number }}@endif
                                        </span>
                                    @endif
                                    @if($trx->guest_name)
                                        <span class="text-xs text-slate-500">Tamu: {{ $trx->guest_name }}</span>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-slate-600">{{ $trx->created_at->format('d M Y · H:i') }}</td>
                        <td class="px-6 py-4">
                            <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg text-xs font-medium bg-slate-100 text-slate-700">
                                {{ $trx->user->name ?? 'Kasir' }}
                            </span>
                        </td>
                        <td class="px-6 py-4">
                            @if($trx->payment_method == 'cash')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-green-50 text-green-700 border border-green-200 uppercase">TUNAI</span>
                            @elseif($trx->payment_method == 'qris')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-sky-50 text-sky-700 border border-sky-200 uppercase">QRIS</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-indigo-50 text-indigo-700 border border-indigo-200 uppercase">{{ $trx->payment_method === 'transfer' && $trx->storeBankAccount ? 'TRANSFER (' . $trx->storeBankAccount->bank_name . ')' : $trx->payment_method }}</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right font-extrabold text-slate-900 tabular-nums whitespace-nowrap">
                            Rp {{ number_format($trx->grand_total, 0, ',', '.') }}
                        </td>
                        <td class="px-6 py-4 text-right">
                            <div class="flex justify-end gap-1.5">
                                <div class="relative"
                                     x-data="{
                                         open: false,
                                         menuTop: 0,
                                         menuLeft: 0,
                                         toggle($refs) {
                                             if (!this.open) {
                                                 const rect = $refs.printTrigger.getBoundingClientRect();
                                                 const menuHeight = 128;
                                                 const menuWidth = 192;
                                                 this.menuLeft = Math.max(8, Math.min(rect.right - menuWidth, window.innerWidth - menuWidth - 8));
                                                 this.menuTop = (window.innerHeight - rect.bottom) < menuHeight + 12
                                                     ? Math.max(8, rect.top - menuHeight - 6)
                                                     : rect.bottom + 6;
                                             }
                                             this.open = !this.open;
                                         }
                                     }"
                                     @click.away="open = false"
                                     @scroll.window="open = false">
                                    <button type="button" x-ref="printTrigger" @click="toggle($refs)" class="p-2 text-sky-600 hover:bg-sky-50 rounded-lg transition-colors flex items-center gap-1" title="Cetak Struk" aria-label="Cetak Struk">
                                        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/></svg>
                                        <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><polyline points="6 9 12 15 18 9"/></svg>
                                    </button>
                                    <template x-teleport="body">
                                        <div x-show="open"
                                             style="display:none;"
                                             :style="{ top: menuTop + 'px', left: menuLeft + 'px' }"
                                             x-transition
                                             class="fixed w-48 bg-white border border-slate-200 rounded-xl shadow-xl overflow-hidden z-[70]">
                                            <button type="button" @click="window.open('{{ route('transactions.receipt', $trx->id) }}', 'receipt', 'width=400,height=600'); open = false" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 border-b border-slate-100 font-medium">Pop-up Browser</button>
                                            <button type="button" @click="window.open('{{ route('transactions.kitchen-ticket', $trx->id) }}', 'kitchen', 'width=420,height=640'); open = false" class="w-full text-left px-4 py-2.5 text-sm text-sky-700 hover:bg-sky-50 border-b border-slate-100 font-semibold">Struk Dapur (Kitchen)</button>
                                            <button type="button" @click="window.printRawReceipt('{{ $trx->id }}', 'qz'); open = false" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 border-b border-slate-100 font-medium">QZ Tray (PC)</button>
                                            <button type="button" @click="window.printRawReceipt('{{ $trx->id }}', 'rawbt'); open = false" class="w-full text-left px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-50 font-medium">RawBT (Android)</button>
                                        </div>
                                    </template>
                                </div>
                                <a href="{{ route('transactions.receipt', $trx->id) }}" target="_blank" class="p-2 text-slate-500 hover:text-slate-800 hover:bg-slate-100 rounded-lg transition-colors" title="Lihat Struk" aria-label="Lihat Struk">
                                    <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                                </a>
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-6 py-12 text-center text-slate-500">
                            Belum ada transaksi pada filter yang dipilih.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($transactions->hasPages())
        <div class="px-6 py-4 border-t border-slate-100 bg-[#F8FAFC]">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/qz-tray@2.2.4/qz-tray.min.js"></script>
<script>
    window.printRawReceipt = async function(transactionId, method) {
        try {
            Swal.fire({
                title: 'Menyiapkan struk...',
                text: 'Silakan tunggu sebentar',
                toast: true,
                position: 'top-end',
                showConfirmButton: false,
                didOpen: () => { Swal.showLoading(); }
            });

            const response = await fetch(`/transactions/${transactionId}/raw-receipt`);
            const data = await response.json();
            if (!data.success) throw new Error(data.message || 'Gagal mengambil data struk');

            if (method === 'rawbt') {
                Swal.close();
                window.location.href = 'intent:' + encodeURIComponent(data.raw_text) + '#Intent;scheme=rawbt;package=ru.a402d.rawbtprinter;end;';
            } else if (method === 'qz') {
                if (!window.qz) throw new Error('QZ Tray library tidak dimuat.');
                if (!qz.websocket.isActive()) await qz.websocket.connect({ retries: 2, delay: 1 });
                let printer = data.printer_name || await qz.printers.getDefault();
                await qz.print(qz.configs.create(printer), [{ type: 'raw', format: 'plain', data: data.raw_text + '\n\n' }]);
                Swal.fire({ icon: 'success', title: 'Tercetak', text: 'Struk dikirim ke QZ Tray', toast: true, position: 'top-end', showConfirmButton: false, timer: 3000 });
            }
        } catch (error) {
            Swal.fire({ icon: 'error', title: 'Gagal Cetak', text: error.message || 'Terjadi kesalahan.', confirmButtonColor: '#0284c7' });
        }
    };
</script>
@endsection
