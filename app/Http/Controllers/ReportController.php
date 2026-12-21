<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Http\Request;
use Carbon\Carbon;

class ReportController extends Controller
{
    public function sales(Request $request)
    {
        // Default: 7 Hari Terakhir
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : now()->subDays(6)->startOfDay();
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : now()->endOfDay();

        // Ringkasan agregat langsung di SQL tanpa memuat ribuan model ke RAM PHP
        $summary = Transaction::whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->selectRaw('COUNT(*) as total_transactions, COALESCE(SUM(grand_total), 0) as total_revenue, COALESCE(SUM(shipping_cost), 0) as total_shipping, COALESCE(SUM(subtotal - discount), 0) as total_product_revenue')
            ->first();

        $totalTransactions = (int) ($summary->total_transactions ?? 0);
        $totalRevenue = (float) ($summary->total_revenue ?? 0);
        $totalShipping = (float) ($summary->total_shipping ?? 0);
        $totalProductRevenue = (float) ($summary->total_product_revenue ?? 0);

        // Top 5 Produk Terlaris langsung via SQL GROUP BY
        $topItemRows = TransactionItem::whereHas('transaction', function ($q) use ($startDate, $endDate) {
                $q->whereBetween('created_at', [$startDate, $endDate])
                  ->where('status', 'completed');
            })
            ->leftJoin('products', 'transaction_items.product_id', '=', 'products.id')
            ->selectRaw("COALESCE(products.name, 'Produk Terhapus') as product_name, SUM(transaction_items.qty) as total_qty, SUM(transaction_items.subtotal) as total_revenue")
            ->groupBy('transaction_items.product_id', 'products.name')
            ->orderByDesc('total_qty')
            ->limit(5)
            ->get();

        $topProducts = [];
        foreach ($topItemRows as $row) {
            $name = $row->product_name;
            if (!isset($topProducts[$name])) {
                $topProducts[$name] = ['qty' => 0, 'revenue' => 0];
            }
            $topProducts[$name]['qty'] += (float) $row->total_qty;
            $topProducts[$name]['revenue'] += (float) $row->total_revenue;
        }

        // Pagination untuk tabel Daftar Transaksi (dibatasi maksimal 250 baris bila memilih "all")
        $pagination = $this->resolvePerPageLimit(
            $request,
            $totalTransactions,
            ['10', '20', '30', '40', '50', 'all']
        );
        $perPage = $pagination['perPage'];
        $isPerPageCapped = $pagination['isCapped'];

        $transactions = Transaction::with(['customer', 'storeBankAccount'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->paginate($pagination['limit'])
            ->withQueryString();

        return view('reports.sales', compact(
            'transactions', 
            'startDate', 
            'endDate', 
            'totalRevenue', 
            'totalShipping',
            'totalProductRevenue',
            'totalTransactions',
            'topProducts',
            'perPage',
            'isPerPageCapped'
        ));
    }

    public function export(Request $request)
    {
        // Default: 7 Hari Terakhir
        $startDate = $request->input('start_date') ? Carbon::parse($request->input('start_date'))->startOfDay() : now()->subDays(6)->startOfDay();
        $endDate = $request->input('end_date') ? Carbon::parse($request->input('end_date'))->endOfDay() : now()->endOfDay();

        // Query Transaksi pada rentang tanggal
        $transactions = Transaction::with(['customer', 'user', 'storeBankAccount'])
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where('status', 'completed')
            ->orderBy('created_at', 'desc')
            ->get();

        $filename = "laporan_penjualan_" . $startDate->format('Ymd') . "_sd_" . $endDate->format('Ymd') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['ID Transaksi', 'Tanggal', 'Kasir', 'Pelanggan', 'Metode Bayar', 'Subtotal', 'Diskon', 'Packaging / Delivery', 'Total (Revenue)'];

        $callback = function() use($transactions, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($transactions as $trx) {
                fputcsv($file, [
                    $trx->receipt_number,
                    $trx->created_at->format('Y-m-d H:i:s'),
                    $trx->user->name ?? 'Kasir',
                    $trx->customer->name ?? '-',
                    $trx->payment_method === 'transfer' && $trx->storeBankAccount ? 'TRANSFER (' . $trx->storeBankAccount->bank_name . ')' : strtoupper($trx->payment_method),
                    $trx->subtotal,
                    $trx->discount,
                    $trx->shipping_cost,
                    $trx->grand_total
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
