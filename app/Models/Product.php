<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'category_id',
        'unit_id',
        'sku',
        'barcode',
        'name',
        'photo',
        'buy_price',
        'sell_price',
        'min_stock',
        'is_multi_unit',
        'alt_unit_id',
        'conversion_rate',
        'alt_buy_price',
        'alt_sell_price',
    ];

    protected $casts = [
        'is_multi_unit' => 'boolean',
        'conversion_rate' => 'decimal:2',
        'buy_price' => 'decimal:0',
        'sell_price' => 'decimal:0',
        'alt_buy_price' => 'decimal:0',
        'alt_sell_price' => 'decimal:0',
    ];

    protected $appends = [
        'photo_url',
    ];

    /**
     * Resolve public URL for the stored product photo.
     */
    public function getPhotoUrlAttribute(): ?string
    {
        if (! $this->photo) {
            return null;
        }

        if (str_starts_with($this->photo, 'http://') || str_starts_with($this->photo, 'https://')) {
            return $this->photo;
        }

        $normalized = ltrim($this->photo, '/');
        if (str_starts_with($normalized, 'images/')) {
            return asset($normalized);
        }

        return asset('storage/' . $normalized);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function unit(): BelongsTo
    {
        return $this->belongsTo(Unit::class);
    }

    public function altUnit(): BelongsTo
    {
        return $this->belongsTo(Unit::class, 'alt_unit_id');
    }

    public function productStocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function modifierGroups(): BelongsToMany
    {
        return $this->belongsToMany(ModifierGroup::class, 'product_modifier_group')
            ->orderBy('modifier_groups.sort_order')
            ->orderBy('modifier_groups.id');
    }

    public function getFormattedStockAttribute()
    {
        $stockValue = (float) ($this->total_stock ?? $this->productStocks->sum('qty'));

        return $this->formatQty($stockValue, true);
    }

    /**
     * Format a base quantity into readable multi-unit notation (e.g. "2 Sak + 5 pcs").
     */
    public function formatQty(float $stockValue, bool $useAbbreviation = true): string
    {
        $stock = rtrim(rtrim(number_format($stockValue, 3, '.', ''), '0'), '.');
        if ($stock === '') {
            $stock = '0';
        }

        if ($this->is_multi_unit && $this->conversion_rate > 0) {
            $altCount = (int) floor($stockValue / (float) $this->conversion_rate);
            $baseRemainderNum = $stockValue - ($altCount * (float) $this->conversion_rate);
            $baseRemainder = rtrim(rtrim(number_format($baseRemainderNum, 3, '.', ''), '0'), '.');

            $altUnitName = $this->altUnit ? $this->altUnit->name : 'Grosir';
            $baseUnitName = $this->unit
                ? ($useAbbreviation ? $this->unit->abbreviation : $this->unit->name)
                : 'Ecer';

            if ($altCount > 0 && (float) $baseRemainderNum > 0) {
                return "{$altCount} {$altUnitName} + {$baseRemainder} {$baseUnitName}";
            }
            if ($altCount > 0) {
                return "{$altCount} {$altUnitName}";
            }

            return "{$stock} {$baseUnitName}";
        }

        $unitName = $this->unit
            ? ($useAbbreviation ? $this->unit->abbreviation : $this->unit->name)
            : '';

        return trim("{$stock} {$unitName}");
    }
}
