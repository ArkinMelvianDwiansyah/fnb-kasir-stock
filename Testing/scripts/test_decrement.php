<?php
require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$id = App\Models\Product::latest('id')->first()->id;
$updated = \Illuminate\Support\Facades\DB::table('product_stock')
    ->where('product_id', $id)
    ->where('qty', '>=', 100)
    ->decrement('qty', 100);
echo 'Updated: ' . $updated;
