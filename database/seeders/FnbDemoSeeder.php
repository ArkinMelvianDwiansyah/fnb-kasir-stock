<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\Unit;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class FnbDemoSeeder extends Seeder
{
    public function run(): void
    {
        $store = Store::first();
        if (! $store) {
            $store = Store::create([
                'name' => 'Tave Coffee & Kitchen',
                'address' => 'Jl. Kemang Raya No. 28, Jakarta Selatan',
                'phone' => '081234567890',
                'is_active' => true,
            ]);
        }

        $categories = [
            'kopi' => Category::updateOrCreate(
                ['slug' => 'kopi'],
                ['name' => 'Kopi', 'icon' => 'coffee']
            ),
            'non-kopi' => Category::updateOrCreate(
                ['slug' => 'non-kopi'],
                ['name' => 'Non-Kopi', 'icon' => 'cup-soda']
            ),
            'pastry' => Category::updateOrCreate(
                ['slug' => 'pastry-kue'],
                ['name' => 'Pastry & Kue', 'icon' => 'cookie']
            ),
            'makanan' => Category::updateOrCreate(
                ['slug' => 'makanan'],
                ['name' => 'Makanan', 'icon' => 'utensils']
            ),
        ];

        $units = [
            'cup' => Unit::firstOrCreate(['abbreviation' => 'cup'], ['name' => 'Cup']),
            'slice' => Unit::firstOrCreate(['abbreviation' => 'slice'], ['name' => 'Slice']),
            'porsi' => Unit::firstOrCreate(['abbreviation' => 'porsi'], ['name' => 'Porsi']),
        ];

        $menuItems = [
            [
                'sku' => 'FNB-001',
                'name' => 'Iced Coffee Latte',
                'category' => 'kopi',
                'unit' => 'cup',
                'buy_price' => 11000,
                'sell_price' => 28000,
                'photo' => 'images/demo-fnb/iced-latte.jpg',
            ],
            [
                'sku' => 'FNB-002',
                'name' => 'Caramel Macchiato',
                'category' => 'kopi',
                'unit' => 'cup',
                'buy_price' => 13000,
                'sell_price' => 32000,
                'photo' => 'images/demo-fnb/caramel-macchiato.jpg',
            ],
            [
                'sku' => 'FNB-003',
                'name' => 'Americano Klasik',
                'category' => 'kopi',
                'unit' => 'cup',
                'buy_price' => 8000,
                'sell_price' => 22000,
                'photo' => 'images/demo-fnb/iced-americano.jpg',
            ],
            [
                'sku' => 'FNB-004',
                'name' => 'Matcha Latte',
                'category' => 'non-kopi',
                'unit' => 'cup',
                'buy_price' => 12500,
                'sell_price' => 30000,
                'photo' => 'images/demo-fnb/matcha-latte.jpg',
            ],
            [
                'sku' => 'FNB-005',
                'name' => 'Iced Dark Chocolate',
                'category' => 'non-kopi',
                'unit' => 'cup',
                'buy_price' => 11500,
                'sell_price' => 28000,
                'photo' => 'images/demo-fnb/dark-chocolate.jpg',
            ],
            [
                'sku' => 'FNB-006',
                'name' => 'Yuzu Mint Lemonade',
                'category' => 'non-kopi',
                'unit' => 'cup',
                'buy_price' => 10000,
                'sell_price' => 26000,
                'photo' => 'images/demo-fnb/yuzu-lemonade.jpg',
            ],
            [
                'sku' => 'FNB-007',
                'name' => 'New York Cheesecake',
                'category' => 'pastry',
                'unit' => 'slice',
                'buy_price' => 16000,
                'sell_price' => 36000,
                'photo' => 'images/demo-fnb/cheesecake.jpg',
            ],
            [
                'sku' => 'FNB-008',
                'name' => 'Chocolate Berry Brownie',
                'category' => 'pastry',
                'unit' => 'slice',
                'buy_price' => 12000,
                'sell_price' => 27000,
                'photo' => 'images/demo-fnb/chocolate-brownie.jpg',
            ],
            [
                'sku' => 'FNB-009',
                'name' => 'Caramel Apple Tart',
                'category' => 'pastry',
                'unit' => 'slice',
                'buy_price' => 13000,
                'sell_price' => 29000,
                'photo' => 'images/demo-fnb/apple-tart.jpg',
            ],
            [
                'sku' => 'FNB-010',
                'name' => 'Salmon Teriyaki',
                'category' => 'makanan',
                'unit' => 'porsi',
                'buy_price' => 24000,
                'sell_price' => 48000,
                'photo' => 'images/demo-fnb/teriyaki-bowl.jpg',
            ],
            [
                'sku' => 'FNB-011',
                'name' => 'Spaghetti Creamy Herb',
                'category' => 'makanan',
                'unit' => 'porsi',
                'buy_price' => 19000,
                'sell_price' => 42000,
                'photo' => 'images/demo-fnb/spaghetti-pasta.jpg',
            ],
            [
                'sku' => 'FNB-012',
                'name' => 'Toasted Club Sandwich',
                'category' => 'makanan',
                'unit' => 'porsi',
                'buy_price' => 16000,
                'sell_price' => 35000,
                'photo' => 'images/demo-fnb/club-sandwich.jpg',
            ],
        ];

        foreach ($menuItems as $item) {
            $product = Product::withTrashed()->updateOrCreate(
                ['sku' => $item['sku']],
                [
                    'category_id' => $categories[$item['category']]->id,
                    'unit_id' => $units[$item['unit']]->id,
                    'barcode' => '899' . str_pad((string) crc32($item['sku']), 10, '0', STR_PAD_LEFT),
                    'name' => $item['name'],
                    'photo' => $item['photo'],
                    'buy_price' => $item['buy_price'],
                    'sell_price' => $item['sell_price'],
                    'min_stock' => 10,
                    'is_multi_unit' => false,
                    'deleted_at' => null,
                ]
            );

            $stock = ProductStock::firstOrCreate(
                ['product_id' => $product->id, 'store_id' => $store->id],
                ['qty' => 50]
            );

            if ((float) $stock->qty <= 0) {
                $stock->update(['qty' => 50]);
            }
        }

        if ($this->command) {
            $this->command->info('FnbDemoSeeder selesai: ' . count($menuItems) . ' menu F&B beserta ikon kategori & foto demo siap digunakan.');
        }
    }
}
