<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

$service = new App\Services\DashboardMetricsService();
$data = [
    'top_products' => $service->getTopProducts('7_days'),
    'trend' => $service->getSalesTrend('7_days'),
    'peak_hours' => $service->getPeakHours('7_days'),
    'payment_methods' => $service->getPaymentMethods('7_days'),
    'wholesale_retail' => $service->getWholesaleRetailRatio('7_days'),
];
file_put_contents('test_json.txt', json_encode($data, JSON_PRETTY_PRINT));
echo "Done";
