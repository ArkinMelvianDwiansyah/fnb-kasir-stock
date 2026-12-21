<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Shift;
use App\Models\Store;
use App\Models\StoreBankAccount;
use App\Models\Transaction;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CheckoutAndQueryFixTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;
    protected User $owner;
    protected User $kasir;
    protected Category $catA;
    protected Category $catB;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::create([
            'name' => 'Toko Test',
            'address' => 'Jl. Test',
            'phone' => '08123456789',
            'is_active' => true,
        ]);

        Role::firstOrCreate(['name' => 'Owner']);
        Role::firstOrCreate(['name' => 'Kasir']);

        $this->owner = User::factory()->create(['store_id' => $this->store->id]);
        $this->owner->assignRole('Owner');

        $this->kasir = User::factory()->create(['store_id' => $this->store->id]);
        $this->kasir->assignRole('Kasir');

        Shift::create([
            'user_id' => $this->kasir->id,
            'store_id' => $this->store->id,
            'started_at' => now(),
            'opening_balance' => 0,
        ]);

        $this->catA = Category::create(['name' => 'Kategori A', 'slug' => 'kategori-a']);
        $this->catB = Category::create(['name' => 'Kategori B', 'slug' => 'kategori-b']);
        $this->unit = Unit::create(['name' => 'Pcs', 'abbreviation' => 'pcs']);
    }

    public function test_checkout_ignores_tampered_client_prices_and_fixes_raw_receipt(): void
    {
        $product = Product::create([
            'name' => 'Beras Premium',
            'sku' => 'BRS-99',
            'category_id' => $this->catA->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 12000,
            'sell_price' => 15000,
            'is_multi_unit' => false,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 20,
        ]);

        $response = $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'tamper-check-1',
            'payment_method' => 'cash',
            'amount_paid' => 50000,
            'items' => [[
                'product_id' => $product->id,
                'qty' => 2,
                'sale_unit' => 'base',
                'sell_price' => 1,
                'buy_price' => 1,
            ]],
        ]);

        $response->assertStatus(200);
        $txId = $response->json('data.id');

        $this->assertDatabaseHas('transactions', [
            'id' => $txId,
            'subtotal' => 30000,
            'grand_total' => 30000,
            'amount_paid' => 50000,
            'change_amount' => 20000,
        ]);

        $this->assertDatabaseHas('transaction_items', [
            'transaction_id' => $txId,
            'product_id' => $product->id,
            'sell_price_snapshot' => 15000,
            'buy_price_snapshot' => 12000,
            'subtotal' => 30000,
        ]);

        $rawResponse = $this->actingAs($this->kasir)->getJson("/transactions/{$txId}/raw-receipt");
        $rawResponse->assertStatus(200);
        $this->assertStringContainsString('2 pcs x 15.000', $rawResponse->json('raw_text'));
        $this->assertStringContainsString('Tunai', $rawResponse->json('raw_text'));
        $this->assertStringContainsString('20.000', $rawResponse->json('raw_text'));
    }

    public function test_checkout_validates_transfer_bank_account_and_soft_deletes(): void
    {
        $product = Product::create([
            'name' => 'Gula Pasir',
            'sku' => 'GLA-01',
            'category_id' => $this->catA->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 10000,
            'sell_price' => 14000,
            'is_multi_unit' => false,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 10,
        ]);

        $otherStore = Store::create(['name' => 'Toko Lain', 'is_active' => true]);
        $otherBank = StoreBankAccount::create([
            'store_id' => $otherStore->id,
            'bank_name' => 'BCA',
            'account_number' => '88887777',
            'account_name' => 'Other',
            'is_primary' => true,
        ]);

        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'trf-missing-bank',
            'payment_method' => 'transfer',
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['store_bank_account_id']);

        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'trf-other-bank',
            'payment_method' => 'transfer',
            'store_bank_account_id' => $otherBank->id,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['store_bank_account_id']);

        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'alt-invalid',
            'payment_method' => 'cash',
            'amount_paid' => 20000,
            'items' => [['product_id' => $product->id, 'qty' => 1, 'sale_unit' => 'alt']],
        ])->assertStatus(422);

        $deletedProduct = Product::create([
            'name' => 'Produk Dihapus',
            'sku' => 'DEL-01',
            'category_id' => $this->catA->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 1000,
            'sell_price' => 2000,
        ]);
        $deletedProduct->delete();

        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'deleted-prod',
            'payment_method' => 'cash',
            'amount_paid' => 5000,
            'items' => [['product_id' => $deletedProduct->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['items.0.product_id']);
    }

    public function test_product_search_groups_or_where_with_category_filter(): void
    {
        Product::create([
            'name' => 'Sabun A',
            'sku' => 'SBN-A',
            'barcode' => '111',
            'category_id' => $this->catA->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 1000,
            'sell_price' => 2000,
        ]);
        Product::create([
            'name' => 'Sabun B',
            'sku' => 'SBN-B',
            'barcode' => '222',
            'category_id' => $this->catB->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 1000,
            'sell_price' => 2000,
        ]);

        $response = $this->actingAs($this->owner)->get('/products?search=Sabun&status=' . $this->catB->id);
        $response->assertStatus(200);
        $response->assertSee('Sabun B');
        $response->assertDontSee('Sabun A');
    }

    public function test_customer_can_be_created_with_nullable_phone(): void
    {
        $response = $this->actingAs($this->owner)->post('/customers', [
            'name' => 'Pelanggan Tanpa HP',
            'phone' => null,
            'is_active' => '1',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('customers', [
            'name' => 'Pelanggan Tanpa HP',
            'phone' => null,
        ]);
    }

    public function test_owner_display_excludes_voided_transactions_and_dashboard_chart_works_on_sqlite(): void
    {
        $shift = Shift::first();

        Transaction::create([
            'shift_id' => $shift->id,
            'user_id' => $this->kasir->id,
            'receipt_number' => 'TRX-COMP-1',
            'idempotency_key' => 'comp-1',
            'subtotal' => 50000,
            'discount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 50000,
            'payment_method' => 'cash',
            'status' => 'completed',
        ]);

        Transaction::create([
            'shift_id' => $shift->id,
            'user_id' => $this->kasir->id,
            'receipt_number' => 'TRX-VOID-1',
            'idempotency_key' => 'void-1',
            'subtotal' => 90000,
            'discount' => 0,
            'shipping_cost' => 0,
            'grand_total' => 90000,
            'payment_method' => 'cash',
            'status' => 'voided',
        ]);

        $displayResponse = $this->actingAs($this->owner)->get('/owner-display');
        $displayResponse->assertStatus(200);
        $displayResponse->assertViewHas('todayRevenue', 50000);
        $displayResponse->assertViewHas('totalTransactions', 1);

        $chartResponse = $this->actingAs($this->owner)->getJson('/api/dashboard/chart-data?filter=7_days');
        $chartResponse->assertStatus(200);
        $this->assertEquals(50000, $chartResponse->json('summary.revenue'));
    }

    public function test_sales_report_pagination_and_employee_customer_search(): void
    {
        $shift = Shift::first();
        for ($i = 1; $i <= 12; $i++) {
            Transaction::create([
                'shift_id' => $shift->id,
                'user_id' => $this->kasir->id,
                'receipt_number' => "TRX-PAG-{$i}",
                'idempotency_key' => "pag-{$i}",
                'subtotal' => 10000,
                'discount' => 0,
                'shipping_cost' => 0,
                'grand_total' => 10000,
                'payment_method' => 'cash',
                'status' => 'completed',
            ]);
        }

        $reportRes = $this->actingAs($this->owner)->get('/reports/sales?per_page=10');
        $reportRes->assertStatus(200);
        $reportRes->assertViewHas('totalTransactions', 12);
        $reportRes->assertViewHas('totalProductRevenue', 120000);
        $this->assertCount(10, $reportRes->viewData('transactions'));

        Customer::create(['name' => 'Budi Santoso', 'phone' => '0811111111', 'is_active' => true]);
        Customer::create(['name' => 'Siti Aminah', 'phone' => '0822222222', 'is_active' => true]);
        $custRes = $this->actingAs($this->owner)->get('/customers?search=Budi');
        $custRes->assertStatus(200)->assertSee('Budi Santoso')->assertDontSee('Siti Aminah');

        $empRes = $this->actingAs($this->owner)->get('/settings/employees?search=' . urlencode($this->kasir->email));
        $empRes->assertStatus(200)->assertSee($this->kasir->email);
    }

    public function test_cash_underpayment_is_rejected_and_stock_unchanged(): void
    {
        $product = Product::create([
            'name' => 'Pelet Ikan 1Kg',
            'sku' => 'PLT-01',
            'barcode' => '8991234567890',
            'category_id' => $this->catA->id,
            'unit_id' => $this->unit->id,
            'buy_price' => 10000,
            'sell_price' => 18000,
        ]);
        ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $this->store->id,
            'qty' => 10,
        ]);

        // Omitting amount_paid for cash must return 422
        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'underpay-omit',
            'payment_method' => 'cash',
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(422)->assertJsonValidationErrors(['amount_paid']);

        // amount_paid < grand_total must return 422 and keep stock intact
        $this->actingAs($this->kasir)->postJson('/checkout', [
            'idempotency_key' => 'underpay-low',
            'payment_method' => 'cash',
            'amount_paid' => 5000,
            'items' => [['product_id' => $product->id, 'qty' => 1]],
        ])->assertStatus(422);

        $this->assertDatabaseHas('product_stock', [
            'product_id' => $product->id,
            'qty' => 10,
        ]);
    }

    public function test_categories_units_search_pos_sku_barcode_and_owner_display_no_n_plus_one(): void
    {
        // Category & Unit search filter
        $catSearchRes = $this->actingAs($this->owner)->get('/categories?search=Kategori%20A');
        $catSearchRes->assertStatus(200)->assertSee('Kategori A')->assertDontSee('Kategori B');

        \App\Models\Unit::create(['name' => 'Karung', 'abbreviation' => 'krg']);
        $unitSearchRes = $this->actingAs($this->owner)->get('/units?search=krg');
        $unitSearchRes->assertStatus(200)->assertSee('Karung')->assertDontSee('Pcs');

        // Seed 25 products across categories and check OwnerDisplay stays free of N+1 queries
        for ($i = 1; $i <= 25; $i++) {
            $p = Product::create([
                'name' => "Produk TV {$i}",
                'sku' => "TV-{$i}",
                'barcode' => "899000{$i}",
                'category_id' => $i % 2 === 0 ? $this->catA->id : $this->catB->id,
                'unit_id' => $this->unit->id,
                'buy_price' => 5000,
                'sell_price' => 9000,
            ]);
            ProductStock::create([
                'product_id' => $p->id,
                'store_id' => $this->store->id,
                'qty' => $i % 5,
            ]);
        }

        \Illuminate\Support\Facades\DB::flushQueryLog();
        \Illuminate\Support\Facades\DB::enableQueryLog();
        $displayRes = $this->actingAs($this->owner)->get('/owner-display');
        $queryCount = count(\Illuminate\Support\Facades\DB::getQueryLog());
        \Illuminate\Support\Facades\DB::disableQueryLog();

        $displayRes->assertStatus(200);
        $this->assertLessThan(20, $queryCount, "OwnerDisplay triggered {$queryCount} queries (expected eager-loaded < 20)");

        // POS API & Blade include sku and barcode and omit broken isDarkMode reference
        $posApi = $this->actingAs($this->kasir)->getJson('/api/pos/products');
        $posApi->assertStatus(200);
        $first = collect($posApi->json())->firstWhere('sku', 'TV-1');
        $this->assertNotNull($first);
        $this->assertSame('8990001', $first['barcode']);

        $posView = $this->actingAs($this->kasir)->get('/pos');
        $posView->assertStatus(200)->assertDontSee('isDarkMode', false);
    }
}
