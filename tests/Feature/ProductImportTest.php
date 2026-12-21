<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;
use App\Models\User;
use App\Models\Role;
use App\Models\Store;
use App\Models\Category;
use App\Models\Unit;
use App\Models\Product;
use App\Models\ProductImportLog;
use App\Jobs\ProcessProductImport;

class ProductImportTest extends TestCase
{
    use RefreshDatabase;

    protected $owner;
    protected $kasir;
    protected $store;
    protected $category;
    protected $unit;

    protected function setUp(): void
    {
        parent::setUp();
        
        $this->artisan('db:seed', ['--class' => 'RolesAndPermissionsSeeder']);
        
        $this->store = Store::create(['name' => 'Toko Test', 'address' => 'Test', 'phone' => '123', 'is_active' => true]);
        
        $this->owner = User::create(['name' => 'Owner', 'email' => 'owner@test.com', 'password' => '123', 'store_id' => $this->store->id]);
        $this->owner->assignRole('Owner');

        $this->kasir = User::create(['name' => 'Kasir', 'email' => 'kasir@test.com', 'password' => '123', 'store_id' => $this->store->id]);
        $this->kasir->assignRole('Kasir');

        $this->category = Category::create(['name' => 'Makanan', 'slug' => 'makanan']);
        $this->unit = Unit::create(['name' => 'Pcs', 'abbreviation' => 'pcs']);
    }

    private function createCsv($filename, $content)
    {
        $path = storage_path('app/temp-imports/' . $filename);
        if (!is_dir(dirname($path))) mkdir(dirname($path), 0777, true);
        file_put_contents($path, $content);
        return new UploadedFile($path, $filename, 'text/csv', null, true);
    }

    public function test_kasir_cannot_access_import()
    {
        $this->withoutMiddleware([\App\Http\Middleware\ForcePasswordChange::class]);
        $response = $this->actingAs($this->kasir)->get(route('settings.imports.index'));
        $response->assertStatus(403);
    }

    public function test_owner_can_upload_and_preview_valid_file()
    {
        $this->withoutMiddleware([\App\Http\Middleware\ForcePasswordChange::class]);
        Storage::fake('local');
        $header = "nama_produk,sku,kategori,satuan,harga_beli,harga_jual,stok_awal,batas_min_stok\n";
        $row1 = "Produk A,SKU-A,Makanan,Pcs,1000,2000,10,2\n";
        $file = UploadedFile::fake()->createWithContent('import.csv', $header . $row1);

        $response = $this->actingAs($this->owner)->post(route('settings.imports.preview'), [
            'file' => $file
        ]);

        $response->assertStatus(200);
        $response->assertViewHas('validRows');
        $this->assertCount(1, $response->viewData('validRows'));
        $this->assertCount(0, $response->viewData('invalidRows'));
    }

    public function test_import_detects_existing_sku_and_internal_duplicates()
    {
        $this->withoutMiddleware([\App\Http\Middleware\ForcePasswordChange::class]);
        Product::create(['name' => 'Lama', 'sku' => 'SKU-OLD', 'category_id' => $this->category->id, 'unit_id' => $this->unit->id, 'buy_price' => 1000, 'sell_price' => 2000]);

        $header = "nama_produk,sku,kategori,satuan,harga_beli,harga_jual\n";
        $row1 = "Baru 1,SKU-OLD,Makanan,Pcs,1000,2000\n"; // Duplicate with DB
        $row2 = "Baru 2,SKU-DUP,Makanan,Pcs,1000,2000\n";
        $row3 = "Baru 3,SKU-DUP,Makanan,Pcs,1000,2000\n"; // Internal duplicate
        $file = UploadedFile::fake()->createWithContent('import2.csv', $header . $row1 . $row2 . $row3);

        $response = $this->actingAs($this->owner)->post(route('settings.imports.preview'), [
            'file' => $file
        ]);

        $invalidRows = $response->viewData('invalidRows');
        $validRows = $response->viewData('validRows');

        $this->assertCount(2, $invalidRows); // row1 and row3 are invalid
        $this->assertCount(1, $validRows); // row2 is valid
    }

    public function test_job_processes_valid_data_and_deletes_temp_file()
    {
        Storage::fake('local');
        $header = "nama_produk,sku,kategori,satuan,harga_beli,harga_jual\n";
        $row1 = "Produk Job,SKU-JOB,Makanan,Pcs,1000,2000\n";
        
        $path = 'temp-imports/testjob.csv';
        Storage::put($path, $header . $row1);

        $log = ProductImportLog::create([
            'user_id' => $this->owner->id,
            'store_id' => $this->store->id,
            'original_filename' => 'testjob.csv',
            'temp_file_path' => $path,
            'status' => 'processing',
        ]);

        $job = new ProcessProductImport($log);
        $job->handle();

        $log->refresh();
        $this->assertEquals('completed', $log->status);
        $this->assertEquals(1, $log->success_count);
        
        $this->assertDatabaseHas('products', ['sku' => 'SKU-JOB']);
        Storage::assertMissing($path);
    }

    public function test_rollback_simulation_prevents_partial_inserts()
    {
        Storage::fake('local');
        $header = "nama_produk,sku,kategori,satuan,harga_beli,harga_jual\n";
        $row1 = "Valid 1,SKU-V1,Makanan,Pcs,1000,2000\n";
        $row2 = "Valid 2,SKU-V2,Makanan,Pcs,1000,2000\n";
        $row3 = "Fatal,FORCE_ROLLBACK_SKU,Makanan,Pcs,1000,2000\n"; // Triggers exception
        
        $path = 'temp-imports/testfatal.csv';
        Storage::put($path, $header . $row1 . $row2 . $row3);

        $log = ProductImportLog::create([
            'user_id' => $this->owner->id,
            'store_id' => $this->store->id,
            'original_filename' => 'testfatal.csv',
            'temp_file_path' => $path,
            'status' => 'processing',
        ]);

        $job = new ProcessProductImport($log);
        $job->handle();

        $log->refresh();
        $this->assertEquals('failed', $log->status);
        
        // Assert Rollback worked: SKU-V1 and SKU-V2 MUST NOT exist
        $this->assertDatabaseMissing('products', ['sku' => 'SKU-V1']);
        $this->assertDatabaseMissing('products', ['sku' => 'SKU-V2']);
    }
}
