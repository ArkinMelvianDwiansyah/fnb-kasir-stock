<?php

namespace App\Http\Controllers;

use App\Services\KitchenTicketService;
use App\Services\TransactionService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Exception;

class TransactionController extends Controller
{
    protected TransactionService $transactionService;
    protected KitchenTicketService $kitchenTicketService;

    public function __construct(TransactionService $transactionService, KitchenTicketService $kitchenTicketService)
    {
        $this->transactionService = $transactionService;
        $this->kitchenTicketService = $kitchenTicketService;
    }

    public function index(Request $request)
    {
        $query = \App\Models\Transaction::with(['user', 'shift', 'storeBankAccount']);

        if ($request->has('search') && $request->search != '') {
            $query->where('receipt_number', 'like', '%' . $request->search . '%');
        }

        if ($request->has('payment_method') && $request->payment_method != '') {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->order_type);
        }

        $startDate = $request->has('start_date') ? $request->start_date : date('Y-m-d');
        $endDate = $request->has('end_date') ? $request->end_date : date('Y-m-d');

        if ($startDate != '') {
            $query->where('created_at', '>=', Carbon::parse($startDate)->startOfDay());
        }

        if ($endDate != '') {
            $query->where('created_at', '<=', Carbon::parse($endDate)->endOfDay());
        }

        $pagination = $this->resolvePerPageLimit($request, fn () => (clone $query)->count());

        $transactions = $query->orderBy('created_at', 'desc')
            ->paginate($pagination['limit'])
            ->withQueryString();
            
