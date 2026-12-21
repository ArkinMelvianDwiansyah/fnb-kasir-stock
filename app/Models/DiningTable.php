<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class DiningTable extends Model
{
    protected $fillable = [
        'store_id',
        'code',
        'name',
        'zone',
        'capacity',
        'status',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'capacity' => 'integer',
        'sort_order' => 'integer',
        'is_active' => 'boolean',
    ];

    public function store(): BelongsTo
    {
        return $this->belongsTo(Store::class);
    }

    public function openBills(): HasMany
    {
        return $this->hasMany(OpenBill::class);
    }

    public function activeOpenBill(): HasOne
    {
        return $this->hasOne(OpenBill::class)->where('status', 'open')->latestOfMany();
    }

    public function getEffectiveStatusAttribute(): string
    {
        if ($this->relationLoaded('activeOpenBill')) {
            return $this->activeOpenBill ? 'occupied' : ($this->status === 'reserved' ? 'reserved' : 'available');
        }

        if ($this->openBills()->where('status', 'open')->exists()) {
            return 'occupied';
        }

        return $this->status === 'reserved' ? 'reserved' : 'available';
    }
}
