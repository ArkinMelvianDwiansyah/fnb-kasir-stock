<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Database\Seeders\FnbDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FnbPosAndDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;
    protected User $owner;
    protected User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::create([
            'name' => 'Tave Coffee Test',
            'address' => 'Jl. Kemang No. 1',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        foreach (['Owner', 'Admin Toko', 'Kasir'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create([
            'store_id' => $this->store->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->owner->assignRole('Owner');

        $this->kasir = User::factory()->create([
            'store_id' => $this->store->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->kasir->assignRole('Kasir');

        Shift::create([
            'user_id' => $this->kasir->id,
            'store_id' => $this->store->id,
            'started_at' => now(),
            'opening_balance' => 0,
        ]);
    }

    public function test_native_fnb_views_render_cleanly_without_multi_theme_or_retail_controls(): void
    {
        $this->get(route('login'))
            ->assertStatus(200)
            ->assertSee('Point of Sale — F&amp;B Edition', false);

        $this->actingAs($this->owner)
            ->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee('Detail Order')
            ->assertSee('Dine-In')
            ->assertSee('Takeaway')
            ->assertSee('Delivery')
            ->assertSee('Packaging/Delivery');

        $this->actingAs($this->owner)
            ->get(route('dashboard'))
            ->assertStatus(200)
            ->assertSee('Ringkasan Outlet F&amp;B', false)
            ->assertSee('Komposisi Tipe Order')
            ->assertDontSee('Komposisi Satuan');

        $this->actingAs($this->owner)
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee('Kelola Menu')
            ->assertDontSee('Cetak Label')
            ->assertDontSee('Aktifkan Multi Satuan');

        $this->actingAs($this->owner)
            ->get(route('settings.index'))
            ->assertStatus(200)
            ->assertDontSee('Tema Tampilan Aplikasi');

        $this->actingAs($this->owner)
            ->get(route('owner.display'))
            ->assertStatus(200)
            ->assertSee('F&amp;B POS Edition', false);

        // Removed multi-theme & retail label routes no longer registered
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('theme.switch'));
        $this->assertFalse(\Illuminate\Support\Facades\Route::has('products.labels'));
        $this->actingAs($this->owner)->post('/theme', ['theme' => 'classic'])->assertStatus(404);
        $this->actingAs($this->owner)->get('/products/labels')->assertStatus(405);
    }

    public function test_fnb_checkout_supports_dine_in_takeaway_delivery_and_dashboard_order_types(): void
    {
        $this->seed(FnbDemoSeeder::class);
        $latte = Product::where('sku', 'FNB-001')->firstOrFail();

        // 1. Dine-In with table, guest, and item notes
        $dineInRes = $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'fnb-order-dinein',
            'payment_method' => 'cash',
            'amount_paid' => 60000,
            'order_type' => 'dine_in',
            'table_number' => 'M-04',
            'guest_name' => 'Daffa',
            'items' => [[
                'product_id' => $latte->id,
                'qty' => 2,
                'sale_unit' => 'base',
                'notes' => 'Less Ice, Less Sugar',
            ]],
        ]);

        $dineInRes->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.order_type', 'dine_in')
            ->assertJsonPath('data.table_number', 'M-04')
            ->assertJsonPath('data.guest_name', 'Daffa');

        $dineInTx = Transaction::where('idempotency_key', 'fnb-order-dinein')->firstOrFail();
        $this->assertSame('Less Ice, Less Sugar', $dineInTx->items()->firstOrFail()->notes);

        // 2. Takeaway clears table_number
        $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'fnb-order-takeaway',
            'payment_method' => 'qris',
            'order_type' => 'takeaway',
            'table_number' => 'M-99',
            'guest_name' => 'Sinta',
            'shipping_cost' => 2000,
            'items' => [[
                'product_id' => $latte->id,
                'qty' => 1,
                'sale_unit' => 'base',
            ]],
        ])->assertStatus(200)
            ->assertJsonPath('data.order_type', 'takeaway')
            ->assertJsonPath('data.table_number', null);

        // 3. Delivery clears table_number and stores Packaging/Delivery fee cleanly
        $deliveryRes = $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'fnb-order-delivery',
            'payment_method' => 'qris',
            'order_type' => 'delivery',
            'table_number' => 'M-08',
            'guest_name' => 'Raka',
            'shipping_cost' => 10000,
            'items' => [[
                'product_id' => $latte->id,
                'qty' => 1,
                'sale_unit' => 'base',
            ]],
        ]);

        $deliveryRes->assertStatus(200)
            ->assertJsonPath('data.order_type', 'delivery')
            ->assertJsonPath('data.table_number', null)
            ->assertJsonPath('data.shipping_cost', 10000);

        $deliveryTx = Transaction::where('idempotency_key', 'fnb-order-delivery')->firstOrFail();

        $this->actingAs($this->kasir)
            ->get(route('transactions.receipt', $deliveryTx))
            ->assertStatus(200)
            ->assertSee('Tipe: Delivery')
            ->assertSee('Packaging / Delivery');

        $rawText = $this->actingAs($this->kasir)
            ->getJson(route('transactions.raw-receipt', $deliveryTx))
            ->assertStatus(200)
            ->json('raw_text');
        $this->assertStringContainsString('Tipe: Delivery', $rawText);
        $this->assertStringContainsString('Packaging/Delivery', $rawText);

        // 4. Dashboard API exposes Dine-In, Takeaway, Delivery breakdown
        $chartJson = $this->actingAs($this->owner)
            ->getJson(route('api.dashboard.chart-data', ['filter' => '7_days']))
            ->assertStatus(200)
            ->json();

        $this->assertSame(1, $chartJson['order_types']['dine_in']['count']);
        $this->assertSame(1, $chartJson['order_types']['takeaway']['count']);
        $this->assertSame(1, $chartJson['order_types']['delivery']['count']);
    }

    public function test_fnb_demo_seeder_and_clean_command_preserve_transacted_items(): void
    {
        $cat = Category::create(['name' => 'Retail Lama', 'slug' => 'retail-lama']);
        $unit = Unit::create(['name' => 'Pcs', 'abbreviation' => 'pcs']);

        $unused = Product::create([
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'sku' => 'RET-UNUSED',
            'name' => 'Produk Lama Tanpa Transaksi',
            'buy_price' => 1000,
            'sell_price' => 2000,
            'min_stock' => 1,
        ]);

        $transacted = Product::create([
            'category_id' => $cat->id,
            'unit_id' => $unit->id,
            'sku' => 'RET-USED',
            'name' => 'Produk Pernah Terjual',
            'buy_price' => 1000,
            'sell_price' => 2000,
            'min_stock' => 1,
        ]);
        ProductStock::create(['product_id' => $transacted->id, 'store_id' => $this->store->id, 'qty' => 10]);

        $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'fnb-clean-tx-1',
            'payment_method' => 'cash',
            'amount_paid' => 2000,
            'items' => [['product_id' => $transacted->id, 'qty' => 1]],
        ])->assertStatus(200);

        $this->artisan('pos:demo-fnb', ['--clean' => true])->assertExitCode(0);

        $this->assertSoftDeleted('products', ['id' => $unused->id]);
        $this->assertDatabaseHas('products', ['id' => $transacted->id, 'deleted_at' => null]);

        $fnbLatte = Product::where('sku', 'FNB-001')->firstOrFail();
        $this->assertFileExists(public_path($fnbLatte->photo));
    }
}
