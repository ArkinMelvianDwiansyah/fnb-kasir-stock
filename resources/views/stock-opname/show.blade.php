@extends('layouts.app')

@section('title', 'Lembar Stock Opname ' . $stockOpname->opname_number)

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <div>
            <div class="flex items-center gap-3">
                <a href="{{ route('stock-opname.index') }}" class="px-3 py-1.5 bg-white border border-slate-200 hover:bg-slate-50 rounded-lg text-xs font-semibold text-slate-700">
                    &larr; Kembali
                </a>
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">{{ $stockOpname->opname_number }}</h1>
                @if($stockOpname->status === 'completed')
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-green-50 text-green-700 border border-green-200">Selesai</span>
                @else
                    <span class="px-2.5 py-1 rounded-lg text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">Draft</span>
                @endif
            </div>
            <p class="text-slate-600 text-sm mt-1">
                Petugas: <strong>{{ $stockOpname->user->name ?? 'Admin' }}</strong> &middot;
                Total: <strong>{{ $allItemsCount }}</strong> item &middot;
                Selisih ditemukan: <strong class="{{ $diffItemsCount > 0 ? 'text-amber-600' : 'text-green-600' }}">{{ $diffItemsCount }}</strong> item
            </p>
        </div>
    </div>

    <!-- Filter Pencarian Item -->
    <div class="bg-white p-4 rounded-2xl border border-slate-200/80 flex flex-wrap items-center justify-between gap-3">
        <form method="GET" action="{{ route('stock-opname.show', $stockOpname) }}" class="flex flex-wrap items-center gap-3 flex-1">
            <input type="text" name="search" value="{{ $search }}" placeholder="Cari nama produk atau SKU..." class="w-full sm:w-72 px-3.5 py-2 border border-slate-200 rounded-xl text-sm bg-[#F8FAFC] focus:bg-white focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500">
            <label class="inline-flex items-center gap-2 text-sm text-slate-700 cursor-pointer">
                <input type="checkbox" name="only_diff" value="1" {{ $onlyDiff ? 'checked' : '' }} onchange="this.form.submit()" class="rounded border-slate-300 text-emerald-600 focus:ring-emerald-500">
                Hanya tampilkan yang berselisih
            </label>
            <button type="submit" class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-xl text-sm font-semibold transition-colors">Filter</button>
            @if($search || $onlyDiff)
                <a href="{{ route('stock-opname.show', $stockOpname) }}" class="text-sm text-slate-500 hover:text-slate-800 underline">Reset</a>
            @endif
        </form>
    </div>

    <form id="opnameForm" method="POST" action="{{ route('stock-opname.update', $stockOpname) }}">
        @csrf
        <input type="hidden" name="_method" id="opnameMethodInput" value="PUT">

        <div class="bg-white rounded-2xl border border-slate-200/80 overflow-hidden">
            @if($stockOpname->status === 'draft')
            <div class="px-6 py-4 bg-slate-50 border-b border-slate-200 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3">
                <input type="text" name="notes" value="{{ old('notes', $stockOpname->notes) }}" placeholder="Catatan opname..." class="w-full sm:w-96 px-3 py-2 border border-slate-300 rounded-lg text-sm bg-white">
                <div class="flex items-center gap-2">
                    <button type="submit" onclick="document.getElementById('opnameMethodInput').value='PUT';" class="px-4 py-2 bg-white border border-slate-300 hover:bg-slate-100 text-slate-800 rounded-lg text-sm font-semibold">
                        Simpan Draft
                    </button>
                    <button type="submit" formaction="{{ route('stock-opname.finalize', $stockOpname) }}" formmethod="POST"
                            onclick="if(!confirm('Selesaikan opname ini? Stok fisik akan langsung menimpa stok sistem saat ini.')) return false; document.getElementById('opnameMethodInput').value='POST';"
                            class="px-4 py-2 bg-emerald-500 hover:bg-emerald-600 text-white rounded-lg text-sm font-semibold shadow-sm shadow-emerald-500/20">
                        Selesaikan &amp; Terapkan Stok
                    </button>
                </div>
            </div>
            @endif

            <div class="overflow-x-auto">
                <table class="w-full text-sm text-left text-slate-600">
                    <thead class="text-xs text-slate-700 uppercase bg-slate-50 border-b border-slate-200">
                        <tr>
                            <th class="px-6 py-3 font-semibold">Produk</th>
                            <th class="px-6 py-3 font-semibold">Kategori</th>
                            <th class="px-6 py-3 font-semibold text-right">Stok Sistem</th>
                            <th class="px-6 py-3 font-semibold text-center w-44">Stok Fisik</th>
                            <th class="px-6 py-3 font-semibold text-right">Selisih</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($items as $item)
                        @php
                            $unitAbbr = $item->product?->unit?->abbreviation ?? 'pcs';
                            $sysFormatted = rtrim(rtrim(number_format((float)$item->system_qty, 3, '.', ''), '0'), '.') ?: '0';
                            $physVal = rtrim(rtrim(number_format((float)$item->physical_qty, 3, '.', ''), '0'), '.') ?: '0';
                            $diffVal = (float)$item->difference;
                        @endphp
                        <tr class="hover:bg-slate-50/70" x-data="{ sys: {{ (float)$item->system_qty }}, phys: {{ (float)$item->physical_qty }} }">
                            <td class="px-6 py-3">
                                <p class="font-bold text-slate-800">{{ $item->product->name ?? 'Produk Terhapus' }}</p>
                                <p class="text-xs text-slate-500">SKU: {{ $item->product->sku ?? '-' }}</p>
                            </td>
                            <td class="px-6 py-3">{{ $item->product?->category?->name ?? '-' }}</td>
                            <td class="px-6 py-3 text-right font-mono">{{ $sysFormatted }} {{ $unitAbbr }}</td>
                            <td class="px-6 py-3 text-center">
                                @if($stockOpname->status === 'draft')
                                    <div class="inline-flex items-center gap-1.5">
                                        <input type="number" step="0.001" min="0"
                                               name="items[{{ $item->id }}]"
                                               x-model.number="phys"
                                               class="w-28 px-2.5 py-1.5 border border-slate-300 rounded-lg text-right font-semibold text-slate-800 focus:ring-emerald-500 focus:border-emerald-500">
                                        <span class="text-xs text-slate-500">{{ $unitAbbr }}</span>
                                    </div>
                                @else
                                    <span class="font-semibold text-slate-800">{{ $physVal }} {{ $unitAbbr }}</span>
                                @endif
                            </td>
                            <td class="px-6 py-3 text-right font-mono font-bold">
                                @if($stockOpname->status === 'draft')
                                    <span :class="(phys - sys) > 0 ? 'text-emerald-600' : ((phys - sys) < 0 ? 'text-red-600' : 'text-slate-400')"
                                          x-text="((phys - sys) > 0 ? '+' : '') + Number((phys - sys).toFixed(3))"></span>
                                @else
                                    <span class="{{ $diffVal > 0 ? 'text-emerald-600' : ($diffVal < 0 ? 'text-red-600' : 'text-slate-400') }}">
                                        {{ $diffVal > 0 ? '+' : '' }}{{ rtrim(rtrim(number_format($diffVal, 3, '.', ''), '0'), '.') ?: '0' }}
                                    </span>
                                @endif
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="px-6 py-10 text-center text-slate-500">Tidak ada item yang cocok.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </form>
</div>
@endsection
