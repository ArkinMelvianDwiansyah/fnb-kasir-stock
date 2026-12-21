<?php

namespace Tests\Feature;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Shift;
use App\Models\StockOpname;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ExtendedFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;
    protected User $owner;
    protected User $admin;
    protected User $kasir;
    protected Category $category;
    protected Unit $unit;
    protected array $createdBackupFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::create([
            'name' => 'Toko Nusa Indah',
            'address' => 'Jl. Raya Test',
            'phone' => '081234567890',
            'is_active' => true,
        ]);

        foreach (['Owner', 'Admin Toko', 'Kasir'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->owner = User::factory()->create(['store_id' => $this->store->id]);
        $this->owner->assignRole('Owner');

        $this->admin = User::factory()->create(['store_id' => $this->store->id]);
        $this->admin->assignRole('Admin Toko');

        $this->kasir = User::factory()->create(['store_id' => $this->store->id]);
        $this->kasir->assignRole('Kasir');

        Shift::create([
            'user_id' => $this->kasir->id,
            'store_id' => $this->store->id,
            'started_at' => now(),
            'opening_balance' => 0,
        ]);

        $this->category = Category::create(['name' => 'Pakan Ikan', 'slug' => 'pakan-ikan']);
        $this->unit = Unit::create(['name' => 'Pcs', 'abbreviation' => 'pcs']);
    }

    protected function tearDown(): void
    {
        foreach ($this->createdBackupFiles as $file) {
            @unlink($file);
        }
        parent::tearDown();
    }

    public function test_stock_opname_and_unified_stock_history_ledger(): void
    {
        $product = Product::create([
            'name' => 'Pelet Koi 1Kg',
            'sku' => 'KOI-01',
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 10000,
            'sell_price' => 15000,
            'min_stock' => 5,
        ]);
        $stock = ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 0,
        ]);

        // 1. Manual adjust +10
        $this->actingAs($this->admin)->post('/stock/adjust', [
            'stock_id' => $stock->id,
            'type' => 'add',
            'amount' => 10,
            'min_stock' => 5,
            'notes' => 'Stok awal test',
        ])->assertRedirect();

        // 2. POS sale -2
        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'opn-sale-1',
            'payment_method' => 'cash',
            'amount_paid' => 50000,
            'items' => [['product_id' => $product->id, 'qty' => 2]],
        ])->assertStatus(200);

        // 3. Create Stock Opname draft (expects system_qty = 8)
        $this->actingAs($this->kasir)->get('/stock-opname')->assertStatus(403);

        $createRes = $this->actingAs($this->admin)->post('/stock-opname', [
            'category_id' => $this->category->id,
            'notes' => 'Opname Mingguan',
        ]);
        $opname = StockOpname::firstOrFail();
        $createRes->assertRedirect(route('stock-opname.show', $opname));
        $item = $opname->items()->firstOrFail();
        $this->assertEquals(8, (float) $item->system_qty);

        // 4. Finalize opname with physical count = 12 (+4 surplus)
        $this->actingAs($this->admin)->post("/stock-opname/{$opname->id}/finalize", [
            'notes' => 'Opname Mingguan Final',
            'items' => [$item->id => 12],
        ])->assertRedirect();

        $opname->refresh();
        $stock->refresh();
        $this->assertSame('completed', $opname->status);
        $this->assertEquals(12, (float) $stock->qty);

        // Completed opname cannot be deleted or re-finalized
        $this->actingAs($this->admin)->delete("/stock-opname/{$opname->id}")
            ->assertRedirect();
        $this->assertDatabaseHas('stock_opnames', ['id' => $opname->id]);

        // 5. History API combines manual (+10), sale (-2), and opname (+4)
        $history = $this->actingAs($this->admin)->getJson("/stock/{$stock->id}/history")
            ->assertStatus(200)
            ->json();

        $types = collect($history)->pluck('type')->all();
        $this->assertContains('manual', $types);
        $this->assertContains('sale', $types);
        $this->assertContains('opname', $types);
    }

    public function test_tax_and_max_discount_settings_apply_to_pos_checkout_and_receipt(): void
    {
        $product = Product::create([
            'name' => 'Vitamin Burung',
            'sku' => 'VIT-01',
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 50000,
            'sell_price' => 100000,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 20,
        ]);

        // Enable 10% PPN & cap Kasir discount at 15%
        $this->actingAs($this->owner)->post('/settings/tax-discount', [
            'tax_enabled' => '1',
            'tax_name' => 'PPN',
            'tax_rate' => 10,
            'max_discount_percent' => 15,
        ])->assertRedirect('/settings/tax-discount');

        // Kasir discount 25,000 (25% > 15%) must be rejected 422
        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'tax-disc-over',
            'payment_method' => 'cash',
            'amount_paid' => 200000,
            'discount' => 25000,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(422);

        // Kasir discount 10,000 (10% <= 15%): taxable=90,000, tax(10%)=9,000, grand_total=99,000
        $res = $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'tax-disc-ok',
            'payment_method' => 'cash',
            'amount_paid' => 100000,
            'discount' => 10000,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(200);

        $txId = $res->json('data.id');
        $this->assertDatabaseHas('transactions', [
            'id' => $txId,
            'subtotal' => 100000,
            'discount' => 10000,
            'tax_amount' => 9000,
            'tax_rate_snapshot' => 10,
            'grand_total' => 99000,
            'amount_paid' => 100000,
            'change_amount' => 1000,
        ]);

        // Owner discount 50,000 (50% > 15%) bypasses cashier limit cleanly
        $this->actingAs($this->owner)->postJson('/checkout', [
            'idempotency_key' => 'tax-disc-owner',
            'payment_method' => 'cash',
            'amount_paid' => 100000,
            'discount' => 50000,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(200);

        // Receipt & Raw receipt include PPN line
        $this->actingAs($this->kasir)->get("/transactions/{$txId}/receipt")
            ->assertStatus(200)
            ->assertSee('PPN (10%)');

        $raw = $this->actingAs($this->kasir)->getJson("/transactions/{$txId}/raw-receipt")
            ->assertStatus(200)
            ->json('raw_text');
        $this->assertStringContainsString('PPN (10%)', $raw);
    }

    public function test_activity_logs_and_database_backup_with_rbac(): void
    {
        // Product creation logs activity
        $this->actingAs($this->admin)->post('/products', [
            'name' => 'Menu Baru Test',
            'sku' => 'MNU-999',
            'sell_price' => 25000,
            'category_id' => $this->category->id,
            'unit_id' => $this->unit->id,
        ])->assertRedirect();

        $product = Product::where('sku', 'MNU-999')->firstOrFail();
        $this->assertTrue(ActivityLog::where('action', 'product.create')->where('model_id', $product->id)->exists());

        // Activity logs route restricted to Owner
        $this->actingAs($this->admin)->get('/settings/activity-logs')->assertStatus(403);
        $this->actingAs($this->kasir)->get('/settings/activity-logs')->assertStatus(403);
        $this->actingAs($this->owner)->get('/settings/activity-logs')
            ->assertStatus(200)
            ->assertSee('MNU-999');

        // Database backup restricted to Owner + safe path traversal guard
        $this->actingAs($this->admin)->get('/settings/backup')->assertStatus(403);
        $this->actingAs($this->kasir)->post('/settings/backup/create')->assertStatus(403);

        $beforeFiles = File::isDirectory(storage_path('app/backups'))
            ? collect(File::files(storage_path('app/backups')))->map->getPathname()->all()
            : [];

        $this->actingAs($this->owner)->post('/settings/backup/create')->assertRedirect('/settings/backup');

        $afterFiles = collect(File::files(storage_path('app/backups')))->map->getPathname()->all();
        $newFiles = array_values(array_diff($afterFiles, $beforeFiles));
        $this->assertNotEmpty($newFiles);
        $this->createdBackupFiles = array_merge($this->createdBackupFiles, $newFiles);

        $createdName = basename($newFiles[0]);
        $this->actingAs($this->owner)->get('/settings/backup')->assertStatus(200)->assertSee($createdName);
        $this->actingAs($this->owner)->get("/settings/backup/{$createdName}/download")->assertStatus(200);
        $this->actingAs($this->owner)->get('/settings/backup/..%2F..%2F.env/download')->assertStatus(404);
        $this->actingAs($this->owner)->delete("/settings/backup/{$createdName}")->assertRedirect('/settings/backup');
        $this->assertFileDoesNotExist($newFiles[0]);
    }
}
