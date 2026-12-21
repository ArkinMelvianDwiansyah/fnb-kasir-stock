<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Store;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Shift;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;

class QtyDecimalTest extends TestCase
{
    use RefreshDatabase;

    protected $user;
    protected $store;
    protected $shift;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->store = Store::create(['name' => 'Toko Sentosa', 'address' => 'Jl. Merdeka', 'phone' => '08123']);
        $this->user = User::factory()->create(['store_id' => $this->store->id]);
        
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Kasir']);
        $this->user->assignRole('Kasir');

        $this->shift = Shift::create([
            'user_id' => $this->user->id,
            'store_id' => $this->store->id,
            'started_at' => now(),
            'opening_balance' => 0
        ]);
    }

    public function test_decimal_checkout_and_integer_regression()
    {
        $productDecimal = Product::create([
            'name' => 'Kopi Bubuk',
            'sku' => 'KOP-001',
            'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Minuman', 'slug' => 'minuman'])->id,
            'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Kilogram', 'abbreviation' => 'Kg'])->id,
            'buy_price' => 50000,
            'sell_price' => 60000,
        ]);
        
        ProductStock::create([
            'product_id' => $productDecimal->id,
            'store_id' => $this->store->id,
            'qty' => 10
        ]);

        $productInt = Product::create([
            'name' => 'Sabun',
            'sku' => 'SBN-001',
            'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Toiletries', 'slug' => 'toiletries'])->id,
            'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Pcs', 'abbreviation' => 'pcs'])->id,
            'buy_price' => 2000,
            'sell_price' => 3000,
        ]);

        ProductStock::create([
            'product_id' => $productInt->id,
            'store_id' => $this->store->id,
            'qty' => 20
        ]);

        $response = $this->actingAs($this->user)->postJson('/checkout', [
            'idempotency_key' => 'mixed-test-123',
            'payment_method' => 'cash',
            'amount_paid' => 50000,
            'items' => [
                [
                    'product_id' => $productDecimal->id,
                    'qty' => 0.5, // Decimal purchase
                    'buy_price' => 50000,
                    'sell_price' => 60000,
                ],
                [
                    'product_id' => $productInt->id,
                    'qty' => 5, // Integer regression
                    'buy_price' => 2000,
                    'sell_price' => 3000,
                ]
            ],
        ]);
        
        if ($response->status() !== 200) {
            dump($response->content());
        }

        $response->assertStatus(200);

        // Assert Transaction Item saved correctly with decimal
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $productDecimal->id,
            'qty' => 0.5,
            'subtotal' => 30000, // 0.5 * 60000
        ]);

        // Assert Stock Deducted correctly with decimal
        $this->assertDatabaseHas('product_stock', [
            'product_id' => $productDecimal->id,
            'qty' => 9.5, // 10 - 0.5
        ]);
        
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $productDecimal->id,
            'qty' => 0.5,
            'movement_type' => 'out'
        ]);

        // Assert Integer regression
        $this->assertDatabaseHas('transaction_items', [
            'product_id' => $productInt->id,
            'qty' => 5,
        ]);
        
        $this->assertDatabaseHas('product_stock', [
            'product_id' => $productInt->id,
            'qty' => 15, // 20 - 5
        ]);
    }

    public function test_stock_opname_regression()
    {
        $product = Product::create([
            'name' => 'Beras',
            'sku' => 'BRS-001',
            'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Sembako', 'slug' => 'sembako'])->id,
            'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Kilogram', 'abbreviation' => 'Kg'])->id,
            'buy_price' => 10000,
            'sell_price' => 12000,
        ]);
        
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 100.5 // Existing decimal stock
        ]);

        // Simulate Stock Opname process manually if there's no endpoint, 
        // or test the db save directly since we just want to ensure DB layer works for decimals
        $opname = StockOpname::create([
            'opname_number' => 'OPN-TEST',
            'store_id' => $this->store->id,
            'user_id' => $this->user->id,
            'status' => 'completed',
            'notes' => 'Test',
            'date' => now(),
            'total_difference' => -2.5
        ]);

        StockOpnameItem::create([
            'opname_id' => $opname->id,
            'product_id' => $product->id,
            'system_qty' => 100.5,
            'physical_qty' => 98.0,
            'difference' => -2.5
        ]);
        
        $this->assertDatabaseHas('stock_opname_items', [
            'product_id' => $product->id,
            'difference' => -2.5
        ]);
    }

    public function test_purchase_items_decimal_qty()
    {
        $product = Product::create([
            'name' => 'Tepung Terigu',
            'sku' => 'TPG-001',
            'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Sembako', 'slug' => 'sembako'])->id,
            'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Kilogram', 'abbreviation' => 'Kg'])->id,
            'buy_price' => 8000,
            'sell_price' => 10000,
        ]);

        if (!\Illuminate\Support\Facades\Schema::hasTable('purchase_items')) {
            $this->markTestSkipped('Table purchase_items does not exist.');
        }

        // We use DB facade to insert directly to avoid needing Purchase model setup if it's complex
        $purchaseId = \Illuminate\Support\Facades\DB::table('purchases')->insertGetId([
            'store_id' => $this->store->id,
            'user_id' => $this->user->id,
            'purchase_number' => 'PO-TEST',
            'status' => 'completed',
            'grand_total' => 204000, // 25.5 * 8000
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        \Illuminate\Support\Facades\DB::table('purchase_items')->insert([
            'purchase_id' => $purchaseId,
            'product_id' => $product->id,
            'qty' => 25.5,
            'buy_price' => 8000,
            'subtotal' => 204000,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchaseId,
            'product_id' => $product->id,
            'qty' => 25.5
        ]);
    }
}
