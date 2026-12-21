<?php
require __DIR__ . "/../../vendor/autoload.php";
$app = require_once __DIR__ . "/../../bootstrap/app.php";
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

try {
    echo "1. User: " . \App\Models\User::count() . " records.\n";
    echo "2. Store: " . \App\Models\Store::count() . " records.\n";
    echo "3. Category: " . \App\Models\Category::count() . " records.\n";
    echo "4. Unit: " . \App\Models\Unit::count() . " records.\n";
    echo "5. Customer: " . \App\Models\Customer::count() . " records.\n";
    echo "6. Product: " . \App\Models\Product::count() . " records.\n";
    if(\App\Models\Product::count() > 0) {
        $p = \App\Models\Product::with(["category", "unit"])->first();
        echo "Product 1 Category: " . ($p->category->name ?? "N/A") . ".\n";
    }
    echo "7. ProductStock: " . \App\Models\ProductStock::count() . " records.\n";
    if(\App\Models\ProductStock::count() > 0) {
        $ps = \App\Models\ProductStock::with(["product", "store"])->first();
        echo "ProductStock 1 Product: " . ($ps->product->name ?? "N/A") . ".\n";
    }
    echo "8. Transaction: " . \App\Models\Transaction::count() . " records.\n";
    echo "9. TransactionItem: " . \App\Models\TransactionItem::count() . " records.\n";
    echo "10. Setting: " . \App\Models\Setting::count() . " records.\n";
    echo "ALL TESTS PASSED.\n";
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