        return view('transactions.index', [
            'transactions' => $transactions,
            'isPerPageCapped' => $pagination['isCapped'],
        ]);
    }

    public function export(Request $request)
    {
        $query = \App\Models\Transaction::with(['user', 'customer', 'storeBankAccount']);

        if ($request->has('search') && $request->search != '') {
            $query->where('receipt_number', 'like', '%' . $request->search . '%');
        }

        if ($request->has('payment_method') && $request->payment_method != '') {
            $query->where('payment_method', $request->payment_method);
        }

        if ($request->filled('order_type')) {
            $query->where('order_type', $request->order_type);
        }

        $startDate = $request->has('start_date') ? $request->start_date : date('Y-m-d');
        $endDate = $request->has('end_date') ? $request->end_date : date('Y-m-d');

        if ($startDate != '') {
            $query->where('created_at', '>=', Carbon::parse($startDate)->startOfDay());
        }

        if ($endDate != '') {
            $query->where('created_at', '<=', Carbon::parse($endDate)->endOfDay());
        }

        $transactions = $query->orderBy('created_at', 'desc')->get();

        $filename = "laporan_transaksi_" . date('Ymd_His') . ".csv";
        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$filename",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $columns = ['ID Transaksi', 'Tanggal', 'Tipe Order', 'Tamu / Meja', 'Kasir', 'Pelanggan', 'Metode Bayar', 'Subtotal', 'Diskon', 'Packaging / Delivery', 'Total'];

        $callback = function() use($transactions, $columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);

            foreach ($transactions as $trx) {
                $guestMeta = collect([
                    $trx->guest_name,
                    $trx->table_number ? 'Meja ' . $trx->table_number : null,
                ])->filter()->implode(' · ') ?: '-';

                fputcsv($file, [
                    $trx->receipt_number,
                    $trx->created_at->format('Y-m-d H:i:s'),
                    $trx->order_type_label ?? 'Umum',
                    $guestMeta,
                    $trx->user->name ?? 'Kasir',
                    $trx->customer->name ?? '-',
                    $trx->payment_method === 'transfer' && $trx->storeBankAccount ? 'TRANSFER (' . $trx->storeBankAccount->bank_name . ')' : strtoupper($trx->payment_method),
                    $trx->subtotal,
                    $trx->discount,
                    $trx->shipping_cost,
                    $trx->grand_total,
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function receipt(Request $request, \App\Models\Transaction $transaction)
    {
        $transaction->load(['items.product', 'user', 'customer', 'shift.store']);
        
        // IDOR Protection: Pastikan struk milik toko user yang login (Null-safe & loose comparison)
        $userStoreId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        if ($transaction->shift?->store_id != $userStoreId && !$request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to receipt.');
        }

        return view('transactions.receipt', compact('transaction'));
    }

    public function rawReceipt(Request $request, \App\Models\Transaction $transaction)
    {
        $transaction->load(['items.product', 'user', 'customer', 'shift.store']);
        
        // IDOR Protection
        $userStoreId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        if ($transaction->shift?->store_id != $userStoreId && !$request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to receipt.');
        }

        $store = $transaction->shift->store ?? \App\Models\Store::first() ?? new \App\Models\Store();
        $width = $store->receipt_printer_width === '80' ? 48 : 32;

        $padStr = function($string, $length, $padString = " ", $padType = STR_PAD_RIGHT) {
            $string = substr($string, 0, $length);
            return str_pad($string, $length, $padString, $padType);
        };

        $lines = [];
        // Header
        $lines[] = $padStr($store->name ?? 'TOKO KAMI', $width, " ", STR_PAD_BOTH);
        if ($store->address) {
            // Very simple wrap for address
            $addr = wordwrap($store->address, $width, "\n", true);
            foreach (explode("\n", $addr) as $l) {
                $lines[] = $padStr(trim($l), $width, " ", STR_PAD_BOTH);
            }
        }
        $lines[] = str_repeat("-", $width);
        
        // Meta
        $lines[] = $padStr("No: " . $transaction->receipt_number, $width);
        $lines[] = $padStr("Kasir: " . ($transaction->user->name ?? 'Kasir'), $width);
        $lines[] = $padStr("Wkt: " . $transaction->created_at->format('d/m/y H:i'), $width);
        if ($transaction->customer) {
            $lines[] = $padStr("Plg: " . $transaction->customer->name, $width);
        }
        if ($transaction->guest_name) {
            $lines[] = $padStr("Tamu: " . $transaction->guest_name, $width);
        }
        if ($transaction->order_type_label) {
            $orderMeta = "Tipe: " . $transaction->order_type_label;
            if ($transaction->table_number) {
                $orderMeta .= " (Meja " . $transaction->table_number . ")";
            }
            $lines[] = $padStr($orderMeta, $width);
        }
        $lines[] = str_repeat("-", $width);

        // Items
        foreach ($transaction->items as $item) {
            $name = $item->product_name ?? ($item->product->name ?? 'Item');
            $lines[] = $padStr($name, $width);
            if ($item->modifiers_summary) {
                $lines[] = $padStr("  + " . $item->modifiers_summary, $width);
            }
            if ($item->notes) {
                $lines[] = $padStr("  * " . $item->notes, $width);
            }
            
            $unitName = $item->sale_unit === 'alt' && $item->product && $item->product->altUnit ? $item->product->altUnit->abbreviation : ($item->product && $item->product->unit ? $item->product->unit->abbreviation : 'Pcs');
            $qtyPrice = $item->formatted_qty . " " . $unitName . " x " . number_format($item->sell_price_snapshot, 0, ',', '.');
            $subtotal = number_format($item->subtotal, 0, ',', '.');
            
            $qtyPriceLen = strlen($qtyPrice);
            $subtotalLen = strlen($subtotal);
            
            if ($qtyPriceLen + $subtotalLen + 1 > $width) {
                $lines[] = $qtyPrice;
                $lines[] = $padStr($subtotal, $width, " ", STR_PAD_LEFT);
            } else {
                $lines[] = $qtyPrice . str_repeat(" ", $width - $qtyPriceLen - $subtotalLen) . $subtotal;
            }
        }
        
        $lines[] = str_repeat("-", $width);
        
        // Summary
        $sumSubtotal = number_format($transaction->subtotal, 0, ',', '.');
        $lines[] = $padStr("Subtotal", $width - strlen($sumSubtotal)) . $sumSubtotal;
        
        if ($transaction->discount > 0) {
            $sumDisc = "-" . number_format($transaction->discount, 0, ',', '.');
            $lines[] = $padStr("Diskon", $width - strlen($sumDisc)) . $sumDisc;
        }

        if (($transaction->tax_amount ?? 0) > 0) {
            $taxName = \App\Services\AppSettingService::getTaxDiscountConfig()['tax_name'] ?? 'Pajak';
            $rateLabel = rtrim(rtrim(number_format((float) $transaction->tax_rate_snapshot, 2, '.', ''), '0'), '.');
            $sumTax = number_format($transaction->tax_amount, 0, ',', '.');
            $lines[] = $padStr("{$taxName} ({$rateLabel}%)", $width - strlen($sumTax)) . $sumTax;
        }
        
        if ($transaction->shipping_cost > 0) {
            $sumShip = number_format($transaction->shipping_cost, 0, ',', '.');
            $lines[] = $padStr("Packaging/Delivery", $width - strlen($sumShip)) . $sumShip;
        }
        
        $lines[] = str_repeat("=", $width);
        $sumTotal = number_format($transaction->grand_total, 0, ',', '.');
        $lines[] = $padStr("TOTAL", $width - strlen($sumTotal)) . $sumTotal;
        $lines[] = str_repeat("-", $width);
        
        $lines[] = $padStr("Metode: " . strtoupper($transaction->payment_method), $width);
        if ($transaction->payment_method === 'cash' && $transaction->amount_paid !== null) {
            $sumPaid = number_format($transaction->amount_paid, 0, ',', '.');
            $lines[] = $padStr("Tunai", $width - strlen($sumPaid)) . $sumPaid;
            $sumChange = number_format($transaction->change_amount ?? 0, 0, ',', '.');
            $lines[] = $padStr("Kembali", $width - strlen($sumChange)) . $sumChange;
        }
        
        $lines[] = str_repeat("-", $width);
        
        // Footer
        $lines[] = $padStr("Terima kasih, selamat menikmati", $width, " ", STR_PAD_BOTH);

        // Blank lines to feed paper
        $lines[] = "";
        $lines[] = "";
        $lines[] = "";

        $rawText = implode("\n", $lines);

        return response()->json([
            'success' => true,
            'raw_text' => $rawText,
            'printer_name' => $store->receipt_qz_printer_name ?? null
        ]);
    }

    public function kitchenTicket(Request $request, \App\Models\Transaction $transaction)
    {
        $transaction->load(['items.product', 'user', 'customer', 'shift.store', 'diningTable']);

        $userStoreId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        if ($transaction->shift?->store_id != $userStoreId && ! $request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to kitchen ticket.');
        }

        $ticket = $this->kitchenTicketService->buildFromTransaction($transaction);

        return view('pos.kitchen_ticket', compact('ticket'));
    }

    public function rawKitchenTicket(Request $request, \App\Models\Transaction $transaction)
    {
        $transaction->load(['items.product', 'user', 'customer', 'shift.store', 'diningTable']);

        $userStoreId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);
        if ($transaction->shift?->store_id != $userStoreId && ! $request->user()->hasRole('Owner')) {
            abort(403, 'Unauthorized access to kitchen ticket.');
        }

        $ticket = $this->kitchenTicketService->buildFromTransaction($transaction);

        return response()->json([
            'success' => true,
            'raw_text' => $this->kitchenTicketService->formatRawText($ticket),
            'printer_name' => $ticket['printer_name'],
            'ticket' => $ticket,
        ]);
    }

    public function checkout(Request $request)
    {
        $storeId = $request->user()->store_id ?? (\App\Models\Store::first()->id ?? 1);

        // Validasi Ekstra Ketat sesuai CLAUDE.md
        $validated = $request->validate([
            'idempotency_key' => 'required|string|max:100', // Wajib ada dari Frontend
            'open_bill_id' => [
                'nullable',
                'integer',
                Rule::exists('open_bills', 'id')->where('store_id', $storeId),
            ],
            'dining_table_id' => [
                'nullable',
                'integer',
                Rule::exists('dining_tables', 'id')->where('store_id', $storeId),
            ],
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where('is_active', true)->whereNull('deleted_at'),
            ],
            'order_type' => 'nullable|string|in:dine_in,takeaway,delivery',
            'table_number' => 'nullable|string|max:30',
            'guest_name' => 'nullable|string|max:100',
            'payment_method' => 'required|string|in:cash,qris,transfer',
            'amount_paid' => 'required_if:payment_method,cash|nullable|numeric|min:0',
            'store_bank_account_id' => [
                'nullable',
                'required_if:payment_method,transfer',
                Rule::exists('store_bank_accounts', 'id')->where('store_id', $storeId),
            ],
            'items' => 'required|array|min:1',
            'items.*.product_id' => [
                'required',
                Rule::exists('products', 'id')->whereNull('deleted_at'),
            ],
            'items.*.qty' => 'required|numeric|min:0.01',
            'items.*.sale_unit' => 'nullable|string|in:base',
            'items.*.modifier_option_ids' => 'nullable|array',
            'items.*.modifier_option_ids.*' => 'integer',
            'items.*.notes' => 'nullable|string|max:255',
            'items.*.buy_price' => 'nullable|numeric|min:0',
            'items.*.sell_price' => 'nullable|numeric|min:0',
            'discount' => 'nullable|numeric|min:0',
            'shipping_cost' => 'nullable|numeric|min:0',
        ]);

        // Inject Security Context & Mock Shift
        $validated['user_id'] = $request->user()->id;
        $validated['store_id'] = $storeId;
        
        // Auto-create shift if not exists for demo purposes
        $shift = \App\Models\Shift::where('user_id', $request->user()->id)
            ->whereNull('ended_at')
            ->first();
            
        if (!$shift) {
            $shift = \App\Models\Shift::create([
                'user_id' => $request->user()->id,
                'store_id' => $storeId,
                'started_at' => now(),
                'opening_balance' => 0
            ]);
        }
        
        $validated['shift_id'] = $shift->id;

        try {
            // Serahkan sepenuhnya ke Service Layer
            $transaction = $this->transactionService->processCheckout($validated);
            
            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses',
                'data' => $transaction
            ]);
        } catch (Exception $e) {
            \Illuminate\Support\Facades\Log::error('Checkout Error: ' . $e->getMessage() . ' - Trace: ' . $e->getTraceAsString());
            
            // Sanitasi pesan error ke client
            $isExpectedError = str_contains($e->getMessage(), 'Stok tidak mencukupi')
                || str_contains($e->getMessage(), 'tidak mendukung transaksi satuan grosir')
                || str_contains($e->getMessage(), 'tidak ditemukan')
                || str_contains($e->getMessage(), 'Uang bayar tunai kurang')
                || str_contains($e->getMessage(), 'Diskon melebihi batas')
                || str_contains($e->getMessage(), 'Varian atau topping')
                || str_contains($e->getMessage(), 'hanya memperbolehkan 1 pilihan')
                || str_contains($e->getMessage(), 'Open Bill');
            $message = $isExpectedError ? $e->getMessage() : 'Terjadi kesalahan sistem saat memproses transaksi. Silakan coba lagi.';

            return response()->json([
                'success' => false,
                'message' => $message
            ], 422); 
        }
    }
}
