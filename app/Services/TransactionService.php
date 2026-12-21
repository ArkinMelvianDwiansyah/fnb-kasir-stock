<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Exception;

class TransactionService
{
    /**
     * Process a new POS transaction with strict atomic stock updates.
     */
    public function processCheckout(array $data): Transaction
    {
        return DB::transaction(function () use ($data) {
            // 1. Idempotency Check (Mencegah Double-charge / Klik 2x)
            $idempotencyKey = $data['idempotency_key'];
            $existingTx = Transaction::where('idempotency_key', $idempotencyKey)->first();
            if ($existingTx) {
                return $existingTx; // Langsung kembalikan transaksi sebelumnya
            }

            // 2. Sort items by product_id to prevent MySQL Deadlocks on concurrent transactions
            $items = collect($data['items'])->sortBy('product_id')->values()->all();
            
            $storeId = $data['store_id'] ?? 1;
            $paymentMethod = $data['payment_method'] ?? 'cash';
            $subtotal = 0;

            // 3. Create Transaction Record
            $orderType = $data['order_type'] ?? null;
            $tableNumber = $orderType === 'dine_in'
                ? (trim((string) ($data['table_number'] ?? '')) ?: null)
                : null;
            $guestName = trim((string) ($data['guest_name'] ?? '')) ?: null;

            $transaction = Transaction::create([
                'shift_id' => $data['shift_id'],
                'user_id' => $data['user_id'],
                'customer_id' => $data['customer_id'] ?? null,
                'order_type' => $orderType,
                'table_number' => $tableNumber,
                'guest_name' => $guestName,
                'receipt_number' => $this->generateReceiptNumber($storeId),
                'idempotency_key' => $idempotencyKey,
                'payment_method' => $paymentMethod,
                'store_bank_account_id' => $paymentMethod === 'transfer' ? ($data['store_bank_account_id'] ?? null) : null,
                'status' => 'completed',
                'subtotal' => 0,
                'grand_total' => 0,
            ]);

            // 4. Load Products to resolve canonical pricing and conversion rate
            $productIds = collect($items)->pluck('product_id')->unique()->toArray();
            $products = \App\Models\Product::whereIn('id', $productIds)->get()->keyBy('id');

            // 5. Process Items with ATOMIC UPDATE & Server-Side Pricing
            foreach ($items as $item) {
                $productId = $item['product_id'];
                $product = $products->get($productId);

                if (!$product) {
                    throw new Exception("Produk tidak ditemukan (ID: {$productId}).");
                }
                
                $inputQty = (float) $item['qty'];
                $saleUnit = 'base';
                $conversionRate = 1;
                $sellPrice = (float) ($product->sell_price ?? 0);
                $buyPrice = (float) ($product->buy_price ?? 0);

                $qtyToDeduct = $inputQty * $conversionRate; // This is the base_qty
                
                // ATOMIC UPDATE: Decrease stock only if sufficient
                // Jika kasir A & B checkout bersamaan, ini aman 100% tanpa Race Condition
                $updated = DB::table('product_stock')
                    ->where('product_id', $productId)
                    ->where('store_id', $storeId)
                    ->where('qty', '>=', $qtyToDeduct)
                    ->decrement('qty', $qtyToDeduct);

                if (!$updated) {
                    throw new Exception("Stok tidak mencukupi (atau habis) untuk Product ID: {$productId}");
                }

                // Get exact balance after deduction for ledger accuracy
                $currentStock = DB::table('product_stock')
                    ->where('product_id', $productId)
                    ->where('store_id', $storeId)
                    ->value('qty');

                $itemSubtotal = round($sellPrice * $inputQty);
                $subtotal += $itemSubtotal;

                $notes = trim((string) ($item['notes'] ?? '')) ?: null;

                // Create Transaction Item (harga dikunci dari master produk di server)
                $transactionItem = TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id' => $productId,
                    'qty' => $inputQty,
                    'sale_unit' => $saleUnit,
                    'base_qty' => $qtyToDeduct,
                    'buy_price_snapshot' => $buyPrice,
                    'sell_price_snapshot' => $sellPrice,
                    'subtotal' => $itemSubtotal,
                    'notes' => $notes,
                ]);

                // Create Stock Movement (Ledger/Buku Besar)
                StockMovement::create([
                    'store_id' => $storeId,
                    'product_id' => $productId,
                    'movement_type' => 'out',
                    'qty' => $qtyToDeduct, // Ledger always uses base qty
                    'balance_after' => $currentStock,
                    'reference_type' => TransactionItem::class,
                    'reference_id' => $transactionItem->id,
                ]);
            }

            // 6. Finalize totals & enforce Tax / Max Discount rules
            $taxConfig = AppSettingService::getTaxDiscountConfig();
            $discount = max(0, isset($data['discount']) ? (float) $data['discount'] : 0);
            $shippingCost = max(0, isset($data['shipping_cost']) ? (float) $data['shipping_cost'] : 0);

            if ($discount > $subtotal) {
                $discount = $subtotal;
            }

            $actingUser = isset($data['user_id']) ? User::find($data['user_id']) : auth()->user();
            $maxDiscountPercent = (float) ($taxConfig['max_discount_percent'] ?? 100);
            if ($subtotal > 0 && $maxDiscountPercent < 100 && (!$actingUser || !$actingUser->hasRole('Owner'))) {
                $maxAllowedDiscount = round($subtotal * ($maxDiscountPercent / 100));
                if ($discount > $maxAllowedDiscount) {
                    throw new Exception(
                        'Diskon melebihi batas maksimal kasir (' . rtrim(rtrim(number_format($maxDiscountPercent, 2, '.', ''), '0'), '.') . '% / Rp ' . number_format($maxAllowedDiscount, 0, ',', '.') . ').'
                    );
                }
            }

            $taxableAmount = max(0, $subtotal - $discount);
            $taxRate = !empty($taxConfig['tax_enabled']) ? (float) ($taxConfig['tax_rate'] ?? 0) : 0.0;
            $taxAmount = $taxRate > 0 ? round($taxableAmount * ($taxRate / 100)) : 0.0;

            $grandTotal = $taxableAmount + $taxAmount + $shippingCost;

            $amountPaid = array_key_exists('amount_paid', $data) && $data['amount_paid'] !== null
                ? (float) $data['amount_paid']
                : null;

            if ($paymentMethod === 'cash') {
                if ($amountPaid === null || $amountPaid < $grandTotal) {
                    throw new Exception(
                        'Uang bayar tunai kurang dari total tagihan (Rp ' . number_format($grandTotal, 0, ',', '.') . ').'
                    );
                }
                $changeAmount = max(0, $amountPaid - $grandTotal);
            } else {
                $amountPaid = $amountPaid ?? $grandTotal;
                $changeAmount = 0;
            }

            $transaction->update([
                'subtotal' => $subtotal,
                'discount' => $discount,
                'tax_amount' => $taxAmount,
                'tax_rate_snapshot' => $taxRate,
                'shipping_cost' => $shippingCost,
                'grand_total' => $grandTotal,
                'amount_paid' => $amountPaid,
                'change_amount' => $changeAmount,
            ]);

            return $transaction;
        }, 3);
    }

    private function generateReceiptNumber(int $storeId): string
    {
        $today = date('Y-m-d');
        $prefix = 'TRX-' . $storeId . '-' . date('ymd', strtotime($today)) . '-';
        $driver = DB::connection()->getDriverName();

        if ($driver === 'sqlite') {
            $row = DB::table('receipt_counters')
                ->where('store_id', $storeId)
                ->where('date', $today)
                ->first();

            if (!$row) {
                $maxSeq = 0;
                $lastTx = Transaction::where('receipt_number', 'like', $prefix . '%')->orderBy('id', 'desc')->first();
                if ($lastTx) {
                    $maxSeq = (int) substr($lastTx->receipt_number, strrpos($lastTx->receipt_number, '-') + 1);
                }

                $sequence = $maxSeq + 1;
                DB::table('receipt_counters')->insert([
                    'store_id' => $storeId,
                    'date' => $today,
                    'last_sequence' => $sequence,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                DB::table('receipt_counters')
                    ->where('store_id', $storeId)
                    ->where('date', $today)
                    ->increment('last_sequence', 1, ['updated_at' => now()]);

                $sequence = (int) DB::table('receipt_counters')
                    ->where('store_id', $storeId)
                    ->where('date', $today)
                    ->value('last_sequence');
            }

            return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
        }

        $updated = DB::update(
            'UPDATE receipt_counters SET last_sequence = LAST_INSERT_ID(last_sequence + 1), updated_at = NOW() WHERE store_id = ? AND date = ?',
            [$storeId, $today]
        );

        if ($updated === 0) {
            $inserted = DB::table('receipt_counters')->insertOrIgnore([
                'store_id' => $storeId,
                'date' => $today,
                'last_sequence' => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            if ($inserted) {
                $lastTx = Transaction::where('receipt_number', 'like', $prefix . '%')->orderBy('id', 'desc')->first();
                if ($lastTx) {
                    $maxSeq = (int) substr($lastTx->receipt_number, strrpos($lastTx->receipt_number, '-') + 1);
                    DB::table('receipt_counters')->where('store_id', $storeId)->where('date', $today)->update(['last_sequence' => $maxSeq]);
                }
            }

            DB::update(
                'UPDATE receipt_counters SET last_sequence = LAST_INSERT_ID(last_sequence + 1), updated_at = NOW() WHERE store_id = ? AND date = ?',
                [$storeId, $today]
            );
        }

        $sequence = DB::getPdo()->lastInsertId();

        return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }
}
