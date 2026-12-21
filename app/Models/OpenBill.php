<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OpenBill extends Model
{
    protected $fillable = [
        'store_id',
        'shift_id',
        'user_id',
        'customer_id',
        'dining_table_id',
        'bill_number',
        'order_type',
        'table_number',
        'guest_name',
        'status',
        'subtotal',
        'discount',
        'tax_amount',
        'shipping_cost',
        'grand_total',
        'notes',
        'transaction_id',
        'kitchen_print_count',
        'last_kitchen_printed_at',
        'closed_at',
    ];

    protected $casts = [
        'subtotal' => 'decimal:0',
        'discount' => 'decimal:0',
        'tax_amount' => 'decimal:0',
        'shipping_cost' => 'decimal:0',
        'grand_total' => 'decimal:0',
        'kitchen_print_count' => 'integer',
        'last_kitchen_printed_at' => 'datetime',
        'closed_at' => 'datetime',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
    }

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OpenBillItem::class)->orderBy('id');
    }

    public function getOrderTypeLabelAttribute(): string
    {
        return match ($this->order_type) {
            'dine_in' => 'Dine-In',
            'takeaway' => 'Takeaway',
            'delivery' => 'Delivery',
            default => 'Dine-In',
        };
    }

    public function getUnprintedItemsCountAttribute(): float
    {
        return (float) $this->items->sum(function (OpenBillItem $item) {
            return max(0, (float) $item->qty - (float) $item->printed_qty);
        });
    }
}
