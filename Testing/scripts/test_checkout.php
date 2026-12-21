<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = app(App\Services\TransactionService::class);
$product = App\Models\Product::latest('id')->first();
$user = App\Models\User::first();

$payload = [
    'idempotency_key' => 'test-checkout-script-' . time(),
    'user_id' => $user->id,
    'store_id' => 1,
    'shift_id' => \App\Models\Shift::firstOrCreate(['user_id' => $user->id, 'store_id' => 1, 'started_at' => now(), 'opening_balance' => 0])->id,
    'customer_id' => null,
    'payment_method' => 'cash',
    'discount' => 0,
    'shipping_cost' => 0,
    'items' => [
        [
            'product_id' => $product->id,
            'qty' => 1,
            'buy_price' => 1000,
            'sell_price' => 2000,
        ]
    ]
];

try {
    $tx = $service->processCheckout($payload);
    echo "SUCCESS: Transaction ID " . $tx->id . "\n";
    echo "Stock after: " . \Illuminate\Support\Facades\DB::table('product_stock')->where('product_id', $product->id)->value('qty') . "\n";
} catch (\Exception $e) {
    echo "ERROR: " . $e->getMessage() . "\n";
}
