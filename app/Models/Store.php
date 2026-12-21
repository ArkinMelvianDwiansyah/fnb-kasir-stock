<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Store extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'logo_path',
        'login_banner',
        'address',
        'phone',
        'email',
        'tax_number',
        'receipt_footer',
        'receipt_printer_width',
        'receipt_auto_print',
        'receipt_print_method',
        'receipt_qz_printer_name',
        'qris_image_path',
        'is_active',
    ];

    public function bankAccounts(): HasMany
    {
        return $this->hasMany(StoreBankAccount::class);
    }

    protected $casts = [
        'is_active' => 'boolean',
    ];

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function productStocks(): HasMany
    {
        return $this->hasMany(ProductStock::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }
}
