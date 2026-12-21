    <div class="divider"></div>
    <div class="summary-row"><span>Subtotal</span><span>Rp{{ number_format($transaction->subtotal, 0, ',', '.') }}</span></div>
    @if($transaction->discount > 0)
    <div class="summary-row"><span>Diskon</span><span>-Rp{{ number_format($transaction->discount, 0, ',', '.') }}</span></div>
    @endif
    @if(($transaction->tax_amount ?? 0) > 0)
    @php
        $taxLabelName = \App\Services\AppSettingService::getTaxDiscountConfig()['tax_name'] ?? 'Pajak';
        $taxRateFmt = rtrim(rtrim(number_format((float)$transaction->tax_rate_snapshot, 2, '.', ''), '0'), '.');
    @endphp
    <div class="summary-row"><span>{{ $taxLabelName }} ({{ $taxRateFmt }}%)</span><span>Rp{{ number_format($transaction->tax_amount, 0, ',', '.') }}</span></div>
    @endif
    @if($transaction->shipping_cost > 0)
    <div class="summary-row"><span>Packaging / Delivery</span><span>Rp{{ number_format($transaction->shipping_cost, 0, ',', '.') }}</span></div>
    @endif
    <div class="divider-double"></div>
    <div class="summary-row total"><span>TOTAL</span><span>Rp{{ number_format($transaction->grand_total, 0, ',', '.') }}</span></div>
    <div class="divider"></div>
    <div class="summary-row"><span>Metode</span><span>{{ strtoupper($transaction->payment_method) }}</span></div>
    @if($transaction->payment_method === 'cash' && $transaction->amount_paid !== null)
    <div class="summary-row"><span>Tunai</span><span>Rp{{ number_format($transaction->amount_paid, 0, ',', '.') }}</span></div>
    <div class="summary-row"><span>Kembali</span><span>Rp{{ number_format($transaction->change_amount ?? 0, 0, ',', '.') }}</span></div>
    @endif

    <div class="divider"></div>
    <div class="center footer-msg">
        @if(isset($globalStore) && $globalStore->receipt_footer)
            {!! nl2br(e($globalStore->receipt_footer)) !!}
        @else
            Terima kasih atas kunjungan Anda!<br>Selamat menikmati hidangan.
        @endif
    </div>
    <div class="center" style="margin-top: 15px; text-align: center;">
        @php
            $generator = new \Picqer\Barcode\BarcodeGeneratorSVG();
            $barcodeSvg = $generator->getBarcode($transaction->receipt_number, $generator::TYPE_CODE_128, 1, 30);
        @endphp
        <div style="display: inline-block;">
            {!! $barcodeSvg !!}
            <div style="font-size: 6pt; margin-top: 2px; letter-spacing: 1px;">{{ $transaction->receipt_number }}</div>
        </div>
    </div>
