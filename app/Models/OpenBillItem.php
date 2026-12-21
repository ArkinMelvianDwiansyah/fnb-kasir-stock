<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpenBillItem extends Model
{
    protected $fillable = [
        'open_bill_id',
        'product_id',
        'qty',
        'printed_qty',
        'unit_price',
        'modifiers_json',
        'modifiers_total',
        'subtotal',
        'notes',
    ];

    protected $casts = [
        'qty' => 'float',
        'printed_qty' => 'float',
        'unit_price' => 'decimal:0',
        'modifiers_json' => 'array',
        'modifiers_total' => 'decimal:0',
        'subtotal' => 'decimal:0',
    ];

    public function openBill(): BelongsTo
    {
        return $this->belongsTo(OpenBill::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function getFormattedQtyAttribute(): string
    {
        $formatted = rtrim(rtrim(number_format((float) $this->qty, 3, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }

    public function getUnprintedQtyAttribute(): float
    {
        return max(0, round((float) $this->qty - (float) $this->printed_qty, 3));
    }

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
}
