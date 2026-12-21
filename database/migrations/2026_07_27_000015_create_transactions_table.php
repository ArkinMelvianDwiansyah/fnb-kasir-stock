<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('transactions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->restrictOnDelete();
            $table->string('receipt_number', 100)->unique();
            $table->string('idempotency_key', 100)->unique();
            $table->decimal('subtotal', 15, 0)->default(0);
            $table->decimal('grand_total', 15, 0)->default(0);
            $table->string('payment_method', 50)->default('cash');
            $table->enum('status', ['completed', 'voided'])->default('completed');
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['shift_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('transactions');
    }
};
