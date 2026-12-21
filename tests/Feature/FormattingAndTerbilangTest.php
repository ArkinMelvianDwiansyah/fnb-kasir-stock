<?php

namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;

class FormattingAndTerbilangTest extends TestCase
{
    use RefreshDatabase;

    public function test_qty_formatting_strips_trailing_zeros_and_dots_correctly()
    {
        $product = Product::create([
            'name' => 'Produk Bulat',
            'sku' => 'BLT-001',
            'category_id' => \App\Models\Category::firstOrCreate(['name' => 'Umum', 'slug' => 'umum'])->id,
            'unit_id' => \App\Models\Unit::firstOrCreate(['name' => 'Pcs', 'abbreviation' => 'pcs'])->id,
            'buy_price' => 1000,
            'sell_price' => 2000,
        ]);

        \App\Models\ProductStock::create([
            'product_id' => $product->id,
            'store_id' => \App\Models\Store::firstOrCreate(['name' => 'Toko 1'])->id,
            'qty' => 50.000
        ]);

        $product->refresh();
        $this->assertEquals('50 pcs', $product->formatted_stock);

        \App\Models\ProductStock::first()->update(['qty' => 50.500]);
        $product->refresh();
        $this->assertEquals('50.5 pcs', $product->formatted_stock);
    }

    public function test_terbilang_edge_cases()
    {
        $this->assertEquals('Sembilan Ratus Sembilan Puluh Sembilan Juta Sembilan Ratus Sembilan Puluh Sembilan Ribu Sembilan Ratus Sembilan Puluh Sembilan', trim(terbilang(999999999)));
        $this->assertEquals('Satu Miliar', trim(terbilang(1000000000)));
        $this->assertEquals('Satu Miliar Dua Ratus Juta', trim(terbilang(1200000000)));
        $this->assertEquals('Satu Triliun', trim(terbilang(1000000000000)));
        $this->assertEquals('Lima Miliar Lima Ratus', trim(terbilang(5000000500)));
    }
}
