<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Transaction extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'shift_id',
        'user_id',
        'customer_id',
        'order_type',
        'dining_table_id',
        'table_number',
        'guest_name',
        'receipt_number',
        'idempotency_key',
        'subtotal',
        'discount',
        'tax_amount',
        'tax_rate_snapshot',
        'shipping_cost',
        'grand_total',
        'payment_method',
        'amount_paid',
        'change_amount',
        'store_bank_account_id',
        'status',
    ];

    public function diningTable(): BelongsTo
    {
        return $this->belongsTo(DiningTable::class);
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

    public function storeBankAccount(): BelongsTo
    {
        return $this->belongsTo(StoreBankAccount::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(TransactionItem::class);
    }

    public function getOrderTypeLabelAttribute(): ?string
    {
        return match ($this->order_type) {
            'dine_in' => 'Dine-In',
            'takeaway' => 'Takeaway',
            'delivery' => 'Delivery',
            default => null,
        };
    }
}
