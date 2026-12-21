<?php

namespace App\Services;

use App\Models\OpenBill;
use App\Models\Store;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;

class KitchenTicketService
{
    /**
     * Build kitchen ticket payload from an Open Bill and optionally mark items as printed.
     */
    public function buildFromOpenBill(OpenBill $openBill, string $mode = 'new', bool $commitPrint = true): array
    {
        return DB::transaction(function () use ($openBill, $mode, $commitPrint) {
            $bill = OpenBill::where('id', $openBill->id)
                ->with(['items.product', 'user', 'diningTable', 'store'])
                ->lockForUpdate()
                ->firstOrFail();

            $mode = $mode === 'all' ? 'all' : 'new';
            $isFollowUp = false;
            $isReprint = false;
            $ticketItems = [];

            if ($mode === 'new') {
                foreach ($bill->items as $item) {
                    $delta = round((float) $item->qty - (float) $item->printed_qty, 3);
                    if ($delta > 0) {
                        $ticketItems[] = [
                            'name' => $item->product->name ?? 'Menu',
                            'qty' => $this->formatQty($delta),
                            'modifiers' => collect($item->modifiers_json ?? [])->pluck('option_name')->filter()->values()->all(),
                            'notes' => $item->notes,
                        ];
                    }
                }

                if (count($ticketItems) > 0 && $bill->kitchen_print_count > 0) {
                    $isFollowUp = true;
                }

                // Fallback to full reprint when nothing new remains
                if (count($ticketItems) === 0) {
                    $isReprint = true;
                    foreach ($bill->items as $item) {
                        $ticketItems[] = [
                            'name' => $item->product->name ?? 'Menu',
                            'qty' => $this->formatQty((float) $item->qty),
                            'modifiers' => collect($item->modifiers_json ?? [])->pluck('option_name')->filter()->values()->all(),
                            'notes' => $item->notes,
                        ];
                    }
                }
            } else {
                $isReprint = $bill->kitchen_print_count > 0;
                foreach ($bill->items as $item) {
                    $ticketItems[] = [
                        'name' => $item->product->name ?? 'Menu',
                        'qty' => $this->formatQty((float) $item->qty),
                        'modifiers' => collect($item->modifiers_json ?? [])->pluck('option_name')->filter()->values()->all(),
                        'notes' => $item->notes,
                    ];
                }
            }

            $printSequence = $bill->kitchen_print_count + ($commitPrint ? 1 : 0);

            if ($commitPrint) {
                foreach ($bill->items as $item) {
                    if ((float) $item->printed_qty < (float) $item->qty) {
                        $item->update(['printed_qty' => $item->qty]);
                    }
                }
                $bill->update([
                    'kitchen_print_count' => $bill->kitchen_print_count + 1,
                    'last_kitchen_printed_at' => now(),
                ]);
            }

            $store = $bill->store ?? Store::first() ?? new Store();
            $tableLabel = $bill->diningTable
                ? ($bill->diningTable->code . ($bill->diningTable->zone ? ' · ' . $bill->diningTable->zone : ''))
                : ($bill->table_number ? 'Meja ' . $bill->table_number : null);

            return [
                'store_name' => $store->name ?? 'F&B Outlet',
                'printer_width' => $store->receipt_printer_width ?? '58',
                'printer_name' => $store->receipt_qz_printer_name ?? null,
                'title' => $isFollowUp ? 'TAMBAHAN DAPUR' : ($isReprint ? 'CETAK ULANG DAPUR' : 'STRUK DAPUR / KITCHEN'),
                'reference_number' => $bill->bill_number,
                'order_type_label' => $bill->order_type_label,
                'table_label' => $tableLabel,
                'guest_name' => $bill->guest_name ?: 'Tamu Umum',
                'cashier_name' => $bill->user->name ?? 'Kasir',
                'printed_at' => now()->format('d/m/y H:i'),
                'copy_number' => max(1, $printSequence),
                'is_follow_up' => $isFollowUp,
                'is_reprint' => $isReprint,
                'bill_notes' => $bill->notes,
                'items' => $ticketItems,
                'back_url' => route('pos.index'),
            ];
        });
    }

