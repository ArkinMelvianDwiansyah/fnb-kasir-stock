<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\ProductStock;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;
use Carbon\CarbonPeriod;

class DashboardMetricsService
{
    public function getDateRange($filter)
    {
        $now = Carbon::now();
        switch ($filter) {
            case 'this_month':
                return [
                    'start' => $now->copy()->startOfMonth(),
                    'end' => $now->copy()->endOfDay(),
                    'format' => 'd M',
                    'label' => 'Bulan Ini'
                ];
            case 'this_year':
                return [
                    'start' => $now->copy()->startOfYear(),
                    'end' => $now->copy()->endOfDay(),
                    'format' => 'M Y',
                    'label' => 'Tahun Ini'
                ];
            case '7_days':
            default:
                return [
                    'start' => $now->copy()->subDays(6)->startOfDay(),
                    'end' => $now->copy()->endOfDay(),
                    'format' => 'd M',
                    'label' => '7 Hari Terakhir'
                ];
        }
    }

    public function getPreviousDateRange($filter, Carbon $start, Carbon $end)
    {
        $diffDays = $start->diffInDays($end) + 1;
        
        switch ($filter) {
            case 'this_month':
                return [
                    'start' => $start->copy()->subMonth()->startOfMonth(),
                    'end' => $start->copy()->subMonth()->endOfMonth(),
                ];
            case 'this_year':
                return [
                    'start' => $start->copy()->subYear()->startOfYear(),
                    'end' => $start->copy()->subYear()->endOfYear(),
                ];
            case '7_days':
            default:
                return [
                    'start' => $start->copy()->subDays($diffDays)->startOfDay(),
                    'end' => $start->copy()->subDays($diffDays)->endOfDay(),
                ];
        }
    }

    private function calculatePercentageChange($old, $new)
    {
        if ($old == 0) {
            return $new > 0 ? 100 : 0;
        }
        return round((($new - $old) / $old) * 100, 1);
    }

    public function getSummary($filter)
    {
        $dates = $this->getDateRange($filter);
        $prevDates = $this->getPreviousDateRange($filter, $dates['start'], $dates['end']);

        $rev = Transaction::where('status', 'completed')->whereBetween('created_at', [$dates['start'], $dates['end']])->sum(DB::raw('subtotal - discount'));
        $prevRev = Transaction::where('status', 'completed')->whereBetween('created_at', [$prevDates['start'], $prevDates['end']])->sum(DB::raw('subtotal - discount'));
        
        $shipping = Transaction::where('status', 'completed')->whereBetween('created_at', [$dates['start'], $dates['end']])->sum('shipping_cost');
        
        $trx = Transaction::where('status', 'completed')->whereBetween('created_at', [$dates['start'], $dates['end']])->count();
        $prevTrx = Transaction::where('status', 'completed')->whereBetween('created_at', [$prevDates['start'], $prevDates['end']])->count();
        
        $items = TransactionItem::whereHas('transaction', fn($q) => $q->where('status', 'completed')->whereBetween('created_at', [$dates['start'], $dates['end']]))->sum('qty');
        $prevItems = TransactionItem::whereHas('transaction', fn($q) => $q->where('status', 'completed')->whereBetween('created_at', [$prevDates['start'], $prevDates['end']]))->sum('qty');

        $lowStock = ProductStock::whereHas('product', fn($q) => $q->whereColumn('qty', '<=', 'min_stock'))->count();
        // Fallback for safety if min_stock is not perfectly used
        if ($lowStock == 0) {
            $lowStock = ProductStock::where('qty', '<=', 10)->count();
        }

        return [
            'revenue' => $rev,
            'shipping' => $shipping,
            'revenue_change' => $this->calculatePercentageChange($prevRev, $rev),
            'transactions' => $trx,
            'transactions_change' => $this->calculatePercentageChange($prevTrx, $trx),
            'items_sold' => $items,
            'items_sold_change' => $this->calculatePercentageChange($prevItems, $items),
            'low_stock_count' => $lowStock
        ];
    }

