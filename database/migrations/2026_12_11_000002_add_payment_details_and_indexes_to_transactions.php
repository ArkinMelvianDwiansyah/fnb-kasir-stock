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
        Schema::table('transactions', function (Blueprint $table) {
            $table->decimal('amount_paid', 15, 2)->nullable()->after('payment_method');
            $table->decimal('change_amount', 15, 2)->default(0)->after('amount_paid');
            $table->index(['status', 'created_at'], 'transactions_status_created_at_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropIndex('transactions_status_created_at_index');
            $table->dropColumn(['amount_paid', 'change_amount']);
        });
    }
};
