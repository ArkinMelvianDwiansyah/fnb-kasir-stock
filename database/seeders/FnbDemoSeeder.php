<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Category;
use App\Models\DiningTable;
use App\Models\ModifierGroup;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Store;
use App\Models\Unit;
use Illuminate\Database\Seeder;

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

        $productsByCategory = ['kopi' => [], 'non-kopi' => [], 'pastry' => [], 'makanan' => []];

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

            $productsByCategory[$item['category']][] = $product->id;

            $stock = ProductStock::firstOrCreate(
                ['product_id' => $product->id, 'store_id' => $store->id],
                ['qty' => 50]
            );

            if ((float) $stock->qty <= 0) {
                $stock->update(['qty' => 50]);
            }
        }

        // Seed Varian & Topping (Modifier Groups + Options)
        $modifierDefinitions = [
            [
                'name' => 'Suhu',
                'selection_type' => 'single',
                'is_required' => true,
                'sort_order' => 1,
                'categories' => ['kopi', 'non-kopi'],
                'options' => [
                    ['name' => 'Ice', 'price_delta' => 0],
                    ['name' => 'Hot', 'price_delta' => 0],
                ],
            ],
            [
                'name' => 'Ukuran',
                'selection_type' => 'single',
                'is_required' => true,
                'sort_order' => 2,
                'categories' => ['kopi', 'non-kopi'],
                'options' => [
                    ['name' => 'Regular', 'price_delta' => 0],
                    ['name' => 'Large', 'price_delta' => 6000],
                ],
            ],
            [
                'name' => 'Topping & Susu',
                'selection_type' => 'multiple',
                'is_required' => false,
                'sort_order' => 3,
                'categories' => ['kopi', 'non-kopi'],
                'options' => [
                    ['name' => 'Extra Shot', 'price_delta' => 6000],
                    ['name' => 'Oat Milk', 'price_delta' => 8000],
                    ['name' => 'Whipped Cream', 'price_delta' => 5000],
                    ['name' => 'Caramel Drizzle', 'price_delta' => 4000],
                ],
            ],
            [
                'name' => 'Level Pedas & Saus',
                'selection_type' => 'single',
                'is_required' => false,
                'sort_order' => 4,
                'categories' => ['makanan'],
                'options' => [
                    ['name' => 'Tidak Pedas', 'price_delta' => 0],
                    ['name' => 'Pedas Sedang', 'price_delta' => 0],
                    ['name' => 'Pedas', 'price_delta' => 0],
                    ['name' => 'Extra Saus / Sambal', 'price_delta' => 3000],
                ],
            ],
        ];

        foreach ($modifierDefinitions as $def) {
            $group = ModifierGroup::updateOrCreate(
                ['store_id' => $store->id, 'name' => $def['name']],
                [
                    'selection_type' => $def['selection_type'],
                    'is_required' => $def['is_required'],
                    'sort_order' => $def['sort_order'],
                ]
            );

            foreach ($def['options'] as $idx => $opt) {
                $group->options()->updateOrCreate(
                    ['name' => $opt['name']],
                    [
                        'price_delta' => $opt['price_delta'],
                        'is_active' => true,
                        'sort_order' => $idx + 1,
                    ]
                );
            }

            $attachProductIds = collect($def['categories'])
                ->flatMap(fn (string $catKey) => $productsByCategory[$catKey] ?? [])
                ->unique()
                ->values()
                ->all();

            if (! empty($attachProductIds)) {
                $group->products()->syncWithoutDetaching($attachProductIds);
            }
        }

        // Seed Denah Meja F&B (12 meja lintas 3 zona)
        $tables = [
            ['code' => 'M-01', 'name' => 'Meja 01', 'zone' => 'Indoor', 'capacity' => 2, 'sort_order' => 1],
            ['code' => 'M-02', 'name' => 'Meja 02', 'zone' => 'Indoor', 'capacity' => 2, 'sort_order' => 2],
            ['code' => 'M-03', 'name' => 'Meja 03', 'zone' => 'Indoor', 'capacity' => 4, 'sort_order' => 3],
            ['code' => 'M-04', 'name' => 'Meja 04', 'zone' => 'Indoor', 'capacity' => 4, 'sort_order' => 4],
            ['code' => 'M-05', 'name' => 'Meja 05', 'zone' => 'Indoor', 'capacity' => 4, 'sort_order' => 5],
            ['code' => 'M-06', 'name' => 'Meja 06', 'zone' => 'Indoor', 'capacity' => 6, 'sort_order' => 6],
            ['code' => 'O-01', 'name' => 'Outdoor 01', 'zone' => 'Outdoor', 'capacity' => 2, 'sort_order' => 7],
            ['code' => 'O-02', 'name' => 'Outdoor 02', 'zone' => 'Outdoor', 'capacity' => 4, 'sort_order' => 8],
            ['code' => 'O-03', 'name' => 'Outdoor 03', 'zone' => 'Outdoor', 'capacity' => 4, 'sort_order' => 9],
            ['code' => 'V-01', 'name' => 'VIP Lounge 1', 'zone' => 'VIP', 'capacity' => 6, 'sort_order' => 10],
            ['code' => 'V-02', 'name' => 'VIP Lounge 2', 'zone' => 'VIP', 'capacity' => 8, 'sort_order' => 11],
            ['code' => 'BAR-01', 'name' => 'Coffee Bar', 'zone' => 'Bar', 'capacity' => 2, 'sort_order' => 12],
        ];

        foreach ($tables as $t) {
            DiningTable::firstOrCreate(
                ['store_id' => $store->id, 'code' => $t['code']],
                [
                    'name' => $t['name'],
                    'zone' => $t['zone'],
                    'capacity' => $t['capacity'],
                    'status' => 'available',
                    'sort_order' => $t['sort_order'],
                    'is_active' => true,
                ]
            );
        }

        if ($this->command) {
            $this->command->info('FnbDemoSeeder selesai: ' . count($menuItems) . ' menu F&B, 4 grup varian/topping, dan 12 meja siap digunakan.');
        }
    }
}
