    @if(isset($globalStore) && $globalStore->logo_path)
    <div class="center" style="margin-bottom: 8px;">
        <img src="{{ asset('storage/' . $globalStore->logo_path) }}" alt="Logo" style="max-width: 100%; max-height: 50px; object-fit: contain; margin: 0 auto;">
    </div>
    @endif
    <div class="center store-name bold">{{ $transaction->shift->store->name ?? 'TOKO KAMI' }}</div>
    <div class="center store-meta">{{ $transaction->shift->store->address ?? 'Alamat Toko' }}</div>
    <div class="center store-meta">Telp: {{ $transaction->shift->store->phone ?? '-' }}</div>
    @if(isset($globalStore) && $globalStore->tax_number)
    <div class="center store-meta">NPWP: {{ $globalStore->tax_number }}</div>
    @endif
    <div class="divider"></div>
    <div class="meta-row"><span>No: {{ $transaction->receipt_number }}</span></div>
    <div class="meta-row">
        <span>Kasir: {{ Str::words($transaction->user->name ?? 'Kasir', 1, '') }}</span>
        <span>{{ $transaction->created_at->format('d/m/y H:i') }}</span>
    </div>
    <div class="meta-row" style="margin-top: 2px;">
        <span>Pelanggan: {{ $transaction->customer ? $transaction->customer->name . ($transaction->customer->phone ? ' (' . $transaction->customer->phone . ')' : '') : ($transaction->guest_name ?: 'Umum') }}</span>
    </div>
    @if($transaction->customer && $transaction->guest_name)
    <div class="meta-row" style="margin-top: 1px;">
        <span>Tamu: {{ $transaction->guest_name }}</span>
    </div>
    @endif
    @if($transaction->order_type_label)
    <div class="meta-row" style="margin-top: 1px;">
        <span>Tipe: {{ $transaction->order_type_label }}</span>
        @if($transaction->table_number)
        <span>Meja: {{ $transaction->table_number }}</span>
        @endif
    </div>
    @endif
    <div class="divider"></div>
