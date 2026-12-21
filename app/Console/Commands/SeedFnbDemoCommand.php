<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Product;
use App\Models\TransactionItem;
use Database\Seeders\FnbDemoSeeder;
use Illuminate\Console\Command;

class SeedFnbDemoCommand extends Command
{
    protected $signature = 'pos:demo-fnb {--clean : Soft-delete produk non-F&B yang belum pernah ditransaksikan agar etalase F&B bersih}';

    protected $description = 'Seed katalog demo F&B (kategori berikon + menu berfoto + stok awal)';

    public function handle(): int
    {
        $this->call('db:seed', ['--class' => FnbDemoSeeder::class, '--force' => true]);

        if ($this->option('clean')) {
            $archivedCount = 0;
            $nonFnbProducts = Product::where('sku', 'not like', 'FNB-%')->get();

            foreach ($nonFnbProducts as $product) {
                $hasHistory = TransactionItem::where('product_id', $product->id)->exists();
                if (! $hasHistory) {
                    $product->delete();
                    $archivedCount++;
                }
            }

            $this->info("Mode --clean: {$archivedCount} produk non-F&B tanpa riwayat transaksi di-soft-delete.");
        }

        return self::SUCCESS;
    }
}