    /**
     * Build kitchen ticket payload from a completed Transaction.
     */
    public function buildFromTransaction(Transaction $transaction): array
    {
        $transaction->loadMissing(['items.product', 'user', 'shift.store', 'diningTable']);
        $store = $transaction->shift?->store ?? Store::first() ?? new Store();

        $ticketItems = $transaction->items->map(function ($item) {
            return [
                'name' => $item->product->name ?? 'Menu',
                'qty' => $this->formatQty((float) $item->qty),
                'modifiers' => collect($item->modifiers_json ?? [])->pluck('option_name')->filter()->values()->all(),
                'notes' => $item->notes,
            ];
        })->values()->all();

        $tableLabel = $transaction->diningTable
            ? ($transaction->diningTable->code . ($transaction->diningTable->zone ? ' · ' . $transaction->diningTable->zone : ''))
            : ($transaction->table_number ? 'Meja ' . $transaction->table_number : null);

        return [
            'store_name' => $store->name ?? 'F&B Outlet',
            'printer_width' => $store->receipt_printer_width ?? '58',
            'printer_name' => $store->receipt_qz_printer_name ?? null,
            'title' => 'STRUK DAPUR / KITCHEN',
            'reference_number' => $transaction->receipt_number,
            'order_type_label' => $transaction->order_type_label ?? 'Dine-In',
            'table_label' => $tableLabel,
            'guest_name' => $transaction->guest_name ?: ($transaction->customer?->name ?? 'Tamu Umum'),
            'cashier_name' => $transaction->user->name ?? 'Kasir',
            'printed_at' => ($transaction->created_at ?? now())->format('d/m/y H:i'),
            'copy_number' => 1,
            'is_follow_up' => false,
            'is_reprint' => false,
            'bill_notes' => null,
            'items' => $ticketItems,
            'back_url' => route('transactions.index'),
        ];
    }

    /**
     * Format kitchen ticket into plain monospace text for thermal printers (QZ Tray / RawBT).
     */
    public function formatRawText(array $ticket): string
    {
        $width = ($ticket['printer_width'] ?? '58') === '80' ? 48 : 32;
        $center = fn (string $str) => str_pad(substr($str, 0, $width), $width, ' ', STR_PAD_BOTH);
        $line = fn (string $str) => substr($str, 0, $width);

        $lines = [];
        $lines[] = str_repeat('=', $width);
        $lines[] = $center('*** ' . $ticket['title'] . ' ***');
        $lines[] = $center($ticket['store_name']);
        $lines[] = str_repeat('=', $width);

        $orderHeader = strtoupper($ticket['order_type_label']);
        if (! empty($ticket['table_label'])) {
            $orderHeader .= ' | ' . strtoupper($ticket['table_label']);
        }
        $lines[] = $center($orderHeader);
        $lines[] = str_repeat('-', $width);

        $lines[] = $line('Ref  : ' . $ticket['reference_number']);
        $lines[] = $line('Tamu : ' . $ticket['guest_name']);
        $lines[] = $line('Kasir: ' . $ticket['cashier_name'] . ' #' . $ticket['copy_number']);
        $lines[] = $line('Waktu: ' . $ticket['printed_at']);
        $lines[] = str_repeat('-', $width);

        foreach ($ticket['items'] as $item) {
            $itemHead = $item['qty'] . 'x ' . $item['name'];
            foreach (explode("\n", wordwrap($itemHead, $width, "\n", true)) as $wrapped) {
                $lines[] = $wrapped;
            }
            if (! empty($item['modifiers'])) {
                $modLine = '   + ' . implode(', ', $item['modifiers']);
                foreach (explode("\n", wordwrap($modLine, $width, "\n", true)) as $wrapped) {
                    $lines[] = $wrapped;
                }
            }
            if (! empty($item['notes'])) {
                $noteLine = '   [!] ' . $item['notes'];
                foreach (explode("\n", wordwrap($noteLine, $width, "\n", true)) as $wrapped) {
                    $lines[] = $wrapped;
                }
            }
            $lines[] = '';
        }

        if (! empty($ticket['bill_notes'])) {
            $lines[] = str_repeat('-', $width);
            $lines[] = $line('CATATAN ORDER: ' . $ticket['bill_notes']);
        }

        $lines[] = str_repeat('=', $width);
        $lines[] = $center('-- SEGERA PROSES --');
        $lines[] = '';
        $lines[] = '';
        $lines[] = '';

        return implode("\n", $lines);
    }

    private function formatQty(float $qty): string
    {
        $formatted = rtrim(rtrim(number_format($qty, 3, '.', ''), '0'), '.');

        return $formatted === '' ? '0' : $formatted;
    }
}
