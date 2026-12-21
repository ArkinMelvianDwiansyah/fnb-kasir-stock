<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Product;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class OwnerDisplayController extends Controller
{
    public function index()
    {
        $todayStart = Carbon::today()->startOfDay();
        $todayEnd = Carbon::today()->endOfDay();
        $yesterdayStart = Carbon::yesterday()->startOfDay();
        $yesterdayEnd = Carbon::yesterday()->endOfDay();
        $weekStart = Carbon::today()->subDays(6)->startOfDay();

        // Agregasi hari ini (1 query memakai composite index status + created_at)
        $todaySummary = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$todayStart, $todayEnd])
            ->selectRaw('COUNT(*) as total_transactions, COALESCE(SUM(subtotal - discount), 0) as product_revenue, COALESCE(SUM(shipping_cost), 0) as shipping_revenue')
            ->first();

        $todayRevenue = (float) ($todaySummary->product_revenue ?? 0);
        $todayShipping = (float) ($todaySummary->shipping_revenue ?? 0);
        $totalTransactions = (int) ($todaySummary->total_transactions ?? 0);

        // Pemasukan kemarin (hanya dari produk)
        $yesterdayRevenue = (float) Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$yesterdayStart, $yesterdayEnd])
            ->sum(DB::raw('subtotal - discount'));

        // Persentase kenaikan/penurunan
        $revenueChange = 0;
        if ($yesterdayRevenue > 0) {
            $revenueChange = (($todayRevenue - $yesterdayRevenue) / $yesterdayRevenue) * 100;
        } elseif ($todayRevenue > 0) {
            $revenueChange = 100;
        }

        // Tren 7 Hari Terakhir (1 query GROUP BY tanggal, kompatibel MySQL & SQLite)
        $dateExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('%Y-%m-%d', created_at)"
            : 'DATE(created_at)';

        $dailyTotals = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$weekStart, $todayEnd])
            ->selectRaw("{$dateExpr} as tx_date, COALESCE(SUM(subtotal - discount), 0) as total")
            ->groupBy('tx_date')
            ->pluck('total', 'tx_date');

        $trendData = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $trendData[] = [
                'day' => $date->format('D'),
                'revenue' => (float) ($dailyTotals[$date->format('Y-m-d')] ?? 0),
            ];
        }
        $maxTrend = max(array_column($trendData, 'revenue'));
        $maxTrend = $maxTrend > 0 ? $maxTrend : 1;

        // Barang Terjual Hari Ini
        $itemsSold = \App\Models\TransactionItem::whereHas('transaction', function ($q) use ($todayStart, $todayEnd) {
            $q->where('status', 'completed')->whereBetween('created_at', [$todayStart, $todayEnd]);
        })->sum('qty');

        // Data Stok Produk (eager-load category untuk cegah N+1 di modal TV display)
        $products = Product::select([
                'id', 'category_id', 'unit_id', 'alt_unit_id', 'name',
                'min_stock', 'is_multi_unit', 'conversion_rate',
            ])
            ->with(['category:id,name', 'unit:id,abbreviation', 'altUnit:id,name'])
            ->withSum('productStocks as total_stock', 'qty')
            ->orderBy('name')
            ->get();

        $lowStockCount = 0;

        // Map status dan warna
        $products->map(function ($product) use (&$lowStockCount) {
            $stock = $product->total_stock ?? 0;
            $minStock = $product->min_stock ?? 10;

            if ($stock == 0) {
                $product->stock_status = 'HABIS';
                $product->color_class = 'bg-red-50 border-red-500 text-red-700 animate-pulse';
                $product->indicator = 'bg-red-500 animate-ping';
                $lowStockCount++;
            } elseif ($stock <= $minStock) {
                $product->stock_status = 'MENIPIS';
                $product->color_class = 'bg-yellow-50 border-yellow-500 text-yellow-700';
                $product->indicator = 'bg-yellow-500';
                $lowStockCount++;
            } else {
                $product->stock_status = 'AMAN';
                $product->color_class = 'bg-emerald-50 border-emerald-500 text-emerald-700';
                $product->indicator = 'bg-emerald-500';
            }

            return $product;
        });

        // Transaksi Terbaru (hanya butuh jumlah item tanpa load relasi items->product penuh)
        $recentTransactions = Transaction::with(['user:id,name'])
            ->withCount('items')
            ->where('status', 'completed')
            ->latest()
            ->take(10)
            ->get();

        return view('owner-display.index', compact(
            'todayRevenue', 'todayShipping', 'yesterdayRevenue', 'revenueChange', 'trendData', 'maxTrend',
            'totalTransactions', 'itemsSold', 'lowStockCount', 'products', 'recentTransactions'
        ));
    }
}
