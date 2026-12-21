<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Product;
use App\Models\Category;
use App\Models\Shift;
use App\Models\Customer;

class PosController extends Controller
{
    public function index(Request $request)
    {
        // 1. Ambil data shift aktif milik user ini
        $activeShift = Shift::where('user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->first();
            
        // Jika belum ada shift, kita buatkan shift dummy sementara agar UI bisa terbuka
        if (!$activeShift) {
            $activeShift = Shift::create([
                'user_id' => $request->user()->id,
                'store_id' => $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1), // Fallback ke Store pertama
                'opening_balance' => 0,
                'started_at' => now(),
            ]);
        }

        // 2. Ambil data produk beserta stok dan kategorinya
        $storeId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        $posProducts = $this->loadPosProducts($storeId)->map(fn (Product $product) => $this->mapPosProduct($product))->values();

        $categories = Category::whereHas('products')->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $units = \App\Models\Unit::orderBy('name')->get();
        $store = \App\Models\Store::with('bankAccounts')->first() ?? new \App\Models\Store();
        $taxConfig = \App\Services\AppSettingService::getTaxDiscountConfig();
        $isOwner = (bool) $request->user()?->hasRole('Owner');

        $posConfig = [
            'allProducts' => $posProducts,
            'routes' => [
                'products' => route('api.pos.products'),
                'stockSync' => route('api.pos.stock-sync'),
                'checkout' => route('checkout'),
            ],
            'defaultPrintMethod' => $store->receipt_print_method ?? 'browser',
            'autoPrint' => (bool) $store->receipt_auto_print,
            'qzPrinterName' => $store->receipt_qz_printer_name ?? '',
            'taxEnabled' => ! empty($taxConfig['tax_enabled']),
            'taxName' => $taxConfig['tax_name'] ?? 'PPN',
            'taxRate' => (float) ($taxConfig['tax_rate'] ?? 0),
            'maxDiscountPercent' => (float) ($taxConfig['max_discount_percent'] ?? 100),
            'isOwner' => $isOwner,
            'primaryBankAccountId' => $store->bankAccounts->where('is_primary', true)->first()?->id,
        ];

        return view('pos.index', compact('posProducts', 'categories', 'customers', 'activeShift', 'units', 'store', 'taxConfig', 'isOwner', 'posConfig'));
    }

    public function getProducts(Request $request)
    {
        $storeId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        $mapped = $this->loadPosProducts($storeId)->map(fn (Product $product) => $this->mapPosProduct($product))->values();

        return response()->json($mapped);
    }

    public function syncStock(Request $request)
    {
        $storeId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        $products = Product::select(['id', 'unit_id'])
            ->with([
                'productStocks' => fn ($query) => $query->select(['id', 'product_id', 'store_id', 'qty'])->where('store_id', $storeId),
                'unit:id,abbreviation',
            ])
            ->get();

        $mapped = $products->map(function (Product $product) {
            return [
                'id' => $product->id,
                'stock' => (float) $product->productStocks->sum('qty'),
                'stock_formatted' => $product->formatted_stock,
            ];
        });

        return response()->json($mapped);
    }

    private function loadPosProducts(int $storeId)
    {
        return Product::select([
                'id', 'category_id', 'unit_id', 'sku', 'barcode',
                'name', 'photo', 'sell_price', 'min_stock',
            ])
            ->with([
                'productStocks' => fn ($query) => $query->select(['id', 'product_id', 'store_id', 'qty'])->where('store_id', $storeId),
                'unit:id,abbreviation',
            ])
            ->get();
    }

    private function mapPosProduct(Product $product): array
    {
        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?? '',
            'barcode' => $product->barcode ?? '',
            'photo_url' => $product->photo_url,
            'price' => $product->sell_price ?? 0,
            'category_id' => (string) $product->category_id,
            'stock' => (float) $product->productStocks->sum('qty'),
            'stock_formatted' => $product->formatted_stock,
            'min_stock' => $product->min_stock ?? 0,
            'base_unit_name' => $product->unit ? $product->unit->abbreviation : 'Porsi',
        ];
    }
}
