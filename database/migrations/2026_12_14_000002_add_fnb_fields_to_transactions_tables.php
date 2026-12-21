<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->string('order_type', 20)->nullable()->after('customer_id');
            $table->string('table_number', 30)->nullable()->after('order_type');
            $table->string('guest_name', 100)->nullable()->after('table_number');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->string('notes', 255)->nullable()->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn('notes');
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['order_type', 'table_number', 'guest_name']);
        });
    }
};
