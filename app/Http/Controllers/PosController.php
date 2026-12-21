<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DiningTable;
use App\Models\OpenBill;
use App\Models\Product;
use App\Models\Shift;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index(Request $request)
    {
        // 1. Ambil data shift aktif milik user ini
        $activeShift = Shift::where('user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->first();

        // Jika belum ada shift, buatkan shift otomatis agar UI bisa terbuka
        if (! $activeShift) {
            $activeShift = Shift::create([
                'user_id' => $request->user()->id,
                'store_id' => $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1),
                'opening_balance' => 0,
                'started_at' => now(),
            ]);
        }

        // 2. Ambil data produk beserta stok, kategori, dan grup varian/topping
        $storeId = (int) ($request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1));
        $posProducts = $this->loadPosProducts($storeId)->map(fn (Product $product) => $this->mapPosProduct($product))->values();

        $categories = Category::whereHas('products')->orderBy('name')->get();
        $customers = Customer::where('is_active', true)->orderBy('name')->get();
        $units = \App\Models\Unit::orderBy('name')->get();
        $store = \App\Models\Store::with('bankAccounts')->first() ?? new \App\Models\Store();
        $taxConfig = \App\Services\AppSettingService::getTaxDiscountConfig();
        $isOwner = (bool) $request->user()?->hasRole('Owner');

        // 3. Ambil Denah Meja aktif & Open Bills aktif untuk outlet ini
        $tableController = app(DiningTableController::class);
        $diningTables = DiningTable::where('store_id', $storeId)
            ->where('is_active', true)
            ->with(['activeOpenBill.items'])
            ->orderBy('zone')
            ->orderBy('sort_order')
            ->orderBy('code')
            ->get()
            ->map(fn (DiningTable $table) => $tableController->formatTable($table))
            ->values();

        $openBillController = app(OpenBillController::class);
        $openBills = OpenBill::where('store_id', $storeId)
            ->where('status', 'open')
            ->with(['items.product.unit', 'items.product.productStocks' => fn ($q) => $q->where('store_id', $storeId), 'diningTable', 'user'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (OpenBill $bill) => $openBillController->formatOpenBill($bill))
            ->values();

        $posConfig = [
            'allProducts' => $posProducts,
            'diningTables' => $diningTables,
            'openBills' => $openBills,
            'initialTableId' => $request->filled('table_id') ? (int) $request->query('table_id') : null,
            'initialBillId' => $request->filled('bill_id') ? (int) $request->query('bill_id') : null,
            'routes' => [
                'products' => route('api.pos.products'),
                'stockSync' => route('api.pos.stock-sync'),
                'checkout' => route('checkout'),
                'openBills' => route('api.pos.open-bills.index'),
                'openBillsStore' => route('api.pos.open-bills.store'),
                'diningTables' => route('api.pos.tables.index'),
                'tablesPage' => route('tables.index'),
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
        $storeId = (int) ($request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1));
        $mapped = $this->loadPosProducts($storeId)->map(fn (Product $product) => $this->mapPosProduct($product))->values();

        return response()->json($mapped);
    }

    public function syncStock(Request $request)
    {
        $storeId = (int) ($request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1));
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
                'modifierGroups.activeOptions',
            ])
            ->get();
    }

    private function mapPosProduct(Product $product): array
    {
        $modifierGroups = $product->modifierGroups->map(function ($group) {
            return [
                'id' => $group->id,
                'name' => $group->name,
                'selection_type' => $group->selection_type,
                'is_required' => (bool) $group->is_required,
                'options' => $group->activeOptions->map(fn ($opt) => [
                    'id' => $opt->id,
                    'name' => $opt->name,
                    'price_delta' => (float) $opt->price_delta,
                ])->values()->all(),
            ];
        })->filter(fn ($g) => count($g['options']) > 0)->values()->all();

        return [
            'id' => $product->id,
            'name' => $product->name,
            'sku' => $product->sku ?? '',
            'barcode' => $product->barcode ?? '',
            'photo_url' => $product->photo_url,
            'price' => (float) ($product->sell_price ?? 0),
            'category_id' => (string) $product->category_id,
            'stock' => (float) $product->productStocks->sum('qty'),
            'stock_formatted' => $product->formatted_stock,
            'min_stock' => $product->min_stock ?? 0,
            'base_unit_name' => $product->unit ? $product->unit->abbreviation : 'Porsi',
            'modifier_groups' => $modifierGroups,
        ];
    }
}
