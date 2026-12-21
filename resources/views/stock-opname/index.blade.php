@extends('layouts.app')

@section('title', 'Stock Opname')

@section('content')
<div class="space-y-6" x-data="{ openCreateModal: false }">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Stock Opname Terjadwal</h1>
            <p class="text-sm text-slate-600 mt-1">Hitung fisik stok gudang/rak secara berkala dan cocokkan selisihnya dengan sistem.</p>
        </div>

        <button type="button" @click="openCreateModal = true" class="px-4 py-2.5 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-semibold shadow-sm shadow-emerald-500/20 inline-flex items-center gap-2 transition-colors shrink-0">
            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"></line><line x1="5" y1="12" x2="19" y2="12"></line></svg>
            Buat Sesi Opname
        </button>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-sm text-left text-slate-600">
                <thead class="text-[11px] text-slate-500 uppercase tracking-wider bg-[#F8FAFC] border-b border-slate-200/80">
                    <tr>
                        <th class="px-6 py-3.5 font-semibold">No. Opname</th>
                        <th class="px-6 py-3.5 font-semibold">Petugas</th>
                        <th class="px-6 py-3.5 font-semibold text-center">Jumlah Produk</th>
                        <th class="px-6 py-3.5 font-semibold text-center">Status</th>
                        <th class="px-6 py-3.5 font-semibold">Catatan</th>
                        <th class="px-6 py-3.5 font-semibold">Waktu</th>
                        <th class="px-6 py-3.5 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($opnames as $op)
                    <tr class="hover:bg-slate-50/80 transition-colors">
                        <td class="px-6 py-3.5 font-bold text-slate-900">{{ $op->opname_number }}</td>
                        <td class="px-6 py-3.5">{{ $op->user->name ?? 'Admin' }}</td>
                        <td class="px-6 py-3.5 text-center">
                            <span class="px-2.5 py-1 rounded-lg text-xs font-semibold tabular-nums bg-slate-100 text-slate-700">{{ $op->items_count }} Item</span>
                        </td>
                        <td class="px-6 py-3.5 text-center">
                            @if($op->status === 'completed')
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-green-50 text-green-700 border border-green-200">Selesai</span>
                            @else
                                <span class="inline-flex items-center px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">Draft</span>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-slate-500 max-w-xs truncate">{{ $op->notes ?: '-' }}</td>
                        <td class="px-6 py-3.5 text-xs text-slate-500 whitespace-nowrap tabular-nums">
                            <div>Dibuat: {{ $op->created_at->format('d M Y H:i') }}</div>
                            @if($op->completed_at)
                                <div class="text-green-600 font-medium">Selesai: {{ $op->completed_at->format('d M Y H:i') }}</div>
                            @endif
                        </td>
                        <td class="px-6 py-3.5 text-right">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('stock-opname.show', $op) }}" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 text-slate-800 rounded-xl text-xs font-semibold transition-colors">
                                    {{ $op->status === 'draft' ? 'Input Fisik' : 'Lihat Hasil' }}
                                </a>
                                @if($op->status === 'draft')
                                <form action="{{ route('stock-opname.destroy', $op) }}" method="POST" onsubmit="event.preventDefault(); confirmDelete(this, 'Draft {{ $op->opname_number }}');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="px-3 py-1.5 bg-red-50 hover:bg-red-100 text-red-600 rounded-lg text-xs font-medium transition-colors">
                                        Hapus
                                    </button>
                                </form>
                                @endif
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-6 py-12 text-center text-slate-500">
                            Belum ada sesi Stock Opname. Klik <strong>Buat Sesi Opname</strong> untuk memulai penghitungan fisik stok.
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($opnames->hasPages())
        <div class="px-6 py-4 border-t border-slate-200 bg-slate-50">
            {{ $opnames->links() }}
        </div>
        @endif
    </div>

    <!-- Modal Buat Sesi Opname -->
    <div x-show="openCreateModal" class="fixed inset-0 z-50 flex items-center justify-center p-4" style="display:none;" x-cloak>
        <div class="fixed inset-0 bg-slate-900/50 backdrop-blur-sm" @click="openCreateModal = false"></div>
        <div class="bg-white rounded-2xl shadow-xl border border-slate-200 w-full max-w-md z-10 overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex justify-between items-center">
                <h3 class="text-lg font-bold text-slate-800">Buat Sesi Stock Opname</h3>
                <button @click="openCreateModal = false" class="text-slate-400 hover:text-slate-600">&times;</button>
            </div>
            <form action="{{ route('stock-opname.store') }}" method="POST" class="p-6 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Cakupan Kategori</label>
                    <select name="category_id" class="w-full px-3 py-2.5 border border-slate-300 rounded-lg bg-slate-50 text-sm focus:ring-emerald-500 focus:border-emerald-500">
                        <option value="">Semua Kategori Produk</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-slate-700 mb-1">Catatan Opname (Opsional)</label>
                    <textarea name="notes" rows="2" placeholder="Misal: Opname rutin rak pakan minggu ke-2" class="w-full px-3 py-2 border border-slate-300 rounded-lg text-sm focus:ring-emerald-500 focus:border-emerald-500"></textarea>
                </div>
                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" @click="openCreateModal = false" class="px-4 py-2 border border-slate-200 rounded-lg text-sm font-medium text-slate-600 hover:bg-slate-50">Batal</button>
                    <button type="submit" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-sm font-semibold">Mulai Opname</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
