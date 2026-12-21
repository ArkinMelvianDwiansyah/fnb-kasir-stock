<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Process;
use Tests\TestCase;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\User;
use App\Models\Shift;
use Illuminate\Support\Facades\DB;

class RaceConditionTest extends TestCase
{
    // Kita tidak menggunakan trait RefreshDatabase agar state persisten saat diakses oleh proses paralel.
    // Pembersihan data (cleanup) dilakukan secara manual.

    protected function setUp(): void
    {
        parent::setUp();

        if (config('database.default') === 'sqlite' && config('database.connections.sqlite.database') === ':memory:') {
            $this->markTestSkipped('RaceConditionTest requires a shared persistent DB connection rather than isolated SQLite :memory:.');
        }
    }

    public function test_concurrent_stock_deduction()
    {
        // 1. Setup Data Dummy
        $user = User::first() ?? User::factory()->create();
        $storeId = $user->store_id ?? \App\Models\Store::first()->id ?? 1;
        $categoryId = \App\Models\Category::first()->id ?? 1;
        $unitId = \App\Models\Unit::first()->id ?? 1;

        $shift = Shift::firstOrCreate([
            'user_id' => $user->id, 
            'store_id' => $storeId, 
            'started_at' => now(), 
            'opening_balance' => 0
        ]);
        
        $product = Product::create([
            'name' => 'Produk Flash Sale ' . time(),
            'sku' => 'FLASH-' . time(),
            'sell_price' => 5000,
            'category_id' => $categoryId,
            'unit_id' => $unitId,
            'type' => 'single',
            'stock_type' => 'stockable',
            'cost_price' => 1000,
            'is_multi_unit' => false,
        ]);
        
        $stock = ProductStock::create([
            'product_id' => $product->id,
            'store_id' => $storeId,
            'qty' => 10
        ]);

        // 2. Siapkan command artisan untuk testing
        $artisanPath = base_path('artisan');
        
        $runId = time();
        $pool = Process::pool(function ($pool) use ($artisanPath, $product, $runId) {
            // Jalankan 15 proses secara paralel (concurrent)
            for ($i = 0; $i < 15; $i++) {
                $pool->path(base_path())->command("php {$artisanPath} test:concurrent-checkout {$product->id} test-idem-{$runId}-{$i}");
            }
        });

        // 3. Eksekusi Pool
        $results = $pool->start()->wait();

        // 4. Analisis Hasil
        $successCount = 0;
        $failCount = 0;
        $failMessages = [];

        for ($i = 0; $i < 15; $i++) {
            $result = $results[$i];
            $output = $result->output() . $result->errorOutput();
            $allOutputs[] = trim($output);
            if (str_contains($output, 'SUCCESS')) {
                $successCount++;
            } else {
                $failCount++;
                $failMessages[] = trim($output);
            }
        }

        // 5. Assertions
        $this->assertEquals(10, $successCount, "Hanya 10 transaksi yang seharusnya berhasil");
        $this->assertEquals(5, $failCount, "5 transaksi seharusnya gagal karena stok habis");
        
        // Assert Pesan Gagal
        $this->assertStringContainsString('Stok tidak mencukupi', $failMessages[0] ?? '');
        
        // Assert Stok Akhir
        $stock->refresh();
        $this->assertEquals(0, $stock->qty, "Stok akhir harus persis 0");

        // Clean up
        DB::table('transaction_items')->whereIn('transaction_id', function($q) use ($shift) {
            $q->select('id')->from('transactions')->where('shift_id', $shift->id);
        })->delete();
        DB::table('transactions')->where('shift_id', $shift->id)->delete();
        
        $stock->delete();
        $product->delete();
    }

    public function test_duplicate_idempotency_key()
    {
        $product = Product::first();
        
        $artisanPath = base_path('artisan');
        $idemKey = 'DUPLICATE-IDEM-' . time();
        
        // Isi stok 100 sebelum test kedua
        \Illuminate\Support\Facades\DB::table('product_stock')->where('product_id', $product->id)->update(['qty' => 100]);

        $pool = Process::pool(function ($pool) use ($artisanPath, $product, $idemKey) {
            // Kirim 2 request checkout dengan idempotency_key yang SAMA PERSIS bersamaan
            for ($i = 0; $i < 2; $i++) {
                $pool->path(base_path())->command("php {$artisanPath} test:concurrent-checkout {$product->id} {$idemKey}");
            }
        });

        $results = $pool->start()->wait();
        
        $successCount2 = 0;
        for ($i = 0; $i < 2; $i++) {
            $result = $results[$i];
            $output = $result->output() . $result->errorOutput();
            if (str_contains($output, 'SUCCESS')) {
                $successCount2++;
            }
            if (str_contains($output, 'Exception')) {
                 throw new \Exception("SECOND TEST CMD FAILED: " . $output);
            }
        }

        // Cek jumlah transaksi di database
        $transactionsCount = DB::table('transactions')->where('idempotency_key', $idemKey)->count();
        
        // Assert
        $this->assertEquals(1, $transactionsCount, "Hanya boleh ada 1 transaksi yang tercipta dari key yang sama (Duplikat harus dicegah)");
        $this->assertEquals(1, $successCount2, "Satu berhasil, satu gagal.");
    }
}
