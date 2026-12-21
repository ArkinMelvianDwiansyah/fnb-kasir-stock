<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<title>Struk #{{ $transaction->receipt_number }} - Print</title>
<style>
  :root {
    --paper: #ffffff;
    --ink: #1a1a1a;
    --muted: #666;
    --bg: #e9e9e4;
    --accent: #c0392b;
  }

  * { box-sizing: border-box; }

  body {
    background: var(--bg);
    font-family: 'Segoe UI', sans-serif;
    margin: 0;
    padding: 24px;
    color: var(--ink);
  }

  .ui-chrome {
    max-width: 900px;
    margin: 0 auto 24px auto;
  }

  .ui-chrome h1 {
    font-size: 18px;
    margin-bottom: 4px;
  }

  .ui-chrome p {
    font-size: 13px;
    color: var(--muted);
    line-height: 1.5;
    margin: 4px 0;
  }

  .ui-chrome .stress-note {
    background: #fff3cd;
    border: 1px solid #e0c46c;
    padding: 10px 14px;
    border-radius: 6px;
    font-size: 12.5px;
    margin-top: 10px;
  }

  .controls {
    max-width: 900px;
    margin: 0 auto 20px auto;
    display: flex;
    gap: 10px;
  }

  .controls button {
    font-size: 13px;
    padding: 8px 14px;
    border-radius: 6px;
    border: 1px solid #999;
    background: #fff;
    cursor: pointer;
  }

  .controls button:hover { background: #f0f0f0; }
  .controls .btn-back { background: #1e293b; color: white; border-color: #0f172a; text-decoration: none; display: inline-flex; align-items: center; justify-content: center; padding: 8px 14px; border-radius: 6px; font-size: 13px; }
  .controls .btn-back:hover { background: #334155; }

  .stage {
    display: flex;
    gap: 32px;
    justify-content: center;
    align-items: flex-start;
    flex-wrap: wrap;
  }

  .col {
    display: flex;
    flex-direction: column;
    align-items: center;
  }

  .col-label {
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 8px;
    color: var(--muted);
  }

  .receipt {
    background: var(--paper);
    box-shadow: 0 2px 10px rgba(0,0,0,0.18);
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    font-size: 8.5pt;
    line-height: 1.35;
    padding: 4mm 3.5mm;
    color: #000;
  }

  .receipt-58 { width: 58mm; }
  .receipt-80 { width: 80mm; }
  .receipt-100 { width: 100mm; }
  .receipt-100 { width: 100mm; }


  .item-table {
    width: 100%;
    border-collapse: collapse;
    font-size: 7.3pt;
    margin: 4px 0;
  }

  .item-table th, .item-table td {
    border: 1px solid #000;
    padding: 2px 3px;
    vertical-align: top;
  }

  .item-table th {
    text-align: center;
    background: #ececec;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .item-table td.col-no { text-align: center; white-space: nowrap; }
  .item-table td.col-name { text-align: left; word-break: break-word; }
  .item-table td.col-num { text-align: right; white-space: nowrap; }

  .center { text-align: center; }
  .bold { font-weight: 700; }

  .store-name {
    font-size: 10.5pt;
    letter-spacing: 0.5px;
  }

  .store-meta {
    font-size: 7.8pt;
    color: #222;
  }

  .divider {
    border-top: 1px dashed #000;
    margin: 5px 0;
  }

  .divider-double {
    border-top: 1px solid #000;
    margin: 5px 0;
  }

  .meta-row {
    display: flex;
    justify-content: space-between;
    font-size: 7.8pt;
  }

  .item-name {
    word-break: break-word;
  }

  .item-detail {
    display: flex;
    justify-content: space-between;
    padding-left: 6px;
  }

  .item-detail .qty-price { white-space: nowrap; }
  .item-detail .line-total { white-space: nowrap; font-weight: 600; }

  .summary-row {
    display: flex;
    justify-content: space-between;
  }

  .summary-row.total {
    font-size: 10pt;
    font-weight: 700;
    margin-top: 3px;
  }

  .footer-msg {
    margin-top: 8px;
    font-size: 7.8pt;
  }

  .qr-placeholder {
    margin: 8px auto 4px auto;
    width: 22mm;
    height: 22mm;
    border: 1px dashed #999;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 6.5pt;
    color: #999;
  }

  @media print {
    body { background: #fff; padding: 0; }
    .ui-chrome, .controls, .col-label { display: none !important; }
    .stage { gap: 0; }
    .receipt { display: none !important; box-shadow: none; }
    .receipt-wrapper { display: none !important; }
    body.print-58 .receipt-58 { display: block !important; }
    body.print-80 .receipt-80 { display: block !important; }
    body.print-100 .receipt-100 { display: block !important; }
    body.print-halfpage .receipt-wrapper.is-halfpage { display: block !important; }
    @page { margin: 0; }
  }
</style>
</head>
<body>

  <div class="ui-chrome">
    <h1>Pratinjau Struk — Pilih Ukuran Kertas</h1>
    <p>Silakan pilih tombol print sesuai dengan ukuran kertas printer thermal / dot-matrix Anda.</p>
  </div>

  <div class="controls flex-wrap">
    <a href="{{ route('transactions.index') }}" class="btn-back">⬅ Kembali</a>
    <button onclick="printOnly('58')">🖨️ Print 58mm</button>
    <button onclick="printOnly('80')">🖨️ Print 80mm</button>
    <button onclick="printOnly('100')">🖨️ Print 100mm</button>
    <button onclick="printOnly('halfpage')">🖨️ Print Cont. Bagi 2</button>
  </div>

  <div class="stage">
    
    <!-- VERSi 58mm -->
    <div class="col">
      <div class="col-label">58mm (Thermal)</div>
      <div class="receipt receipt-58" id="receipt58">
        @include('transactions.partials.receipt_header')
        @foreach($transaction->items as $item)
            <div class="item-name">{{ $item->product->name ?? 'Produk Terhapus' }}</div>
            @if($item->modifiers_summary)
            <div style="font-size: 7pt; color: #111; padding-left: 6px;">+ {{ $item->modifiers_summary }}</div>
            @endif
            @if($item->notes)
            <div style="font-size: 7pt; color: #333; padding-left: 6px; font-style: italic;">Catatan: {{ $item->notes }}</div>
            @endif
            <div class="item-detail">
              <span class="qty-price">{{ $item->formatted_qty }} x Rp{{ number_format($item->sell_price_snapshot, 0, ',', '.') }}</span>
              <span class="line-total">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
            </div>
        @endforeach
        @include('transactions.partials.receipt_footer')
      </div>
    </div>

    <!-- VERSi 80mm -->
    <div class="col">
      <div class="col-label">80mm (Thermal)</div>
      <div class="receipt receipt-80" id="receipt80">
        @include('transactions.partials.receipt_header')
        @foreach($transaction->items as $item)
            <div class="item-name">{{ $item->product->name ?? 'Produk Terhapus' }}</div>
            @if($item->modifiers_summary)
            <div style="font-size: 7pt; color: #111; padding-left: 6px;">+ {{ $item->modifiers_summary }}</div>
            @endif
            @if($item->notes)
            <div style="font-size: 7pt; color: #333; padding-left: 6px; font-style: italic;">Catatan: {{ $item->notes }}</div>
            @endif
            <div class="item-detail">
              <span class="qty-price">{{ $item->formatted_qty }} x Rp{{ number_format($item->sell_price_snapshot, 0, ',', '.') }}</span>
              <span class="line-total">Rp{{ number_format($item->subtotal, 0, ',', '.') }}</span>
            </div>
        @endforeach
        @include('transactions.partials.receipt_footer')
      </div>
    </div>

    <!-- VERSi 100mm -->
    <div class="col">
      <div class="col-label">100mm (Dot Matrix / Continuous)</div>
      <div class="receipt receipt-100" id="receipt100">
        @include('transactions.partials.receipt_header')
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
            @foreach($transaction->items as $index => $item)
            <tr>
              <td class="col-no">{{ $index + 1 }}</td>
              <td class="col-name">
                {{ $item->product->name ?? 'Produk Terhapus' }}
                @if($item->modifiers_summary)
                  <div style="font-size: 6.5pt; color: #111;">+ {{ $item->modifiers_summary }}</div>
                @endif
                @if($item->notes)
                  <div style="font-size: 6.5pt; color: #333; font-style: italic;">Catatan: {{ $item->notes }}</div>
                @endif
              </td>
              <td class="col-num">{{ $item->formatted_qty }}</td>
              <td class="col-num">{{ number_format($item->sell_price_snapshot, 0, ',', '.') }}</td>
              <td class="col-num">{{ number_format($item->subtotal, 0, ',', '.') }}</td>
            </tr>
            @endforeach
          </tbody>
        </table>
        @include('transactions.partials.receipt_footer')
      </div>
    </div>

    <!-- VERSi Halfpage (Cont. Bagi 2) -->
    <div class="col">
      <div class="col-label">9.5" x 5.5" (Cont. Bagi 2)</div>
      <div class="receipt-wrapper is-halfpage" id="receipthalfpage">
        @include('transactions.partials.receipt_halfpage')
      </div>
    </div>
  </div>

<script>
function printOnly(size) {
  document.body.classList.add('print-' + size);
  window.print();
}

window.onafterprint = () => {
  document.body.classList.remove('print-58', 'print-80', 'print-100', 'print-halfpage');
};

// Auto Print Logic
@if(isset($globalStore) && $globalStore->receipt_auto_print)
    function triggerPrint() {
        printOnly('{{ $globalStore->receipt_printer_width ?? "58" }}');
    }
    
    if (document.readyState === 'complete') {
        triggerPrint();
    } else {
        window.addEventListener('load', triggerPrint);
    }
@endif
</script>

</body>
</html>
