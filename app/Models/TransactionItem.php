<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $fillable = [
        'transaction_id',
        'product_id',
        'qty',
        'sale_unit',
        'base_qty',
        'buy_price_snapshot',
        'sell_price_snapshot',
        'subtotal',
        'modifiers_json',
        'modifiers_total',
        'notes',
    ];

    protected $casts = [
        'modifiers_json' => 'array',
        'modifiers_total' => 'decimal:0',
    ];

    public function getModifiersSummaryAttribute(): string
    {
        $mods = $this->modifiers_json;
        if (! is_array($mods) || count($mods) === 0) {
            return '';
        }

        return collect($mods)
            ->pluck('option_name')
            ->filter()
            ->implode(', ');
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Format quantity cleanly without trailing fractional zeroes (e.g. 1.000 -> 1, 0.250 -> 0.25).
     */
    public function getFormattedQtyAttribute(): string
    {
        $formatted = rtrim(rtrim(number_format((float) $this->qty, 3, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
