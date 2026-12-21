<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{{ $ticket['title'] }} #{{ $ticket['reference_number'] }}</title>
<style>
  :root {
    --paper: #ffffff;
    --ink: #0f172a;
    --muted: #475569;
    --bg: #eef2f6;
  }

  * { box-sizing: border-box; }

  body {
    background: var(--bg);
    font-family: 'Plus Jakarta Sans', 'Segoe UI', system-ui, sans-serif;
    margin: 0;
    padding: 24px;
    color: var(--ink);
  }

  .ui-chrome {
    max-width: 820px;
    margin: 0 auto 18px auto;
  }

  .ui-chrome h1 {
    font-size: 18px;
    margin: 0 0 4px 0;
    font-weight: 800;
  }

  .ui-chrome p {
    font-size: 13px;
    color: var(--muted);
    margin: 0;
  }

  .controls {
    max-width: 820px;
    margin: 0 auto 20px auto;
    display: flex;
    flex-wrap: wrap;
    gap: 10px;
  }

  .controls button,
  .controls a {
    font-size: 13px;
    font-weight: 600;
    padding: 9px 15px;
    border-radius: 10px;
    border: 1px solid #cbd5e1;
    background: #fff;
    color: #0f172a;
    text-decoration: none;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
  }

  .controls button.primary {
    background: #0284c7;
    color: #fff;
    border-color: #0284c7;
  }

  .controls button.primary:hover { background: #0369a1; }
  .controls button:hover { background: #f8fafc; }
  .controls a.btn-back { background: #0f172a; color: #fff; border-color: #0f172a; }
  .controls a.btn-back:hover { background: #1e293b; }

  .stage {
    display: flex;
    gap: 28px;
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
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 8px;
    color: var(--muted);
    text-transform: uppercase;
    letter-spacing: 0.04em;
  }

  .ticket {
    background: var(--paper);
    box-shadow: 0 6px 24px rgba(15, 23, 42, 0.12);
    font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, "Liberation Mono", monospace;
    font-size: 9pt;
    line-height: 1.38;
    padding: 4.5mm 3.5mm;
    color: #000;
    border-radius: 4px;
  }

  .ticket-58 { width: 58mm; }
  .ticket-80 { width: 80mm; }

  .center { text-align: center; }
  .bold { font-weight: 800; }

  .banner {
    border: 2px solid #000;
    padding: 4px 6px;
    text-align: center;
    font-weight: 800;
    font-size: 10pt;
    letter-spacing: 0.5px;
    margin-bottom: 6px;
  }

  .order-box {
    background: #000;
    color: #fff;
    padding: 5px 6px;
    text-align: center;
    font-weight: 800;
    font-size: 11pt;
    letter-spacing: 0.4px;
    margin-bottom: 6px;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
  }

  .meta-row {
    display: flex;
    justify-content: space-between;
    font-size: 8pt;
    gap: 6px;
  }

  .divider {
    border-top: 1px dashed #000;
    margin: 6px 0;
  }

  .divider-solid {
    border-top: 2px solid #000;
    margin: 6px 0;
  }

  .k-item {
    padding: 5px 0;
    border-bottom: 1px dotted #999;
  }

  .k-item:last-child {
    border-bottom: none;
  }

  .k-item-head {
    display: flex;
    align-items: flex-start;
    gap: 6px;
    font-size: 10.5pt;
    font-weight: 800;
    line-height: 1.25;
  }

  .k-qty {
    white-space: nowrap;
    min-width: 26px;
  }

  .k-name {
    flex: 1;
    word-break: break-word;
  }

  .k-mods {
    margin-top: 3px;
    padding-left: 14px;
    font-size: 8.5pt;
    font-weight: 700;
  }

  .k-note {
    margin-top: 4px;
    margin-left: 10px;
    padding: 3px 5px;
    border: 1.5px solid #000;
    font-size: 8.5pt;
    font-weight: 800;
    word-break: break-word;
  }

  .k-check {
    width: 11px;
    height: 11px;
    border: 1.5px solid #000;
    display: inline-block;
    margin-top: 2px;
    flex-shrink: 0;
  }

  .footer-bar {
    margin-top: 8px;
    text-align: center;
    font-size: 8pt;
    font-weight: 700;
  }

  @media print {
    body { background: #fff; padding: 0; }
    .ui-chrome, .controls, .col-label { display: none !important; }
    .stage { gap: 0; }
    .ticket { display: none !important; box-shadow: none; border-radius: 0; }
    body.print-58 .ticket-58 { display: block !important; }
    body.print-80 .ticket-80 { display: block !important; }
    @page { margin: 0; }
  }
</style>
</head>
<body>

  <div class="ui-chrome">
    <h1>Pratinjau {{ $ticket['title'] }}</h1>
    <p>Tanpa harga — khusus dapur &amp; barista untuk memproses pesanan, varian/topping, dan catatan khusus tamu.</p>
  </div>

  <div class="controls">
    <a href="{{ $ticket['back_url'] }}" class="btn-back">&larr; Kembali</a>
    <button type="button" class="primary" onclick="printKitchen('58')">Cetak Dapur 58mm</button>
    <button type="button" onclick="printKitchen('80')">Cetak Dapur 80mm</button>
  </div>

  <div class="stage">
    @foreach(['58' => '58mm (Thermal Dapur)', '80' => '80mm (Thermal Dapur)'] as $size => $label)
    <div class="col">
      <div class="col-label">{{ $label }}</div>
      <div class="ticket ticket-{{ $size }}">
        <div class="banner">{{ $ticket['title'] }}</div>
        <div class="center" style="font-size: 8pt; margin-bottom: 6px;">{{ $ticket['store_name'] }}</div>

        <div class="order-box">
          {{ strtoupper($ticket['order_type_label']) }}
          @if(!empty($ticket['table_label']))
            &middot; {{ strtoupper($ticket['table_label']) }}
          @endif
        </div>

        <div class="meta-row">
          <span>Ref: {{ $ticket['reference_number'] }}</span>
          <span>#{{ $ticket['copy_number'] }}</span>
        </div>
        <div class="meta-row">
          <span>Tamu: {{ $ticket['guest_name'] }}</span>
          <span>{{ $ticket['printed_at'] }}</span>
        </div>
        <div class="meta-row">
          <span>Kasir: {{ $ticket['cashier_name'] }}</span>
          <span>{{ count($ticket['items']) }} baris</span>
        </div>

        <div class="divider-solid"></div>

        @forelse($ticket['items'] as $item)
        <div class="k-item">
          <div class="k-item-head">
            <span class="k-check"></span>
            <span class="k-qty">{{ $item['qty'] }}x</span>
            <span class="k-name">{{ $item['name'] }}</span>
          </div>
          @if(!empty($item['modifiers']))
            <div class="k-mods">+ {{ implode(', ', $item['modifiers']) }}</div>
          @endif
          @if(!empty($item['notes']))
            <div class="k-note">CATATAN: {{ $item['notes'] }}</div>
          @endif
        </div>
        @empty
        <div class="center" style="padding: 10px 0;">Tidak ada item pada tiket ini.</div>
        @endforelse

        @if(!empty($ticket['bill_notes']))
          <div class="divider"></div>
          <div class="k-note" style="margin-left: 0;">INFO ORDER: {{ $ticket['bill_notes'] }}</div>
        @endif

        <div class="divider-solid"></div>
        <div class="footer-bar">-- SEGERA PROSES --</div>
      </div>
    </div>
    @endforeach
  </div>

<script>
function printKitchen(size) {
  document.body.classList.add('print-' + size);
  window.print();
}

window.onafterprint = () => {
  document.body.classList.remove('print-58', 'print-80');
};
</script>
</body>
</html>
