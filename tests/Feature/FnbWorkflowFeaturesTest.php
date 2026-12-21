<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\DiningTable;
use App\Models\ModifierGroup;
use App\Models\ModifierOption;
use App\Models\OpenBill;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Transaction;
use App\Models\User;
use Database\Seeders\FnbDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class FnbWorkflowFeaturesTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;
    protected User $owner;
    protected User $kasir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::create([
            'name' => 'Tave Coffee & Kitchen',
            'address' => 'Jl. Kemang Raya No. 28',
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

        $this->seed(FnbDemoSeeder::class);
    }

    public function test_modifiers_server_side_pricing_validation_and_receipt_rendering(): void
    {
        $latte = Product::where('sku', 'FNB-001')->firstOrFail(); // base 28000
        $cheesecake = Product::where('sku', 'FNB-007')->firstOrFail(); // pastry (no drink modifiers)

        $iceOpt = ModifierOption::where('name', 'Ice')->firstOrFail();
        $hotOpt = ModifierOption::where('name', 'Hot')->firstOrFail();
        $largeOpt = ModifierOption::where('name', 'Large')->firstOrFail(); // +6000
        $oatMilkOpt = ModifierOption::where('name', 'Oat Milk')->firstOrFail(); // +8000

        // 1. Reject selecting 2 options in a single-choice group (Ice + Hot)
        $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'mod-single-conflict',
            'payment_method' => 'qris',
            'items' => [[
                'product_id' => $latte->id,
                'qty' => 1,
                'modifier_option_ids' => [$iceOpt->id, $hotOpt->id],
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 2. Reject modifier option not attached to product (drink modifier on cheesecake)
        $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'mod-invalid-product',
            'payment_method' => 'qris',
            'items' => [[
                'product_id' => $cheesecake->id,
                'qty' => 1,
                'modifier_option_ids' => [$oatMilkOpt->id],
            ]],
        ])->assertStatus(422)
            ->assertJsonPath('success', false);

        // 3. Valid checkout computes canonical server-side price: (28000 + 0 + 6000 + 8000) * 2 = 84000
        $res = $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'mod-valid-1',
            'payment_method' => 'cash',
            'amount_paid' => 100000,
            'order_type' => 'takeaway',
            'guest_name' => 'Nadia',
            'items' => [[
                'product_id' => $latte->id,
                'qty' => 2,
                'sell_price' => 100, // tampered client price must be ignored
                'modifier_option_ids' => [$iceOpt->id, $largeOpt->id, $oatMilkOpt->id],
                'notes' => 'Less Ice',
            ]],
        ]);

        $res->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.subtotal', 84000)
            ->assertJsonPath('data.grand_total', 84000)
            ->assertJsonPath('data.change_amount', 16000);

        $tx = Transaction::where('idempotency_key', 'mod-valid-1')->firstOrFail();
        $item = $tx->items()->firstOrFail();
        $this->assertEquals(42000, (float) $item->sell_price_snapshot);
        $this->assertEquals(14000, (float) $item->modifiers_total);
        $this->assertSame('Ice, Large, Oat Milk', $item->modifiers_summary);

        // Receipt HTML & Raw text include modifiers
        $this->actingAs($this->kasir)
            ->get(route('transactions.receipt', $tx))
            ->assertStatus(200)
            ->assertSee('+ Ice, Large, Oat Milk');

        $rawReceipt = $this->actingAs($this->kasir)
            ->getJson(route('transactions.raw-receipt', $tx))
            ->assertStatus(200)
            ->json('raw_text');
        $this->assertStringContainsString('+ Ice, Large, Oat Milk', $rawReceipt);

        // Transaction kitchen ticket renders items, modifiers, and notes WITHOUT price
        $kitchenRes = $this->actingAs($this->kasir)
            ->get(route('transactions.kitchen-ticket', $tx))
            ->assertStatus(200)
            ->assertSee('STRUK DAPUR / KITCHEN')
            ->assertSee('Iced Coffee Latte')
            ->assertSee('+ Ice, Large, Oat Milk')
            ->assertSee('CATATAN: Less Ice')
            ->assertDontSee('84.000');

        $rawKitchen = $this->actingAs($this->kasir)
            ->getJson(route('transactions.raw-kitchen-ticket', $tx))
            ->assertStatus(200)
            ->json('raw_text');
        $this->assertStringContainsString('2x Iced Coffee Latte', $rawKitchen);
        $this->assertStringContainsString('Less Ice', $rawKitchen);
    }

    public function test_open_bill_lifecycle_follow_up_kitchen_checker_and_table_release(): void
    {
        $table = DiningTable::where('code', 'M-04')->firstOrFail();
        $latte = Product::where('sku', 'FNB-001')->firstOrFail(); // 28000
        $cake = Product::where('sku', 'FNB-007')->firstOrFail(); // 36000
        $largeOpt = ModifierOption::where('name', 'Large')->firstOrFail(); // +6000

        // 1. Round 1: Save Open Bill on Table M-04
        $round1 = $this->actingAs($this->kasir)->postJson(route('api.pos.open-bills.store'), [
            'order_type' => 'dine_in',
            'dining_table_id' => $table->id,
            'guest_name' => 'Budi',
            'items' => [[
                'product_id' => $latte->id,
                'qty' => 1,
                'modifier_option_ids' => [$largeOpt->id],
                'notes' => 'Less Sugar',
            ]],
        ]);

        $round1->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.table_number', 'M-04')
            ->assertJsonPath('data.grand_total', 34000)
            ->assertJsonPath('data.unprinted_items_count', 1);

        $billId = $round1->json('data.id');
        $this->assertSame('occupied', $table->fresh()->effective_status);

        // Unpaid Open Bill must NOT inflate dashboard revenue
        $chartJson = $this->actingAs($this->owner)
            ->getJson(route('api.dashboard.chart-data', ['filter' => '7_days']))
            ->assertStatus(200)
            ->json();
        $this->assertEquals(0, $chartJson['summary']['revenue']);

        // Creating a second conflicting Open Bill on occupied Table M-04 must be rejected
        $this->actingAs($this->kasir)->postJson(route('api.pos.open-bills.store'), [
            'order_type' => 'dine_in',
            'dining_table_id' => $table->id,
            'guest_name' => 'Tamu Lain',
            'items' => [['product_id' => $cake->id, 'qty' => 1]],
        ])->assertStatus(422);

        // 2. Print Kitchen Ticket Round 1
        $k1 = $this->actingAs($this->kasir)
            ->getJson(route('open-bills.raw-kitchen-ticket', ['openBill' => $billId, 'mode' => 'new']))
            ->assertStatus(200);
        $this->assertStringContainsString('STRUK DAPUR / KITCHEN', $k1->json('raw_text'));
        $this->assertStringContainsString('1x Iced Coffee Latte', $k1->json('raw_text'));
        $this->assertStringContainsString('Less Sugar', $k1->json('raw_text'));

        // 3. Round 2: Guest adds 1 more Iced Coffee Latte (same spec) + 1 Cheesecake
        $round2 = $this->actingAs($this->kasir)->postJson(route('api.pos.open-bills.store'), [
            'open_bill_id' => $billId,
            'order_type' => 'dine_in',
            'dining_table_id' => $table->id,
            'guest_name' => 'Budi',
            'items' => [
                [
                    'product_id' => $latte->id,
                    'qty' => 2,
                    'modifier_option_ids' => [$largeOpt->id],
                    'notes' => 'Less Sugar',
                ],
                [
                    'product_id' => $cake->id,
                    'qty' => 1,
                    'notes' => 'Piring terpisah',
                ],
            ],
        ]);

        $round2->assertStatus(200)
            ->assertJsonPath('data.grand_total', 104000) // (34000 * 2) + 36000
            ->assertJsonPath('data.unprinted_items_count', 2); // 1 new latte + 1 new cake

        // 4. Print Follow-Up Kitchen Ticket (mode=new): ONLY delta prints with TAMBAHAN DAPUR header!
        $k2 = $this->actingAs($this->kasir)
            ->getJson(route('open-bills.raw-kitchen-ticket', ['openBill' => $billId, 'mode' => 'new']))
            ->assertStatus(200);
        $this->assertStringContainsString('TAMBAHAN DAPUR', $k2->json('raw_text'));
        $this->assertStringContainsString('1x Iced Coffee Latte', $k2->json('raw_text'));
        $this->assertStringContainsString('1x New York Cheesecake', $k2->json('raw_text'));
        $this->assertStringContainsString('Piring terpisah', $k2->json('raw_text'));

        // 5. Final Settlement (Bayar saat tamu selesai)
        $settle = $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'settle-bill-' . $billId,
            'open_bill_id' => $billId,
            'dining_table_id' => $table->id,
            'order_type' => 'dine_in',
            'table_number' => 'M-04',
            'guest_name' => 'Budi',
            'payment_method' => 'qris',
            'items' => [
                [
                    'product_id' => $latte->id,
                    'qty' => 2,
                    'modifier_option_ids' => [$largeOpt->id],
                    'notes' => 'Less Sugar',
                ],
                [
                    'product_id' => $cake->id,
                    'qty' => 1,
                    'notes' => 'Piring terpisah',
                ],
            ],
        ]);

        $settle->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.grand_total', 104000)
            ->assertJsonPath('data.dining_table_id', $table->id);

        $bill = OpenBill::findOrFail($billId);
        $this->assertSame('paid', $bill->status);
        $this->assertNotNull($bill->transaction_id);
        $this->assertSame('available', $table->fresh()->effective_status);

        // Attempting to settle an already-paid Open Bill with a new key must fail
        $this->actingAs($this->kasir)->postJson(route('checkout'), [
            'idempotency_key' => 'double-settle-' . $billId,
            'open_bill_id' => $billId,
            'payment_method' => 'qris',
            'items' => [['product_id' => $cake->id, 'qty' => 1]],
        ])->assertStatus(422);
    }

    public function test_floor_plan_and_modifier_management_views_and_rbac(): void
    {
        // Kasir can view Denah Meja and reserve/release empty table, but cannot manage tables or modifiers
        $table = DiningTable::where('code', 'M-01')->firstOrFail();

        $this->actingAs($this->kasir)->get(route('tables.index'))
            ->assertStatus(200)
            ->assertSee('Denah Meja')
            ->assertSee('M-01');

        $this->actingAs($this->kasir)->patchJson(route('tables.status', $table), [
            'status' => 'reserved',
        ])->assertStatus(200)
            ->assertJsonPath('data.status', 'reserved');

        $this->actingAs($this->kasir)->post(route('tables.store'), [
            'code' => 'M-99',
            'name' => 'Meja 99',
            'zone' => 'Indoor',
            'capacity' => 4,
        ])->assertStatus(403);

        $this->actingAs($this->kasir)->get(route('modifiers.index'))
            ->assertStatus(403);

        // Owner can create a table and a modifier group
        $this->actingAs($this->owner)->post(route('tables.store'), [
            'code' => 'T-20',
            'name' => 'Terrace 20',
            'zone' => 'Outdoor',
            'capacity' => 6,
        ])->assertRedirect(route('tables.index'));

        $this->assertDatabaseHas('dining_tables', ['code' => 'T-20', 'zone' => 'Outdoor', 'capacity' => 6]);

        $this->actingAs($this->owner)->get(route('modifiers.index'))
            ->assertStatus(200)
            ->assertSee('Varian &amp; Topping', false)
            ->assertSee('Topping &amp; Susu', false);

        $latte = Product::where('sku', 'FNB-001')->firstOrFail();
        $this->actingAs($this->owner)->post(route('modifiers.store'), [
            'name' => 'Kemanisan',
            'selection_type' => 'single',
            'is_required' => true,
            'options' => [
                ['name' => 'Less Sugar', 'price_delta' => 0],
                ['name' => 'Extra Sweet', 'price_delta' => 2000],
            ],
            'product_ids' => [$latte->id],
        ])->assertRedirect(route('modifiers.index'));

        $group = ModifierGroup::where('name', 'Kemanisan')->firstOrFail();
        $this->assertCount(2, $group->options);
        $this->assertTrue($latte->fresh()->modifierGroups->contains('id', $group->id));

        // Cancelling an open bill frees its table
        $billRes = $this->actingAs($this->kasir)->postJson(route('api.pos.open-bills.store'), [
            'order_type' => 'dine_in',
            'dining_table_id' => $table->id,
            'items' => [['product_id' => $latte->id, 'qty' => 1]],
        ])->assertStatus(200);

        $this->assertSame('occupied', $table->fresh()->effective_status);

        $this->actingAs($this->kasir)
            ->deleteJson(route('api.pos.open-bills.destroy', $billRes->json('data.id')))
            ->assertStatus(200)
            ->assertJsonPath('success', true);

        $this->assertSame('available', $table->fresh()->effective_status);
    }
}
