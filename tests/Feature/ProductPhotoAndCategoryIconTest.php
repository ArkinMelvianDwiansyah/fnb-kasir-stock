<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Models\Unit;
use App\Models\User;
use App\Support\CategoryIcon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ProductPhotoAndCategoryIconTest extends TestCase
{
    use RefreshDatabase;

    protected Store $store;
    protected User $admin;
    protected Category $category;
    protected Unit $unit;

    protected function setUp(): void
    {
        parent::setUp();

        $this->store = Store::create([
            'name' => 'Toko Portofolio Test',
            'address' => 'Jl. Test',
            'phone' => '08123456789',
            'is_active' => true,
        ]);

        foreach (['Owner', 'Admin Toko', 'Kasir'] as $roleName) {
            Role::firstOrCreate(['name' => $roleName]);
        }

        $this->admin = User::factory()->create([
            'store_id' => $this->store->id,
            'is_active' => true,
            'must_change_password' => false,
        ]);
        $this->admin->assignRole('Admin Toko');

        Shift::create([
            'user_id' => $this->admin->id,
            'store_id' => $this->store->id,
            'started_at' => now(),
            'opening_balance' => 0,
        ]);

        $this->category = Category::create([
            'name' => 'Minuman',
            'slug' => 'minuman',
            'icon' => 'coffee',
        ]);
        $this->unit = Unit::create([
            'name' => 'Pcs',
            'abbreviation' => 'pcs',
        ]);
    }

    public function test_admin_can_upload_replace_remove_and_delete_product_photo(): void
    {
        Storage::fake('public');

        $photo = UploadedFile::fake()->image('kopi.jpg', 300, 300);

        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'Kopi Susu Gula Aren',
                'sku' => 'KPI-001',
                'buy_price' => 8000,
                'sell_price' => 18000,
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'photo' => $photo,
            ])
            ->assertRedirect(route('products.index'));

        $product = Product::where('sku', 'KPI-001')->firstOrFail();
        $this->assertNotNull($product->photo);
        $this->assertStringContainsString('/storage/' . $product->photo, (string) $product->photo_url);
        Storage::disk('public')->assertExists($product->photo);

        $firstPhotoPath = $product->photo;

        // Verify photo_url is exposed on Products page and POS API
        $this->actingAs($this->admin)
            ->get(route('products.index'))
            ->assertStatus(200)
            ->assertSee($product->photo_url, false);

        $this->actingAs($this->admin)
            ->getJson(route('api.pos.products'))
            ->assertStatus(200)
            ->assertJsonFragment([
                'id' => $product->id,
                'photo_url' => $product->photo_url,
            ]);

        // Update without uploading keeps existing photo
        $this->actingAs($this->admin)
            ->put(route('products.update', $product), [
                'name' => 'Kopi Susu Arena',
                'sku' => 'KPI-001',
                'buy_price' => 8500,
                'sell_price' => 19000,
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertSame($firstPhotoPath, $product->photo);
        Storage::disk('public')->assertExists($firstPhotoPath);

        // Replace with a new photo deletes the old file
        $newPhoto = UploadedFile::fake()->image('kopi-baru.png', 300, 300);
        $this->actingAs($this->admin)
            ->put(route('products.update', $product), [
                'name' => 'Kopi Susu Arena',
                'sku' => 'KPI-001',
                'buy_price' => 8500,
                'sell_price' => 19000,
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'photo' => $newPhoto,
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNotSame($firstPhotoPath, $product->photo);
        Storage::disk('public')->assertMissing($firstPhotoPath);
        Storage::disk('public')->assertExists($product->photo);

        $secondPhotoPath = $product->photo;

        // Remove photo explicitly
        $this->actingAs($this->admin)
            ->put(route('products.update', $product), [
                'name' => 'Kopi Susu Arena',
                'sku' => 'KPI-001',
                'buy_price' => 8500,
                'sell_price' => 19000,
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'remove_photo' => '1',
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $this->assertNull($product->photo);
        $this->assertNull($product->photo_url);
        Storage::disk('public')->assertMissing($secondPhotoPath);

        // Upload again and delete product -> photo file cleaned up
        $thirdPhoto = UploadedFile::fake()->image('kopi-hapus.webp', 200, 200);
        $this->actingAs($this->admin)
            ->put(route('products.update', $product), [
                'name' => 'Kopi Susu Arena',
                'sku' => 'KPI-001',
                'buy_price' => 8500,
                'sell_price' => 19000,
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'photo' => $thirdPhoto,
            ])
            ->assertRedirect(route('products.index'));

        $product->refresh();
        $thirdPhotoPath = $product->photo;
        Storage::disk('public')->assertExists($thirdPhotoPath);

        $this->actingAs($this->admin)
            ->delete(route('products.destroy', $product))
            ->assertRedirect(route('products.index'));

        Storage::disk('public')->assertMissing($thirdPhotoPath);
    }

    public function test_invalid_product_photo_is_rejected(): void
    {
        Storage::fake('public');

        $invalidFile = UploadedFile::fake()->create('malware.txt', 10, 'text/plain');

        $this->actingAs($this->admin)
            ->post(route('products.store'), [
                'name' => 'Produk Invalid',
                'sku' => 'INV-001',
                'sell_price' => 5000,
                'category_id' => $this->category->id,
                'unit_id' => $this->unit->id,
                'photo' => $invalidFile,
            ])
            ->assertSessionHasErrors('photo');

        $this->assertDatabaseMissing('products', ['sku' => 'INV-001']);
    }

    public function test_admin_can_assign_update_and_clear_category_icon_and_pos_renders_it(): void
    {
        $this->actingAs($this->admin)
            ->post(route('categories.store'), [
                'name' => 'Snack & Roti',
                'icon' => 'cookie',
            ])
            ->assertRedirect();

        $category = Category::where('slug', 'snack-roti')->firstOrFail();
        $this->assertSame('cookie', $category->icon);

        Product::create([
            'category_id' => $category->id,
            'unit_id' => $this->unit->id,
            'sku' => 'SNK-001',
            'name' => 'Croissant Keju',
            'buy_price' => 10000,
            'sell_price' => 20000,
            'min_stock' => 2,
        ]);

        // Rendered in categories list and POS filter bar
        $this->actingAs($this->admin)
            ->get(route('categories.index'))
            ->assertStatus(200)
            ->assertSee('Snack &amp; Roti', false)
            ->assertSee(CategoryIcon::get('cookie')['label']);

        $this->actingAs($this->admin)
            ->get(route('pos.index'))
            ->assertStatus(200)
            ->assertSee(CategoryIcon::get('cookie')['svg'], false);

        // Update icon to another curated key
        $this->actingAs($this->admin)
            ->put(route('categories.update', $category), [
                'name' => 'Snack & Roti',
                'icon' => 'gift',
            ])
            ->assertRedirect();

        $this->assertSame('gift', $category->fresh()->icon);

        // Clear icon back to null
        $this->actingAs($this->admin)
            ->put(route('categories.update', $category), [
                'name' => 'Snack & Roti',
                'icon' => '',
            ])
            ->assertRedirect();

        $this->assertNull($category->fresh()->icon);
    }

    public function test_invalid_category_icon_is_rejected(): void
    {
        $this->actingAs($this->admin)
            ->post(route('categories.store'), [
                'name' => 'Kategori X',
                'icon' => '<script>alert(1)</script>',
            ])
            ->assertSessionHasErrors('icon');

        $this->assertDatabaseMissing('categories', ['name' => 'Kategori X']);
    }
}
