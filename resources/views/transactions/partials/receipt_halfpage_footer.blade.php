<div style="display: flex; justify-content: space-between; margin-top: 10px; margin-bottom: 20px; font-size: 8pt; align-items: flex-start;">
    <div>
        <div style="font-weight: bold; margin-bottom: 4px;">Catatan:</div>
        <div style="font-style: italic; color: #555;">
            @if(isset($globalStore) && $globalStore->receipt_footer)
                {!! nl2br(e($globalStore->receipt_footer)) !!}
            @else
                Terima kasih atas kunjungan Anda.<br>Selamat menikmati hidangan.
            @endif
        </div>
    </div>
    <table style="width: 250px; text-align: right; border-collapse: collapse;">
        <tr><td style="padding: 2px 0; text-align: left;">Subtotal</td><td style="padding: 2px 0; font-weight: bold;">Rp{{ number_format($transaction->subtotal, 0, ',', '.') }}</td></tr>
        @if($transaction->discount > 0)
        <tr><td style="padding: 2px 0; text-align: left;">Diskon</td><td style="padding: 2px 0; font-weight: bold;">-Rp{{ number_format($transaction->discount, 0, ',', '.') }}</td></tr>
        @endif
        @if($transaction->shipping_cost > 0)
        <tr><td style="padding: 2px 0; text-align: left;">Packaging / Delivery</td><td style="padding: 2px 0; font-weight: bold;">Rp{{ number_format($transaction->shipping_cost, 0, ',', '.') }}</td></tr>
        @endif
        <tr><td colspan="2"><div style="border-top: 1px solid #000; margin: 4px 0;"></div></td></tr>
        <tr><td style="padding: 2px 0; font-weight: bold; font-size: 10pt; text-align: left;">TOTAL</td><td style="padding: 2px 0; font-weight: bold; font-size: 10pt;">Rp{{ number_format($transaction->grand_total, 0, ',', '.') }}</td></tr>
    </table>
</div>

<style>
    .signature-container { display: flex; justify-content: space-between; margin-top: 20px; text-align: center; font-size: 8pt; }
    .sig-box { width: 30%; }
    .sig-line { border-bottom: 1px solid #333; margin: 50px auto 5px auto; width: 80%; }
    .sig-title { color: #1e3a8a; font-weight: bold; font-size: 9pt; }
    .sig-name { font-weight: bold; text-transform: uppercase; }
    .sig-role { color: #666; font-size: 7.5pt; margin-top: 2px; }
</style>
<div class="sig-title" style="text-align: center; margin-top: 30px;">TANDA TANGAN</div>
<div class="signature-container">
    <div class="sig-box">
        <div class="sig-line"></div>
        <div class="sig-name">{{ $transaction->customer ? $transaction->customer->name : 'UMUM' }}</div>
        <div class="sig-role">Konsumen</div>
    </div>
    <div class="sig-box">
        <div class="sig-line"></div>
        <div class="sig-name">{{ $transaction->user->name ?? 'Kasir' }}</div>
        <div class="sig-role">Sales PIC</div>
    </div>
    <div class="sig-box">
        <div class="sig-line"></div>
        <div class="sig-name">ADMIN PUSAT</div>
        <div class="sig-role">{{ $transaction->shift->store->name ?? 'Toko' }}</div>
    </div>
</div>
