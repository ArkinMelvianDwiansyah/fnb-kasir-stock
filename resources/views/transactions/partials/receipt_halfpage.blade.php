@php

$ROWS_NO_FOOTER = 9;
$ROWS_WITH_FOOTER = 5;

// Build items array
$items = [];
foreach($transaction->items as $idx => $it) {
    $items[] = [
        'idx' => $idx + 1,
        'kode' => $it->product->sku ?? '',
        'nama' => $it->product->name ?? 'Produk Terhapus',
        'modifiers' => $it->modifiers_summary ?: null,
        'notes' => $it->notes ?? null,
        'qty' => rtrim(rtrim(number_format($it->qty, 3, '.', ''), '0'), '.') . ' ' . ($it->product->unit->name ?? 'PCS'),
        'harga' => $it->sell_price_snapshot,
        'disc' => 0, // No item disc currently in DB
        'subtotal' => $it->subtotal
    ];
}

$chunks = [];
$remaining = $items;

if (count($remaining) <= $ROWS_WITH_FOOTER) {
    $chunks[] = ['rows' => $remaining, 'isFirst' => true, 'isLast' => true];
} else {
    $isFirst = true;
    while (count($remaining) > $ROWS_WITH_FOOTER) {
        $take = min($ROWS_NO_FOOTER, count($remaining) - $ROWS_WITH_FOOTER);
        $rows = array_splice($remaining, 0, $take);
        $chunks[] = ['rows' => $rows, 'isFirst' => $isFirst, 'isLast' => false];
        $isFirst = false;
    }
    $chunks[] = ['rows' => $remaining, 'isFirst' => false, 'isLast' => true];
}

$totalPages = count($chunks);
$carry = 0;
@endphp

