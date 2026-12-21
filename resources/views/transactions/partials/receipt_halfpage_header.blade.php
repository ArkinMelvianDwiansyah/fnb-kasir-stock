<style>
    .hp-header { display: flex; justify-content: space-between; margin-bottom: 12px; }
    .hp-col { width: 48%; }
    .hp-title { font-weight: bold; font-size: 10pt; border-bottom: 2px solid #2563eb; color: #1e3a8a; padding-bottom: 4px; margin-bottom: 8px; letter-spacing: 1px; }
    .hp-text { font-size: 8pt; line-height: 1.5; color: #222; }
</style>
<div class="hp-header">
    <div class="hp-col">
        <div class="hp-title">DARI</div>
        <div class="hp-text bold" style="font-size: 9.5pt;">{{ $transaction->shift->store->name ?? 'TOKO KAMI' }}</div>
        <div class="hp-text">{{ $transaction->shift->store->address ?? 'Alamat Toko' }}</div>
        <div class="hp-text"><b>Telepon:</b> {{ $transaction->shift->store->phone ?? '-' }}</div>
    </div>
    <div class="hp-col">
        <div class="hp-title">LAPORAN UNTUK</div>
        <div class="hp-text bold" style="font-size: 9.5pt;">{{ $transaction->customer ? $transaction->customer->name : 'Umum' }}</div>
        @if($transaction->customer)
            @if($transaction->customer->address)
                <div class="hp-text">{{ $transaction->customer->address }}</div>
            @endif
            <div class="hp-text"><b>No HP:</b> {{ $transaction->customer->phone ?? '-' }}</div>
        @endif
    </div>
</div>
<div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-size: 8pt; border-bottom: 1px solid #000; padding-bottom: 4px;">
    <div><b>No Transaksi:</b> {{ $transaction->receipt_number }}</div>
    <div><b>Tanggal:</b> {{ $transaction->created_at->format('d/m/Y H:i') }} | <b>Kasir:</b> {{ Str::words($transaction->user->name ?? 'Kasir', 1, '') }}</div>
</div>