    public function getSalesTrend($filter)
    {
        $dates = $this->getDateRange($filter);
        $prevDates = $this->getPreviousDateRange($filter, $dates['start'], $dates['end']);

        // Group by day for 7 days / this month. Group by month for this year.
        $dateFormat = $filter === 'this_year' ? '%Y-%m' : '%Y-%m-%d';
        $dateExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "strftime('{$dateFormat}', created_at)"
            : "DATE_FORMAT(created_at, '{$dateFormat}')";
        
        $currentSales = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$dates['start'], $dates['end']])
            ->selectRaw("{$dateExpr} as date, SUM(subtotal - discount) as total")
            ->groupBy('date')
            ->pluck('total', 'date')
            ->toArray();

        $prevSales = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$prevDates['start'], $prevDates['end']])
            ->selectRaw("{$dateExpr} as date, SUM(subtotal - discount) as total")
            ->groupBy('date')
            ->pluck('total', 'date')
            ->toArray();

        $labels = [];
        $currentData = [];
        $prevData = [];

        if ($filter === 'this_year') {
            for ($i = 1; $i <= 12; $i++) {
                $month = str_pad($i, 2, '0', STR_PAD_LEFT);
                $currKey = $dates['start']->format('Y') . '-' . $month;
                $prevKey = $prevDates['start']->format('Y') . '-' . $month;
                
                $labels[] = Carbon::createFromFormat('m', $month)->translatedFormat('M');
                $currentData[] = (float) ($currentSales[$currKey] ?? 0);
                $prevData[] = (float) ($prevSales[$prevKey] ?? 0);
            }
        } else {
            $period = CarbonPeriod::create($dates['start'], $dates['end']);
            $diffDays = $dates['start']->diffInDays($dates['end']);
            
            foreach ($period as $i => $date) {
                $currKey = $date->format('Y-m-d');
                $prevDate = $prevDates['start']->copy()->addDays($i);
                $prevKey = $prevDate->format('Y-m-d');

                $labels[] = $date->translatedFormat($dates['format']);
                $currentData[] = (float) ($currentSales[$currKey] ?? 0);
                $prevData[] = (float) ($prevSales[$prevKey] ?? 0);
            }
        }

        return [
            'labels' => $labels,
            'current' => $currentData,
            'previous' => $prevData
        ];
    }

    public function getTopProducts($filter, $limit = 5)
    {
        $dates = $this->getDateRange($filter);

        $rows = TransactionItem::whereHas('transaction', fn($q) => $q->where('status', 'completed')->whereBetween('created_at', [$dates['start'], $dates['end']]))
            ->join('products', 'transaction_items.product_id', '=', 'products.id')
            ->selectRaw('products.id, products.name, SUM(transaction_items.qty) as total_qty, SUM(transaction_items.subtotal) as total_revenue')
            ->groupBy('products.id', 'products.name')
            ->orderByDesc('total_revenue')
            ->limit($limit)
            ->get();

        $productModels = \App\Models\Product::whereIn('id', $rows->pluck('id'))->get()->keyBy('id');

        return $rows->map(function ($item) use ($productModels) {
            return [
                'id' => (int) $item->id,
                'name' => $item->name,
                'photo_url' => $productModels->get($item->id)?->photo_url,
                'total_qty' => (float) $item->total_qty,
                'total_revenue' => (float) $item->total_revenue,
            ];
        })->toArray();
    }

    public function getPeakHours($filter)
    {
        $dates = $this->getDateRange($filter);

        $hourExpr = DB::connection()->getDriverName() === 'sqlite'
            ? "CAST(strftime('%H', created_at) AS INTEGER)"
            : 'HOUR(created_at)';

        $hours = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$dates['start'], $dates['end']])
            ->selectRaw("{$hourExpr} as hour, COUNT(*) as total_trx")
            ->groupBy('hour')
            ->pluck('total_trx', 'hour')
            ->toArray();

        $labels = [];
        $data = [];
        for ($i = 0; $i < 24; $i++) {
            $labels[] = str_pad($i, 2, '0', STR_PAD_LEFT) . ':00';
            $data[] = (int) ($hours[$i] ?? 0);
        }

        return [
            'labels' => $labels,
            'data' => $data
        ];
    }

    public function getPaymentMethods($filter)
    {
        $dates = $this->getDateRange($filter);

        $data = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$dates['start'], $dates['end']])
            ->selectRaw('payment_method, SUM(grand_total) as total')
            ->groupBy('payment_method')
            ->pluck('total', 'payment_method')
            ->toArray();
            
        return array_map('floatval', $data);
    }

    public function getOrderTypeComposition($filter)
    {
        $dates = $this->getDateRange($filter);

        $rows = Transaction::where('status', 'completed')
            ->whereBetween('created_at', [$dates['start'], $dates['end']])
            ->selectRaw("COALESCE(order_type, 'dine_in') as type_key, COUNT(*) as total_orders, COALESCE(SUM(grand_total), 0) as total_revenue")
            ->groupBy('type_key')
            ->get()
            ->keyBy('type_key');

        $result = [];
        foreach (['dine_in', 'takeaway', 'delivery'] as $key) {
            $row = $rows->get($key);
            $result[$key] = [
                'count' => (int) ($row->total_orders ?? 0),
                'revenue' => (float) ($row->total_revenue ?? 0),
            ];
        }

        return $result;
    }
}
