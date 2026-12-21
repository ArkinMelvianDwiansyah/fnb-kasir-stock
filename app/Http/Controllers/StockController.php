<?php

namespace App\Http\Controllers;

use App\Models\ProductStock;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $request)
    {
        $query = ProductStock::whereHas('product')->with(['product.category', 'product.unit', 'product.altUnit', 'store']);

        if ($request->filled('search')) {
            $search = $request->search;
            $query->whereHas('product', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', '%' . $search . '%')
                        ->orWhere('sku', $search)
                        ->orWhere('barcode', $search);
                });
            });
        }

        if ($request->has('status') && $request->status != '') {
            if ($request->status == 'habis') {
                $query->where('qty', '<=', 0);
            } elseif ($request->status == 'menipis') {
                $query->where('qty', '>', 0)
                      ->whereHas('product', function($q) {
                          $q->whereColumn('product_stock.qty', '<=', 'products.min_stock');
                      });
            } elseif ($request->status == 'aman') {
                $query->where('qty', '>', 0)
                      ->whereHas('product', function($q) {
                          $q->whereColumn('product_stock.qty', '>', 'products.min_stock');
                      });
            }
        }

        $pagination = $this->resolvePerPageLimit($request, fn () => (clone $query)->count());

        $stocks = $query->paginate($pagination['limit'])->withQueryString();
        $isPerPageCapped = $pagination['isCapped'];

        return view('stock.index', compact('stocks', 'isPerPageCapped'));
    }

    public function adjust(Request $request)
    {
        $validated = $request->validate([
            'stock_id' => 'required|exists:product_stock,id',
            'type' => 'required|in:add,subtract,none',
            'amount' => 'nullable|integer|min:1',
            'adjustment_unit' => 'nullable|in:base,alt',
            'min_stock' => 'required|integer|min:0',
            'notes' => 'nullable|string|max:255'
        ]);

        $stock = ProductStock::with('product')->findOrFail($validated['stock_id']);
        
        $amountToAdjust = $validated['amount'] ?? 0;
        
        // Konversi jika admin menyesuaikan stok dalam satuan Grosir (alt)
        if (!empty($amountToAdjust) && ($validated['adjustment_unit'] ?? 'base') === 'alt') {
            if ($stock->product && $stock->product->is_multi_unit && $stock->product->conversion_rate > 0) {
                $amountToAdjust = $amountToAdjust * $stock->product->conversion_rate;
            }
        }
        
        if (in_array($validated['type'], ['add', 'subtract', 'none'])) {
            try {
                DB::transaction(function () use ($stock, $amountToAdjust, $validated) {
                    // 1. Update parameter stok minimum (Sekarang di dalam Transaction)
                    if ($stock->product) {
                        $stock->product->min_stock = $validated['min_stock'];
                        $stock->product->save();
                    }

                    // Jika type 'none' (hanya update parameter), abaikan logika adjustment
                    if ($validated['type'] === 'none' || empty($amountToAdjust)) {
                        return;
                    }

                    $userId = auth()->id(); // Fallback dihapus agar error (fail loud) jika ada bug session middleware
                    
                    // 2. Create Adjustment Record
                    $adjustment = \App\Models\StockAdjustment::create([
                        'store_id' => $stock->store_id,
                        'product_id' => $stock->product_id,
                        'user_id' => $userId,
                        'type' => $validated['type'] == 'add' ? 'in' : 'out',
                        'qty' => $amountToAdjust,
                        'reason' => $validated['notes'] ?? 'Manual Adjustment',
                    ]);

                    // 3. Atomic Update
                    if ($validated['type'] == 'add') {
                        DB::table('product_stock')
                            ->where('id', $stock->id)
                            ->increment('qty', $amountToAdjust);
                    } else {
                        $updated = DB::table('product_stock')
                            ->where('id', $stock->id)
                            ->where('qty', '>=', $amountToAdjust)
                            ->decrement('qty', $amountToAdjust);

                        if (!$updated) {
                            throw new \Exception('Stok tidak cukup untuk dikurangi.');
                        }
                    }

                    // 4. Get Exact Balance after adjustment
                    $currentStock = DB::table('product_stock')->where('id', $stock->id)->value('qty');

                    // 5. Create Ledger Movement
                    \App\Models\StockMovement::create([
                        'store_id' => $stock->store_id,
                        'product_id' => $stock->product_id,
                        'movement_type' => $validated['type'] == 'add' ? 'in' : 'out',
                        'qty' => $amountToAdjust,
                        'balance_after' => $currentStock,
                        'reference_type' => \App\Models\StockAdjustment::class,
                        'reference_id' => $adjustment->id,
                    ]);

                    // 6. Update timestamp so it reflects in the main table
                    $stock->touch();
                    if ($stock->product) {
                        $stock->product->touch();
                    }
                });

                \App\Services\ActivityLogger::log(
                    'stock.adjust',
                    "Penyesuaian stok {$stock->product?->name} ({$validated['type']} {$amountToAdjust})",
                    $stock->product ?? $stock,
                    ['min_stock' => $stock->product?->getOriginal('min_stock')],
                    [
                        'type' => $validated['type'],
                        'amount_base' => $amountToAdjust,
                        'min_stock' => $validated['min_stock'],
                        'reason' => $validated['notes'] ?? 'Manual Adjustment',
                    ]
                );
            } catch (\Exception $e) {
                \Illuminate\Support\Facades\Log::error('Stock Adjustment Error: ' . $e->getMessage() . ' - Trace: ' . $e->getTraceAsString());
                
                // Sanitasi pesan error ke client
                $isExpectedError = str_contains($e->getMessage(), 'Stok tidak cukup untuk dikurangi');
                $message = $isExpectedError ? $e->getMessage() : 'Terjadi kesalahan sistem saat menyimpan data stok. Silakan coba lagi.';

                return back()->with('error', $message);
            }
        }

        return back()->with('success', 'Stok dan Parameter berhasil diperbarui.');
    }

    public function history(ProductStock $stock)
    {
        // Authorization: Pastikan stok milik toko user yang login (fallback ke 1 jika null)
        $storeId = auth()->user()->store_id ?? 1;
        if ($stock->store_id !== $storeId) {
            abort(403, 'Unauthorized access to stock history.');
        }

        $stock->loadMissing(['product.unit', 'product.altUnit']);
        $product = $stock->product;

        // Gabungkan seluruh pergerakan stok: Penyesuaian Manual, Penjualan POS, & Stock Opname
        $movements = \App\Models\StockMovement::where('product_id', $stock->product_id)
            ->where('store_id', $stock->store_id)
            ->latest('id')
            ->take(50)
            ->get();

        $adjIds = $movements->where('reference_type', \App\Models\StockAdjustment::class)->pluck('reference_id')->filter();
        $txItemIds = $movements->where('reference_type', \App\Models\TransactionItem::class)->pluck('reference_id')->filter();
        $opnameItemIds = $movements->where('reference_type', \App\Models\StockOpnameItem::class)->pluck('reference_id')->filter();

        $adjustments = $adjIds->isNotEmpty()
            ? \App\Models\StockAdjustment::with('user:id,name')->whereIn('id', $adjIds)->get()->keyBy('id')
            : collect();
        $txItems = $txItemIds->isNotEmpty()
            ? \App\Models\TransactionItem::with(['transaction.user:id,name'])->whereIn('id', $txItemIds)->get()->keyBy('id')
            : collect();
        $opnameItems = $opnameItemIds->isNotEmpty()
            ? \App\Models\StockOpnameItem::with(['opname.user:id,name'])->whereIn('id', $opnameItemIds)->get()->keyBy('id')
            : collect();

        $history = $movements->map(function ($move) use ($product, $adjustments, $txItems, $opnameItems) {
            $qty = (float) $move->qty;
            $formattedQty = $product
                ? $product->formatQty($qty, false)
                : (rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.') . ' Pcs');
            $formattedBalance = $product
                ? $product->formatQty((float) $move->balance_after, true)
                : rtrim(rtrim(number_format((float) $move->balance_after, 3, '.', ''), '0'), '.');

            $type = 'manual';
            $sourceLabel = 'Penyesuaian';
            $reason = 'Penyesuaian Manual';
            $userName = 'Sistem';

            if ($move->reference_type === \App\Models\StockAdjustment::class) {
                $adj = $adjustments->get($move->reference_id);
                $reason = $adj?->reason ?: 'Penyesuaian Manual';
                $userName = $adj?->user?->name ?? 'Sistem';
            } elseif ($move->reference_type === \App\Models\TransactionItem::class) {
                $type = 'sale';
                $sourceLabel = 'Penjualan POS';
                $txItem = $txItems->get($move->reference_id);
                $tx = $txItem?->transaction;
                $reason = $tx ? "Penjualan Struk #{$tx->receipt_number}" : 'Penjualan POS';
                $userName = $tx?->user?->name ?? 'Kasir';
            } elseif ($move->reference_type === \App\Models\StockOpnameItem::class) {
                $type = 'opname';
                $sourceLabel = 'Stock Opname';
                $opItem = $opnameItems->get($move->reference_id);
                $op = $opItem?->opname;
                $reason = $op ? "Stock Opname #{$op->opname_number}" : 'Stock Opname';
                $userName = $op?->user?->name ?? 'Admin';
            }

            return [
                'type' => $type,
                'source_label' => $sourceLabel,
                'change' => $move->movement_type === 'in' ? "+{$formattedQty}" : "-{$formattedQty}",
                'balance_after' => $formattedBalance,
                'reason' => $reason,
                'user' => $userName,
                'date_label' => $move->created_at->isToday() ? 'Hari ini' : ($move->created_at->isYesterday() ? 'Kemarin' : $move->created_at->format('d M Y')),
                'time_label' => $move->created_at->format('H:i'),
                'timestamp' => $move->created_at->format('d M Y, H:i'),
            ];
        });

        return response()->json($history);
    }
}
