<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\TransactionService;
use App\Models\User;

class ConcurrentCheckoutCommand extends Command
{
    protected $signature = 'test:concurrent-checkout {product_id} {idempotency_key}';
    protected $description = 'Simulate concurrent checkout for race condition testing';

    public function handle(TransactionService $service)
    {
        $user = User::first();
        if (!$user) {
            $this->error('No user found');
            return;
        }

        $payload = [
            'idempotency_key' => $this->argument('idempotency_key'),
            'user_id' => $user->id,
            'store_id' => 1,
            'shift_id' => \App\Models\Shift::firstOrCreate(['user_id' => $user->id, 'store_id' => 1, 'started_at' => now(), 'opening_balance' => 0])->id,
            'customer_id' => null,
            'payment_method' => 'cash',
            'amount_paid' => 100000,
            'discount' => 0,
            'shipping_cost' => 0,
            'items' => [
                [
                    'product_id' => $this->argument('product_id'),
                    'qty' => 1,
                    'buy_price' => 1000,
                    'sell_price' => 2000,
                ]
            ]
        ];

        try {
            $service->processCheckout($payload);
            $stock = \Illuminate\Support\Facades\DB::table('product_stock')->where('product_id', $this->argument('product_id'))->value('qty');
            $this->info("SUCCESS $stock");
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("CMD ERROR: " . $e->getMessage());
            $this->error($e->getMessage());
        }
    }
}
