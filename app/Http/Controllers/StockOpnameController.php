<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\StockAdjustment;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\StockOpnameItem;
use App\Models\Store;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockOpnameController extends Controller
{
    public function index(Request $request)
    {
        $storeId = $request->user()->store_id ?? (Store::first()->id ?? 1);

        $query = StockOpname::with(['user:id,name'])
            ->withCount('items')
            ->where('store_id', $storeId)
            ->orderByDesc('id');

        $pagination = $this->resolvePerPageLimit($request, fn () => (clone $query)->count());
        $opnames = $query->paginate($pagination['limit'])->withQueryString();
        $categories = Category::orderBy('name')->get();

        return view('stock-opname.index', compact('opnames', 'categories'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'category_id' => 'nullable|exists:categories,id',
            'notes' => 'nullable|string|max:500',
        ]);

        $storeId = $request->user()->store_id ?? (Store::first()->id ?? 1);

        $productsQuery = Product::select(['id'])->orderBy('name');
        if (!empty($validated['category_id'])) {
            $productsQuery->where('category_id', $validated['category_id']);
        }
        $productIds = $productsQuery->pluck('id');

        if ($productIds->isEmpty()) {
            return back()->with('error', 'Tidak ada produk pada filter tersebut untuk dilakukan opname.');
        }

        $opname = DB::transaction(function () use ($request, $storeId, $productIds, $validated) {
            $prefix = 'OPN-' . date('ymd') . '-';
            $last = StockOpname::where('opname_number', 'like', $prefix . '%')->orderByDesc('id')->first();
            $nextSeq = $last ? ((int) substr($last->opname_number, strrpos($last->opname_number, '-') + 1) + 1) : 1;
            $opnameNumber = $prefix . str_pad((string) $nextSeq, 3, '0', STR_PAD_LEFT);

            $opname = StockOpname::create([
                'store_id' => $storeId,
                'user_id' => $request->user()->id,
                'opname_number' => $opnameNumber,
                'status' => 'draft',
                'notes' => $validated['notes'] ?? null,
            ]);

            $stocks = ProductStock::where('store_id', $storeId)
                ->whereIn('product_id', $productIds)
                ->pluck('qty', 'product_id');

            $now = now();
            $rows = [];
            foreach ($productIds as $pid) {
                $qty = (float) ($stocks[$pid] ?? 0);
                $rows[] = [
                    'opname_id' => $opname->id,
                    'product_id' => $pid,
                    'system_qty' => $qty,
                    'physical_qty' => $qty,
                    'difference' => 0,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 250) as $chunk) {
                StockOpnameItem::insert($chunk);
            }

            return $opname;
        });

        ActivityLogger::log(
            'stock_opname.create',
            "Membuat sesi Stock Opname {$opname->opname_number} (" . $productIds->count() . " item)",
            $opname,
            null,
            ['opname_number' => $opname->opname_number, 'items_count' => $productIds->count()]
        );

        return redirect()->route('stock-opname.show', $opname)
            ->with('success', "Sesi Stock Opname {$opname->opname_number} siap diisi.");
    }

    public function show(Request $request, StockOpname $stockOpname)
    {
        $storeId = $request->user()->store_id ?? (Store::first()->id ?? 1);
        if ((int) $stockOpname->store_id !== (int) $storeId) {
            abort(403, 'Akses opname toko lain ditolak.');
        }

        $stockOpname->load(['user:id,name', 'store:id,name']);

        $allItemsCount = $stockOpname->items()->count();
        $diffItemsCount = $stockOpname->items()->where('difference', '!=', 0)->count();

        $search = trim((string) $request->input('search', ''));
        $onlyDiff = $request->boolean('only_diff');

        $itemsQuery = $stockOpname->items()
            ->with(['product:id,name,sku,unit_id,category_id', 'product.unit:id,abbreviation', 'product.category:id,name']);

        if ($search !== '') {
            $itemsQuery->whereHas('product', function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('sku', $search);
                });
            });
        }

        if ($onlyDiff) {
            $itemsQuery->where('difference', '!=', 0);
        }

        $items = $itemsQuery->orderBy('id')->get();

        return view('stock-opname.show', compact('stockOpname', 'items', 'allItemsCount', 'diffItemsCount', 'search', 'onlyDiff'));
    }

    public function update(Request $request, StockOpname $stockOpname)
    {
        $storeId = $request->user()->store_id ?? (Store::first()->id ?? 1);
        if ((int) $stockOpname->store_id !== (int) $storeId) {
            abort(403);
        }
        if ($stockOpname->status !== 'draft') {
            return back()->with('error', 'Stock Opname yang sudah selesai tidak dapat diubah.');
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
            'items' => 'nullable|array',
            'items.*' => 'required|numeric|min:0',
        ]);

        DB::transaction(function () use ($stockOpname, $validated) {
            if (array_key_exists('notes', $validated)) {
                $stockOpname->notes = $validated['notes'];
                $stockOpname->save();
            }

            $submitted = $validated['items'] ?? [];
            if (!empty($submitted)) {
                $existingItems = StockOpnameItem::where('opname_id', $stockOpname->id)
                    ->whereIn('id', array_keys($submitted))
                    ->get();

                foreach ($existingItems as $item) {
                    $physical = round((float) $submitted[$item->id], 3);
                    $item->physical_qty = $physical;
                    $item->difference = round($physical - (float) $item->system_qty, 3);
                    $item->save();
                }
            }
        });

        return back()->with('success', 'Draft Stock Opname berhasil disimpan.');
    }

    public function finalize(Request $request, StockOpname $stockOpname)
    {
        $storeId = $request->user()->store_id ?? (Store::first()->id ?? 1);
        if ((int) $stockOpname->store_id !== (int) $storeId) {
            abort(403);
        }

        $validated = $request->validate([
            'notes' => 'nullable|string|max:500',
            'items' => 'nullable|array',
            'items.*' => 'required|numeric|min:0',
        ]);

        $adjustedCount = 0;

        try {
            DB::transaction(function () use ($request, $stockOpname, $storeId, $validated, &$adjustedCount) {
                $lockedOpname = StockOpname::where('id', $stockOpname->id)->lockForUpdate()->firstOrFail();

                if ($lockedOpname->status !== 'draft') {
                    throw new \RuntimeException('Stock Opname ini sudah diselesaikan sebelumnya.');
                }

                if (array_key_exists('notes', $validated)) {
                    $lockedOpname->notes = $validated['notes'];
                }

                // Simpan input terakhir yang dikirim bersama tombol Selesaikan
                $submitted = $validated['items'] ?? [];
                if (!empty($submitted)) {
                    $draftItems = StockOpnameItem::where('opname_id', $lockedOpname->id)
                        ->whereIn('id', array_keys($submitted))
                        ->get();
                    foreach ($draftItems as $item) {
                        $item->physical_qty = round((float) $submitted[$item->id], 3);
                        $item->difference = round((float) $item->physical_qty - (float) $item->system_qty, 3);
                        $item->save();
                    }
                }

                $opnameItems = StockOpnameItem::where('opname_id', $lockedOpname->id)->get();

                foreach ($opnameItems as $item) {
                    $stock = ProductStock::where('product_id', $item->product_id)
                        ->where('store_id', $storeId)
                        ->lockForUpdate()
                        ->first();

                    if (!$stock) {
                        $stock = ProductStock::create([
                            'product_id' => $item->product_id,
                            'store_id' => $storeId,
                            'qty' => 0,
                        ]);
                    }

                    $liveSystem = (float) $stock->qty;
                    $physical = round((float) $item->physical_qty, 3);
                    $delta = round($physical - $liveSystem, 3);

                    $item->system_qty = $liveSystem;
                    $item->difference = $delta;
                    $item->save();

                    if (abs($delta) < 0.0001) {
                        continue;
                    }

                    $adjustedCount++;
                    $stock->qty = $physical;
                    $stock->save();

                    $moveType = $delta > 0 ? 'in' : 'out';
                    $absQty = abs($delta);

                    StockAdjustment::create([
                        'store_id' => $storeId,
                        'product_id' => $item->product_id,
                        'user_id' => $request->user()->id,
                        'type' => $moveType,
                        'qty' => $absQty,
                        'reason' => "Stock Opname #{$lockedOpname->opname_number}",
                    ]);

                    StockMovement::create([
                        'store_id' => $storeId,
                        'product_id' => $item->product_id,
                        'movement_type' => $moveType,
                        'qty' => $absQty,
                        'balance_after' => $stock->qty,
                        'reference_type' => StockOpnameItem::class,
                        'reference_id' => $item->id,
                    ]);
                }

                $lockedOpname->status = 'completed';
                $lockedOpname->completed_at = now();
                $lockedOpname->save();
            });
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        ActivityLogger::log(
            'stock_opname.finalize',
            "Menyelesaikan Stock Opname {$stockOpname->opname_number} ({$adjustedCount} produk berubah)",
            $stockOpname,
            ['status' => 'draft'],
            ['status' => 'completed', 'adjusted_items' => $adjustedCount]
        );

        return redirect()->route('stock-opname.show', $stockOpname)
            ->with('success', "Stock Opname selesai! {$adjustedCount} produk disesuaikan ke stok fisik.");
    }

    public function destroy(Request $request, StockOpname $stockOpname)
    {
        $storeId = $request->user()->store_id ?? (Store::first()->id ?? 1);
        if ((int) $stockOpname->store_id !== (int) $storeId) {
            abort(403);
        }
        if ($stockOpname->status !== 'draft') {
            return back()->with('error', 'Stock Opname yang sudah selesai tidak dapat dihapus.');
        }

        $number = $stockOpname->opname_number;
        $stockOpname->delete();

        ActivityLogger::log('stock_opname.delete', "Menghapus draft Stock Opname {$number}");

        return redirect()->route('stock-opname.index')->with('success', "Draft {$number} berhasil dihapus.");
    }
}