<div class="nota-container">
<style>
.nota-container { max-width: 900px; width: 100%; }
.nota-container * { box-sizing: border-box; }
.nota-container .nota {
    width: 100%;
    aspect-ratio: 9.5 / 5.5;
    padding: 5mm 8mm;
    font-family: 'Courier New', Courier, ui-monospace, SFMono-Regular, monospace;
    font-size: 10pt;
    line-height: 1.25;
    color: #000;
    position: relative;
    display: flex;
    flex-direction: column;
    background: #fff;
    page-break-after: always;
    box-shadow: 0 2px 10px rgba(0,0,0,0.18);
    margin-bottom: 20px;
}
.nota-container .nota:last-child {
    page-break-after: auto;
    margin-bottom: 0;
}
.nota-container .party-row {
    display: flex;
    justify-content: space-between;
    border-bottom: 2px solid #000;
    padding-bottom: 4px;
    margin-bottom: 4px;
    flex-shrink: 0;
}
.nota-container .party-col { width: 48%; }
.nota-container .party-col .party-label { font-size: 9pt; font-weight: 700; letter-spacing: 0.5px; color: #444; }
.nota-container .party-col .party-name { font-size: 11.5pt; font-weight: 700; margin-top: 1px; word-break: break-word; }
.nota-container .party-col .party-line { font-size: 9.5pt; word-break: break-word; }
.nota-container .party-col .party-line b { font-weight: 700; }
.nota-container .cont-tag { font-size: 9pt; color: #555; font-style: italic; margin-top: 1px; }

.nota-container .doc-meta-row {
    display: flex;
    justify-content: space-between;
    font-size: 9pt;
    margin-bottom: 4px;
    flex-shrink: 0;
}

.nota-container .carry-row {
    font-size: 9pt;
    font-style: italic;
    padding: 2px 2px;
    display: flex;
    justify-content: space-between;
    border-top: 1px dashed #777;
    border-bottom: 1px dashed #777;
    margin-bottom: 2px;
    flex-shrink: 0;
}
.nota-container .carry-row .val { font-weight: 700; font-style: normal; }

.nota-container .table-scroll { flex: 1 1 auto; overflow: hidden; }

.nota-container table.hp-item-table { width: 100%; border-collapse: collapse; font-size: 9pt; margin-bottom: 4px; }
.nota-container .hp-item-table th, .nota-container .hp-item-table td { border: 1px solid #000; padding: 2.5px 4px; vertical-align: top; overflow-wrap: break-word; }
.nota-container .hp-item-table th { text-align: center; font-weight: 700; }
.nota-container .hp-item-table td.c-no { text-align: center; width: 30px; }
.nota-container .hp-item-table td.c-kode { width: 85px; word-break: break-word; }
.nota-container .hp-item-table td.c-nama { text-align: left; word-break: break-word; }
.nota-container .hp-item-table td.c-jml { text-align: center; width: 65px; word-break: break-word; }
.nota-container .hp-item-table td.c-harga, .nota-container .hp-item-table td.c-disc, .nota-container .hp-item-table td.c-sub { text-align: right; width: 95px; white-space: nowrap; }

.nota-container .bottom-area { display: flex; justify-content: space-between; align-items: flex-start; margin-top: 4px; flex-shrink: 0; }
.nota-container .left-notes { width: 54%; font-size: 9pt; }
.nota-container .left-notes .catatan-lbl { font-weight: 700; }
.nota-container .terbilang { font-weight: 700; font-style: italic; text-decoration: underline; margin-top: 4px; font-size: 9.5pt; line-height: 1.25; word-break: break-word; }

.nota-container .summary-box { width: 42%; font-size: 9.5pt; }
.nota-container .summary-row { display: flex; justify-content: space-between; padding: 0.5px 0; }
.nota-container .summary-row .val { min-width: 90px; text-align: right; display: inline-block; white-space: nowrap; overflow: hidden; }
.nota-container .summary-row.total { font-weight: 700; font-size: 10.5pt; border-top: 1px solid #000; margin-top: 2px; padding-top: 2px; }

.nota-container .sign-title { text-align: center; font-weight: 700; font-size: 9.5pt; letter-spacing: 0.5px; margin-top: 10px; flex-shrink: 0; }
.nota-container .sign-area { display: flex; justify-content: space-between; margin-top: 24px; font-size: 9pt; text-align: center; flex-shrink: 0; }
.nota-container .sign-col { width: 31%; }
.nota-container .sign-line { margin-top: 30px; border-top: 1px solid #000; padding-top: 2px; }
.nota-container .sign-col .role-name { font-weight: 700; text-transform: uppercase; }
.nota-container .sign-col .role-desc { color: #555; font-size: 8.5pt; }

.nota-container .page-footer-note { font-size: 8pt; text-align: right; margin-top: auto; padding-top: 4px; color: #333; flex-shrink: 0; }

@media print {
    body.print-halfpage .nota-container .nota { width: 9.5in; height: 5.5in; aspect-ratio: unset; box-shadow: none; margin-bottom: 0; }
}
</style>

@foreach($chunks as $i => $chunk)
    @php
        $pageNum = $i + 1;
        $pageSum = array_reduce($chunk['rows'], function($s, $r) { return $s + $r['subtotal']; }, 0);
    @endphp
    
    <div class="nota">
        @if($chunk['isFirst'])
        <div style="text-align: center; margin-bottom: 12px; border-bottom: 2px solid #000; padding-bottom: 8px;">
            @php $st = $transaction->shift->store ?? (\App\Models\Store::first()); @endphp
            @if($st && $st->logo_path)
                <img src="{{ asset('storage/' . $st->logo_path) }}" style="display: inline-block; max-height: 50px; margin-bottom: 4px; filter: grayscale(100%);">
            @endif
            <div style="font-size: 13.5pt; font-weight: 700; letter-spacing: 2px; text-transform: uppercase;">NOTA PENJUALAN</div>
        </div>
        <div class="party-row">
          <div class="party-col">
            <div class="party-label">DARI</div>
            <div class="party-name">{{ $transaction->shift->store->name ?? 'TOKO KAMI' }}</div>
            <div class="party-line">{{ $transaction->shift->store->address ?? 'Alamat' }}</div>
            <div class="party-line"><b>Telepon:</b> {{ $transaction->shift->store->phone ?? '-' }}</div>
          </div>
          <div class="party-col" style="text-align:right">
            <div class="party-label">LAPORAN UNTUK</div>
            <div class="party-name">{{ $transaction->customer ? $transaction->customer->name : ($transaction->guest_name ?: 'Umum') }}</div>
            @if($transaction->customer && $transaction->guest_name)
                <div class="party-line"><b>Tamu:</b> {{ $transaction->guest_name }}</div>
            @endif
            @if($transaction->order_type_label)
                <div class="party-line"><b>Tipe:</b> {{ $transaction->order_type_label }}@if($transaction->table_number) (Meja {{ $transaction->table_number }})@endif</div>
            @endif
            @if($transaction->customer && $transaction->customer->address)
                <div class="party-line">{{ $transaction->customer->address }}</div>
            @endif
            @if($transaction->customer && $transaction->customer->phone)
                <div class="party-line"><b>No HP:</b> {{ $transaction->customer->phone }}</div>
            @endif
          </div>
        </div>
        <div class="doc-meta-row">
          <div>No Transaksi: <span>{{ $transaction->receipt_number }}</span></div>
          <div>Tanggal: <span>{{ $transaction->created_at->format('d/m/Y H:i') }}</span> | Kasir: <span>{{ Str::words($transaction->user->name ?? 'Kasir', 1, '') }}</span></div>
        </div>
        @else
        <div class="party-row">
          <div class="party-col">
            <div class="party-name">{{ $transaction->shift->store->name ?? 'TOKO KAMI' }}</div>
            <div class="cont-tag">(Lanjutan Nota No. {{ $transaction->receipt_number }} — Hal. {{ $pageNum }})</div>
          </div>
          <div class="party-col" style="text-align:right">
            <div class="party-name">{{ $transaction->customer ? $transaction->customer->name : 'Umum' }}</div>
          </div>
        </div>
        <div class="doc-meta-row">
          <div>No Transaksi: {{ $transaction->receipt_number }}</div>
          <div>Halaman {{ $pageNum }} dari {{ $totalPages }}</div>
        </div>
        @endif
        
        @if(!$chunk['isFirst'])
        <div class="carry-row"><span>Pindahan dari halaman sebelumnya</span><span class="val">Rp {{ number_format($carry, 0, ',', '.') }}</span></div>
        @endif
        
        <div class="table-scroll">
          <table class="hp-item-table">
            <thead>
              <tr>
                <th style="width:25px">No.</th>
                <th style="width:65px">Kode</th>
                <th>Nama Barang</th>
                <th style="width:55px">Jumlah</th>
                <th style="width:80px">Harga</th>
                <th style="width:70px">Disc(Rp)</th>
                <th style="width:80px">Subtotal</th>
              </tr>
            </thead>
            <tbody>
              @foreach($chunk['rows'] as $r)
              <tr>
                <td class="c-no">{{ $r['idx'] }}</td>
                <td class="c-kode">{{ $r['kode'] }}</td>
                <td class="c-nama">
                    {{ $r['nama'] }}
                    @if(!empty($r['modifiers']))
                        <div style="font-size: 7.5pt; color: #111;">+ {{ $r['modifiers'] }}</div>
                    @endif
                    @if(!empty($r['notes']))
                        <div style="font-size: 7.5pt; color: #444; font-style: italic;">* {{ $r['notes'] }}</div>
                    @endif
                </td>
                <td class="c-jml">{{ $r['qty'] }}</td>
                <td class="c-harga">{{ number_format($r['harga'], 0, ',', '.') }}</td>
                <td class="c-disc">{{ number_format($r['disc'], 0, ',', '.') }}</td>
                <td class="c-sub">{{ number_format($r['subtotal'], 0, ',', '.') }}</td>
              </tr>
              @endforeach
            </tbody>
          </table>
        </div>
        
        @php $carry += $pageSum; @endphp
        
        @if(!$chunk['isLast'])
        <div class="carry-row"><span>Dibawa ke halaman berikutnya</span><span class="val">Rp {{ number_format($carry, 0, ',', '.') }}</span></div>
        @endif
        
        @if($chunk['isLast'])
        <div class="bottom-area">
          <div class="left-notes">
            <div><span class="catatan-lbl">Catatan:</span></div>
            <div style="font-style:italic">
                @if(isset($globalStore) && $globalStore->receipt_footer)
                    {!! nl2br(e($globalStore->receipt_footer)) !!}
                @else
                    Terima kasih telah berbelanja.
                @endif
            </div>
            <div class="terbilang">{{ trim(terbilang($transaction->grand_total)) }} Rupiah</div>
          </div>
          <div class="summary-box">
            <div class="summary-row"><span>SubTotal :</span><span class="val">{{ number_format($transaction->subtotal, 0, ',', '.') }}</span></div>
            <div class="summary-row"><span>Disc :</span><span class="val">{{ number_format($transaction->discount, 0, ',', '.') }}</span></div>
            <div class="summary-row"><span>Packaging/Delivery :</span><span class="val">{{ number_format($transaction->shipping_cost, 0, ',', '.') }}</span></div>
            <div class="summary-row total"><span>TOTAL :</span><span class="val">{{ number_format($transaction->grand_total, 0, ',', '.') }}</span></div>
          </div>
        </div>
        
        <div class="sign-title">TANDA TANGAN</div>
        <div class="sign-area">
          <div class="sign-col">
            <div class="sign-line"></div>
            <div class="role-name">{{ $transaction->customer ? $transaction->customer->name : 'UMUM' }}</div>
            <div class="role-desc">Konsumen</div>
          </div>
          <div class="sign-col">
            <div class="sign-line"></div>
            <div class="role-name">{{ Str::words($transaction->user->name ?? 'Kasir', 1, '') }}</div>
            <div class="role-desc">Sales PIC</div>
          </div>
          <div class="sign-col">
            <div class="sign-line"></div>
            <div class="role-name">ADMIN PUSAT</div>
            <div class="role-desc">{{ $transaction->shift->store->name ?? 'Toko' }}</div>
          </div>
        </div>
        @endif
        
        <div class="page-footer-note">Halaman {{ $pageNum }} / {{ $totalPages }} — {{ $transaction->receipt_number }}</div>
    </div>
@endforeach
</div>
