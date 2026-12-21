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
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_multi_unit')->default(false)->after('unit_id');
            $table->foreignId('alt_unit_id')->nullable()->after('is_multi_unit')->constrained('units')->nullOnDelete();
            $table->decimal('conversion_rate', 10, 2)->nullable()->after('alt_unit_id');
            $table->decimal('alt_buy_price', 15, 0)->nullable()->after('buy_price');
            $table->decimal('alt_sell_price', 15, 0)->nullable()->after('sell_price');
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->string('sale_unit')->default('base')->after('qty');
            $table->decimal('base_qty', 10, 2)->default(0)->after('sale_unit');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropForeign(['alt_unit_id']);
            $table->dropColumn(['is_multi_unit', 'alt_unit_id', 'conversion_rate', 'alt_buy_price', 'alt_sell_price']);
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn(['sale_unit', 'base_qty']);
        });
    }
};
