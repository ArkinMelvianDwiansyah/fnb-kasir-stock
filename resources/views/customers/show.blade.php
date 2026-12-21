@extends('layouts.app')

@section('title', 'Detail Pelanggan')

@section('content')
<div class="space-y-6">
    
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <div class="flex items-center gap-2">
                <a href="{{ route('customers.index') }}" class="text-slate-400 hover:text-emerald-600 transition-colors">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                </a>
                <h1 class="text-2xl font-bold text-slate-800">Detail Pelanggan</h1>
            </div>
            <p class="text-slate-500 mt-1 ml-7">Riwayat transaksi dan informasi lengkap pelanggan.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Customer Info Card -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col gap-4">
            <div class="flex items-center gap-4 mb-2">
                <div class="w-16 h-16 bg-emerald-100 text-emerald-600 rounded-full flex items-center justify-center text-2xl font-black shrink-0">
                    {{ strtoupper(substr($customer->name, 0, 1)) }}
                </div>
                <div>
                    <h2 class="text-xl font-bold text-slate-800">{{ $customer->name }}</h2>
                    <div class="flex items-center gap-2 mt-1">
                        @if($customer->is_active)
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-green-100 text-green-700 tracking-wider uppercase">Aktif</span>
                        @else
                            <span class="inline-flex items-center px-2 py-0.5 rounded-md text-[10px] font-bold bg-slate-100 text-slate-600 tracking-wider uppercase">Nonaktif</span>
                        @endif
                        <span class="text-xs text-slate-400">Bergabung: {{ $customer->created_at->format('M Y') }}</span>
                    </div>
                </div>
            </div>

            <div class="space-y-3 pt-4 border-t border-slate-100">
                <div>
                    <p class="text-xs text-slate-500 mb-0.5 uppercase tracking-wider font-semibold">NIK (KTP)</p>
                    <p class="text-sm font-mono text-slate-800 font-medium">{{ $customer->nik ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 mb-0.5 uppercase tracking-wider font-semibold">Telepon</p>
                    <p class="text-sm text-slate-800">{{ $customer->phone ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 mb-0.5 uppercase tracking-wider font-semibold">Email</p>
                    <p class="text-sm text-slate-800">{{ $customer->email ?? '-' }}</p>
                </div>
                <div>
                    <p class="text-xs text-slate-500 mb-0.5 uppercase tracking-wider font-semibold">Alamat</p>
                    <p class="text-sm text-slate-800">{{ $customer->address ?? '-' }}</p>
                </div>
                @if($customer->notes)
                <div>
                    <p class="text-xs text-slate-500 mb-0.5 uppercase tracking-wider font-semibold">Catatan</p>
                    <p class="text-sm text-slate-800 italic bg-slate-50 p-2 rounded border border-slate-100">{{ $customer->notes }}</p>
                </div>
                @endif
            </div>
        </div>

        <!-- Metrics Cards -->
        <div class="lg:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-4">
            
            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Total Belanja</p>
                        <h3 class="text-3xl font-black text-slate-800 mt-1">Rp {{ number_format($totalBelanja, 0, ',', '.') }}</h3>
                    </div>
                    <div class="p-3 bg-emerald-50 rounded-xl text-emerald-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2v20M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6"></path></svg>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-4">Sepanjang waktu (Lifetime value)</p>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Frekuensi Belanja</p>
                        <h3 class="text-3xl font-black text-slate-800 mt-1">{{ number_format($frekuensiBelanja) }} <span class="text-lg text-slate-400 font-medium">kali</span></h3>
                    </div>
                    <div class="p-3 bg-blue-50 rounded-xl text-blue-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"></circle><circle cx="20" cy="21" r="1"></circle><path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path></svg>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-4">Total kedatangan pelanggan</p>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Rata-rata Belanja</p>
                        <h3 class="text-2xl font-black text-slate-800 mt-1">Rp {{ number_format($rataRataBelanja, 0, ',', '.') }}</h3>
                    </div>
                    <div class="p-3 bg-amber-50 rounded-xl text-amber-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path><path d="M22 12A10 10 0 0 0 12 2v10z"></path></svg>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-4">Per satu kali checkout</p>
            </div>

            <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
                <div class="flex items-start justify-between">
                    <div>
                        <p class="text-sm font-medium text-slate-500">Transaksi Terakhir</p>
                        <h3 class="text-xl font-bold text-slate-800 mt-1">{{ $transaksiTerakhir ? $transaksiTerakhir->created_at->format('d M Y') : '-' }}</h3>
                        @if($transaksiTerakhir)
                            <p class="text-sm font-medium text-emerald-600 mt-0.5">Rp {{ number_format($transaksiTerakhir->grand_total, 0, ',', '.') }}</p>
                        @endif
                    </div>
                    <div class="p-3 bg-purple-50 rounded-xl text-purple-600">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><polyline points="12 6 12 12 16 14"></polyline></svg>
                    </div>
                </div>
                <p class="text-xs text-slate-400 mt-4">{{ $transaksiTerakhir ? $transaksiTerakhir->created_at->diffForHumans() : 'Belum ada transaksi' }}</p>
            </div>

        </div>
    </div>

    <!-- Transaction History Table -->
    <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100 bg-slate-50">
            <h3 class="font-bold text-slate-800">Riwayat Transaksi</h3>
        </div>
        
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-500">
                <thead class="text-xs text-slate-700 uppercase bg-slate-50 border-b border-slate-200">
                    <tr>
                        <th scope="col" class="px-6 py-4 font-semibold">Tanggal & Waktu</th>
                        <th scope="col" class="px-6 py-4 font-semibold">No. Struk</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Metode</th>
                        <th scope="col" class="px-6 py-4 font-semibold">Status</th>
                        <th scope="col" class="px-6 py-4 font-semibold text-right">Total</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($transactions as $tx)
                    <tr class="hover:bg-slate-50/70 transition-colors">
                        <td class="px-6 py-4 whitespace-nowrap text-slate-600">
                            {{ $tx->created_at->format('d/m/Y') }} <span class="text-slate-400 text-xs ml-1">{{ $tx->created_at->format('H:i') }}</span>
                        </td>
                        <td class="px-6 py-4 font-medium text-slate-800">
                            <a href="{{ route('transactions.receipt', $tx->id) }}" target="_blank" class="hover:text-emerald-600 underline decoration-dashed underline-offset-4">
                                {{ $tx->receipt_number }}
                            </a>
                        </td>
                        <td class="px-6 py-4">
                            <span class="uppercase text-xs font-bold">{{ $tx->payment_method }}</span>
                        </td>
                        <td class="px-6 py-4">
                            @if($tx->status === 'completed')
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-emerald-50 text-emerald-700">Selesai</span>
                            @else
                                <span class="inline-flex items-center px-2 py-1 rounded text-xs font-medium bg-red-50 text-red-700">Dibatalkan (Void)</span>
                            @endif
                        </td>
                        <td class="px-6 py-4 text-right font-semibold {{ $tx->status === 'voided' ? 'text-slate-400 line-through' : 'text-slate-800' }}">
                            Rp {{ number_format($tx->grand_total, 0, ',', '.') }}
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-6 py-12 text-center text-slate-500">
                            Pelanggan ini belum memiliki riwayat transaksi.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        
        @if($transactions->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $transactions->links() }}
        </div>
        @endif
    </div>
</div>
@endsection
