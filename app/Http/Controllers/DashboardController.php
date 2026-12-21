<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\DashboardMetricsService;
use App\Models\Transaction;

class DashboardController extends Controller
{
    protected $metricsService;

    public function __construct(DashboardMetricsService $metricsService)
    {
        $this->metricsService = $metricsService;
    }

    public function index(Request $request)
    {
        $recentTransactions = Transaction::with('user')
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->take(5)
            ->get();
            
        return view('dashboard', compact('recentTransactions'));
    }

    public function chartData(Request $request)
    {
        $filter = $request->query('filter', '7_days');
        
        $summary = $this->metricsService->getSummary($filter);
        $trend = $this->metricsService->getSalesTrend($filter);
        $topProducts = $this->metricsService->getTopProducts($filter);
        $peakHours = $this->metricsService->getPeakHours($filter);
        $paymentMethods = $this->metricsService->getPaymentMethods($filter);
        $orderTypes = $this->metricsService->getOrderTypeComposition($filter);

        return response()->json([
            'summary' => $summary,
            'trend' => $trend,
            'top_products' => $topProducts,
            'peak_hours' => $peakHours,
            'payment_methods' => $paymentMethods,
            'order_types' => $orderTypes,
            'label' => $this->metricsService->getDateRange($filter)['label']
        ]);
    }
}
