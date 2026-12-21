<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\User;
use App\Models\Store;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Shift;

class TransactionStressTest extends TestCase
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
        
        // Ensure roles exist in memory if spatie/laravel-permission is used
        \Spatie\Permission\Models\Role::firstOrCreate(['name' => 'Kasir']);
        $this->user->assignRole('Kasir');

        $this->shift = Shift::create([
            'user_id' => $this->user->id,
            'store_id' => $this->store->id,
            'started_at' => now(),
            'opening_balance' => 0
        ]);
    }

    public function test_massive_items_checkout()
    {
        $items = [];
        
        for ($i = 0; $i < 55; $i++) {
            $product = Product::create([
                'name' => 'Product ' . $i,
                'sku' => 'SKU-' . $i,
                'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Cat'], ['slug' => 'cat'])->id,
                'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Pcs', 'abbreviation' => 'pcs'])->id,
                'buy_price' => 1000,
                'sell_price' => 2000,
                'min_stock' => 5
            ]);
            
            ProductStock::create([
                'product_id' => $product->id,
                'store_id' => $this->store->id,
                'qty' => 100
            ]);

            $items[] = [
                'product_id' => $product->id,
                'qty' => 1,
                'buy_price' => 1000,
                'sell_price' => 2000,
            ];
        }

        $response = $this->actingAs($this->user)->postJson('/checkout', [
            'idempotency_key' => 'bulk-test-123',
            'payment_method' => 'cash',
            'amount_paid' => 110000,
            'items' => $items,
        ]);

        $response->assertStatus(200);
        $this->assertDatabaseCount('transaction_items', 55);
    }

    public function test_extreme_nominal_checkout()
    {
        $product = Product::create([
            'name' => 'Luxury Product',
            'sku' => 'LUX-001',
            'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Luxury'], ['slug' => 'luxury'])->id,
            'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Unit', 'abbreviation' => 'u'])->id,
            'buy_price' => 500000000000,
            'sell_price' => 1000000000000,
        ]);
        
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 1000
        ]);

        $response = $this->actingAs($this->user)->postJson('/checkout', [
            'idempotency_key' => 'trillion-test-123',
            'payment_method' => 'cash',
            'amount_paid' => 15000000000000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 15,
                    'buy_price' => 500000000000,
                    'sell_price' => 1000000000000,
                ]
            ],
            'discount' => 1000000000000,
        ]);

        $response->assertStatus(200);
        
        $this->assertDatabaseHas('transactions', [
            'idempotency_key' => 'trillion-test-123',
            'subtotal' => 15000000000000,
            'discount' => 1000000000000,
            'grand_total' => 14000000000000,
        ]);

        $jsonTotal = $response->json('data.grand_total');
        
        // Assert we got the number back, even if JSON numeric, PHP treats it as number/string based on parsing. 
        // We ensure the logic calculated correctly without overflow.
        $this->assertEquals(14000000000000, $jsonTotal);
    }

    public function test_dirty_payload_validation()
    {
        $response = $this->actingAs($this->user)->postJson('/checkout', [
            'idempotency_key' => 'dirty-test-123',
            'payment_method' => 'cash',
            'items' => [
                [
                    'product_id' => 99999, // Invalid product
                    'qty' => -5, // Invalid negative
                    'buy_price' => -100, // Invalid negative
                    'sell_price' => 'NotANumber', // Invalid format
                ]
            ],
        ]);

        $response->assertStatus(422);
        $response->assertJsonValidationErrors(['items.0.product_id', 'items.0.qty', 'items.0.buy_price', 'items.0.sell_price']);
    }
}
