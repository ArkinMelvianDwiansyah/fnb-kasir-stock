<?php

namespace App\Http\Controllers;

use App\Models\DiningTable;
use App\Models\OpenBill;
use App\Models\OpenBillItem;
use App\Models\Product;
use App\Models\Shift;
use App\Models\Store;
use App\Services\ActivityLogger;
use App\Services\AppSettingService;
use App\Services\KitchenTicketService;
use App\Services\ModifierPricingService;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class OpenBillController extends Controller
{
    public function __construct(
        protected ModifierPricingService $modifierPricingService,
        protected KitchenTicketService $kitchenTicketService
    ) {
    }

    public function index(Request $request)
    {
        $storeId = $this->resolveStoreId($request);

        $bills = OpenBill::where('store_id', $storeId)
            ->where('status', 'open')
            ->with(['items.product.unit', 'items.product.productStocks' => fn ($q) => $q->where('store_id', $storeId), 'diningTable', 'user'])
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (OpenBill $bill) => $this->formatOpenBill($bill))
            ->values();

        return response()->json([
            'success' => true,
            'data' => $bills,
        ]);
    }

    public function show(Request $request, OpenBill $openBill)
    {
        $this->authorizeStore($request, $openBill);
        $storeId = $openBill->store_id;

        $openBill->load([
            'items.product.unit',
            'items.product.productStocks' => fn ($q) => $q->where('store_id', $storeId),
            'diningTable',
            'user',
        ]);

        return response()->json([
            'success' => true,
            'data' => $this->formatOpenBill($openBill),
        ]);
    }

    public function store(Request $request)
    {
        $storeId = $this->resolveStoreId($request);

        $validated = $request->validate([
            'open_bill_id' => 'nullable|integer',
            'order_type' => 'nullable|string|in:dine_in,takeaway,delivery',
            'dining_table_id' => [
                'nullable',
                Rule::exists('dining_tables', 'id')->where('store_id', $storeId)->where('is_active', true),
            ],
            'table_number' => 'nullable|string|max:30',
            'guest_name' => 'nullable|string|max:100',
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'discount' => 'nullable|numeric|min:0',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.modifier_option_ids' => 'nullable|array',
            'items.*.modifier_option_ids.*' => 'integer',
            'items.*.notes' => 'nullable|string|max:255',
        ]);

        $shift = Shift::where('user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->first();

        if (! $shift) {
            $shift = Shift::create([
                'user_id' => $request->user()->id,
                'store_id' => $storeId,
                'started_at' => now(),
                'opening_balance' => 0,
            ]);
        }

        try {
            $bill = DB::transaction(function () use ($validated, $request, $storeId, $shift) {
                $existingBill = null;
                $oldTableId = null;

                if (! empty($validated['open_bill_id'])) {
                    $existingBill = OpenBill::where('id', $validated['open_bill_id'])
                        ->where('store_id', $storeId)
                        ->with('items')
                        ->lockForUpdate()
                        ->first();

                    if (! $existingBill) {
                        throw new Exception('Open Bill tidak ditemukan.');
                    }

                    if ($existingBill->status !== 'open') {
                        throw new Exception('Open Bill ini sudah ditutup atau dibayar.');
                    }

                    $oldTableId = $existingBill->dining_table_id;
                }

                $orderType = $validated['order_type'] ?? 'dine_in';
                $diningTable = null;
                $diningTableId = null;
                $tableNumber = null;

                if ($orderType === 'dine_in') {
                    if (! empty($validated['dining_table_id'])) {
                        $diningTable = DiningTable::where('id', $validated['dining_table_id'])
                            ->where('store_id', $storeId)
                            ->where('is_active', true)
                            ->lockForUpdate()
                            ->first();
                    } elseif (! empty($validated['table_number'])) {
                        $codeMatch = trim((string) $validated['table_number']);
                        $diningTable = DiningTable::where('store_id', $storeId)
                            ->where('is_active', true)
                            ->whereRaw('LOWER(code) = ?', [mb_strtolower($codeMatch)])
                            ->lockForUpdate()
                            ->first();
                    }

                    if ($diningTable) {
                        $conflict = OpenBill::where('store_id', $storeId)
                            ->where('dining_table_id', $diningTable->id)
                            ->where('status', 'open')
                            ->when($existingBill, fn ($q) => $q->where('id', '!=', $existingBill->id))
                            ->exists();

                        if ($conflict) {
                            throw new Exception("Meja {$diningTable->code} sudah memiliki Open Bill aktif. Muat tagihan meja tersebut untuk menambah pesanan.");
                        }

                        $diningTableId = $diningTable->id;
                        $tableNumber = $diningTable->code;
                    } else {
                        $tableNumber = trim((string) ($validated['table_number'] ?? '')) ?: null;
                    }
                }

                $guestName = trim((string) ($validated['guest_name'] ?? '')) ?: null;

                // Map existing printed_qty by item signature so follow-up additions print only newly added qty
                $printedQtyPool = [];
                if ($existingBill) {
                    foreach ($existingBill->items as $oldItem) {
                        $oldOptionIds = collect($oldItem->modifiers_json ?? [])->pluck('option_id')->map(fn ($id) => (int) $id)->all();
                        $sig = $this->modifierPricingService->buildItemSignature((int) $oldItem->product_id, $oldOptionIds, $oldItem->notes);
                        $printedQtyPool[$sig] = ($printedQtyPool[$sig] ?? 0.0) + (float) $oldItem->printed_qty;
                    }
                }

                $productIds = collect($validated['items'])->pluck('product_id')->unique()->all();
                $products = Product::with(['modifierGroups.activeOptions', 'productStocks' => fn ($q) => $q->where('store_id', $storeId)])
                    ->whereIn('id', $productIds)
                    ->get()
                    ->keyBy('id');

                $preparedItems = [];
                $subtotal = 0.0;
                $requestedStockByProduct = [];

                foreach ($validated['items'] as $rawItem) {
                    $product = $products->get($rawItem['product_id']);
                    if (! $product) {
                        throw new Exception("Menu tidak ditemukan (ID: {$rawItem['product_id']}).");
                    }

                    $qty = round((float) $rawItem['qty'], 3);
                    $requestedStockByProduct[$product->id] = ($requestedStockByProduct[$product->id] ?? 0.0) + $qty;
                    $availableStock = (float) $product->productStocks->sum('qty');
                    if ($requestedStockByProduct[$product->id] > $availableStock) {
                        throw new Exception("Stok tidak mencukupi untuk menu {$product->name} (tersedia: {$availableStock}).");
                    }

                    $optionIds = is_array($rawItem['modifier_option_ids'] ?? null) ? $rawItem['modifier_option_ids'] : [];
                    $resolvedMods = $this->modifierPricingService->resolveForProduct($product, $optionIds);
                    $unitPrice = (float) $product->sell_price + $resolvedMods['modifiers_total'];
                    $lineSubtotal = round($unitPrice * $qty);
                    $subtotal += $lineSubtotal;

                    $itemNotes = trim((string) ($rawItem['notes'] ?? '')) ?: null;
                    $sig = $this->modifierPricingService->buildItemSignature($product->id, $resolvedMods['option_ids'], $itemNotes);

                    $carriedPrinted = 0.0;
                    if (($printedQtyPool[$sig] ?? 0.0) > 0) {
                        $carriedPrinted = min($qty, $printedQtyPool[$sig]);
                        $printedQtyPool[$sig] = max(0.0, round($printedQtyPool[$sig] - $carriedPrinted, 3));
                    }

                    $preparedItems[] = [
                        'product_id' => $product->id,
                        'qty' => $qty,
                        'printed_qty' => $carriedPrinted,
                        'unit_price' => $unitPrice,
                        'modifiers_json' => ! empty($resolvedMods['modifiers']) ? $resolvedMods['modifiers'] : null,
                        'modifiers_total' => $resolvedMods['modifiers_total'],
                        'subtotal' => $lineSubtotal,
                        'notes' => $itemNotes,
                    ];
                }

                $taxConfig = AppSettingService::getTaxDiscountConfig();
                $discount = max(0, (float) ($validated['discount'] ?? 0));
                if ($discount > $subtotal) {
                    $discount = $subtotal;
                }

                $maxDiscountPercent = (float) ($taxConfig['max_discount_percent'] ?? 100);
                if ($subtotal > 0 && $maxDiscountPercent < 100 && ! $request->user()->hasRole('Owner')) {
                    $maxAllowed = round($subtotal * ($maxDiscountPercent / 100));
                    if ($discount > $maxAllowed) {
                        throw new Exception('Diskon melebihi batas maksimal kasir.');
                    }
                }

                $taxableAmount = max(0, $subtotal - $discount);
                $taxRate = ! empty($taxConfig['tax_enabled']) ? (float) ($taxConfig['tax_rate'] ?? 0) : 0.0;
                $taxAmount = $taxRate > 0 ? round($taxableAmount * ($taxRate / 100)) : 0.0;
                $shippingCost = max(0, (float) ($validated['shipping_cost'] ?? 0));
                $grandTotal = $taxableAmount + $taxAmount + $shippingCost;

                if ($existingBill) {
                    $existingBill->update([
                        'customer_id' => $validated['customer_id'] ?? null,
                        'dining_table_id' => $diningTableId,
                        'order_type' => $orderType,
                        'table_number' => $tableNumber,
                        'guest_name' => $guestName,
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'tax_amount' => $taxAmount,
                        'shipping_cost' => $shippingCost,
                        'grand_total' => $grandTotal,
                        'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                    ]);
                    $existingBill->items()->delete();
                    $bill = $existingBill;
                } else {
                    $bill = OpenBill::create([
                        'store_id' => $storeId,
                        'shift_id' => $shift->id,
                        'user_id' => $request->user()->id,
                        'customer_id' => $validated['customer_id'] ?? null,
                        'dining_table_id' => $diningTableId,
                        'bill_number' => $this->generateBillNumber($storeId),
                        'order_type' => $orderType,
                        'table_number' => $tableNumber,
                        'guest_name' => $guestName,
                        'status' => 'open',
                        'subtotal' => $subtotal,
                        'discount' => $discount,
                        'tax_amount' => $taxAmount,
                        'shipping_cost' => $shippingCost,
                        'grand_total' => $grandTotal,
                        'notes' => trim((string) ($validated['notes'] ?? '')) ?: null,
                    ]);
                }

                foreach ($preparedItems as $itemData) {
                    $bill->items()->create($itemData);
                }

                // Sync table occupancy status
                if ($oldTableId && $oldTableId !== $diningTableId) {
                    $stillOccupied = OpenBill::where('dining_table_id', $oldTableId)
                        ->where('status', 'open')
                        ->where('id', '!=', $bill->id)
                        ->exists();
                    if (! $stillOccupied) {
                        DiningTable::where('id', $oldTableId)->update(['status' => 'available']);
                    }
                }

                if ($diningTableId) {
                    DiningTable::where('id', $diningTableId)->update(['status' => 'occupied']);
                }

                return $bill;
            });

            ActivityLogger::log(
                ! empty($validated['open_bill_id']) ? 'open_bill.update' : 'open_bill.create',
                (! empty($validated['open_bill_id']) ? 'Memperbarui' : 'Membuka') . " Open Bill {$bill->bill_number}" . ($bill->table_number ? " (Meja {$bill->table_number})" : ''),
                $bill,
                null,
                ['bill_number' => $bill->bill_number, 'grand_total' => (float) $bill->grand_total, 'table' => $bill->table_number]
            );

            $bill->load([
                'items.product.unit',
                'items.product.productStocks' => fn ($q) => $q->where('store_id', $storeId),
                'diningTable',
                'user',
            ]);

            return response()->json([
                'success' => true,
                'message' => ! empty($validated['open_bill_id'])
                    ? "Open Bill {$bill->bill_number} berhasil diperbarui."
                    : "Open Bill {$bill->bill_number} berhasil disimpan.",
                'data' => $this->formatOpenBill($bill),
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    public function destroy(Request $request, OpenBill $openBill)
    {
        $this->authorizeStore($request, $openBill);

        if ($openBill->status !== 'open') {
            return response()->json([
                'success' => false,
                'message' => 'Open Bill ini sudah tidak aktif.',
            ], 422);
        }

        DB::transaction(function () use ($openBill) {
            $tableId = $openBill->dining_table_id;

            $openBill->update([
                'status' => 'cancelled',
                'closed_at' => now(),
            ]);

            if ($tableId) {
                $stillOpen = OpenBill::where('dining_table_id', $tableId)
                    ->where('status', 'open')
                    ->exists();
                if (! $stillOpen) {
                    DiningTable::where('id', $tableId)->update(['status' => 'available']);
                }
            }
        });

        ActivityLogger::log(
            'open_bill.cancel',
            "Membatalkan Open Bill {$openBill->bill_number}" . ($openBill->table_number ? " (Meja {$openBill->table_number})" : ''),
            $openBill
        );

        return response()->json([
            'success' => true,
            'message' => "Open Bill {$openBill->bill_number} berhasil dibatalkan.",
        ]);
    }

    public function kitchenTicket(Request $request, OpenBill $openBill)
    {
        $this->authorizeStore($request, $openBill);

        $mode = $request->query('mode', 'new') === 'all' ? 'all' : 'new';
        $commitPrint = ! $request->boolean('preview');
        $ticket = $this->kitchenTicketService->buildFromOpenBill($openBill, $mode, $commitPrint);

        return view('pos.kitchen_ticket', compact('ticket'));
    }

    public function rawKitchenTicket(Request $request, OpenBill $openBill)
    {
        $this->authorizeStore($request, $openBill);

        $mode = $request->query('mode', 'new') === 'all' ? 'all' : 'new';
        $commitPrint = ! $request->boolean('preview');
        $ticket = $this->kitchenTicketService->buildFromOpenBill($openBill, $mode, $commitPrint);

        return response()->json([
            'success' => true,
            'raw_text' => $this->kitchenTicketService->formatRawText($ticket),
            'printer_name' => $ticket['printer_name'],
            'ticket' => $ticket,
        ]);
    }

    public function formatOpenBill(OpenBill $bill): array
    {
        $items = $bill->items->map(function (OpenBillItem $item) {
            $product = $item->product;
            $mods = is_array($item->modifiers_json) ? $item->modifiers_json : [];
            $optionIds = collect($mods)->pluck('option_id')->map(fn ($id) => (int) $id)->sort()->values()->all();

            return [
                'id' => $item->id,
                'product_id' => $item->product_id,
                'name' => $product?->name ?? 'Menu Terhapus',
                'photo_url' => $product?->photo_url,
                'stock' => $product ? (float) $product->productStocks->sum('qty') : 0,
                'base_price' => $product ? (float) $product->sell_price : max(0, (float) $item->unit_price - (float) $item->modifiers_total),
                'unit_price' => (float) $item->unit_price,
                'qty' => (float) $item->qty,
                'printed_qty' => (float) $item->printed_qty,
                'unprinted_qty' => $item->unprinted_qty,
                'modifiers' => $mods,
                'modifier_option_ids' => $optionIds,
                'modifiers_total' => (float) $item->modifiers_total,
                'modifiers_summary' => $item->modifiers_summary,
                'subtotal' => (float) $item->subtotal,
                'notes' => $item->notes ?? '',
            ];
        })->values()->all();

        $unprintedCount = collect($items)->sum('unprinted_qty');
        $totalQty = collect($items)->sum('qty');

        return [
            'id' => $bill->id,
            'bill_number' => $bill->bill_number,
            'order_type' => $bill->order_type,
            'order_type_label' => $bill->order_type_label,
            'dining_table_id' => $bill->dining_table_id,
            'table_number' => $bill->table_number ?? $bill->diningTable?->code,
            'table_name' => $bill->diningTable?->name,
            'table_zone' => $bill->diningTable?->zone,
            'guest_name' => $bill->guest_name ?? '',
            'customer_id' => $bill->customer_id,
            'subtotal' => (float) $bill->subtotal,
            'discount' => (float) $bill->discount,
            'tax_amount' => (float) $bill->tax_amount,
            'shipping_cost' => (float) $bill->shipping_cost,
            'grand_total' => (float) $bill->grand_total,
            'notes' => $bill->notes ?? '',
            'kitchen_print_count' => (int) $bill->kitchen_print_count,
            'last_kitchen_printed_at' => $bill->last_kitchen_printed_at?->format('H:i'),
            'unprinted_items_count' => round($unprintedCount, 3),
            'items_count' => round($totalQty, 3),
            'cashier_name' => $bill->user?->name ?? 'Kasir',
            'created_at_formatted' => $bill->created_at?->format('H:i'),
            'elapsed_minutes' => $bill->created_at ? max(0, (int) $bill->created_at->diffInMinutes(now())) : 0,
            'items' => $items,
        ];
    }

    private function generateBillNumber(int $storeId): string
    {
        $prefix = 'BILL-' . $storeId . '-' . date('ymd') . '-';
        $last = OpenBill::where('bill_number', 'like', $prefix . '%')->orderByDesc('id')->first();
        $seq = 1;
        if ($last) {
            $seq = ((int) substr($last->bill_number, strrpos($last->bill_number, '-') + 1)) + 1;
        }

        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }

    private function resolveStoreId(Request $request): int
    {
        return (int) ($request->user()->store_id ?? (Store::first()->id ?? 1));
    }

    private function authorizeStore(Request $request, OpenBill $openBill): void
    {
        $userStoreId = $this->resolveStoreId($request);
        if ($openBill->store_id != $userStoreId && ! $request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to open bill.');
        }
    }
}
