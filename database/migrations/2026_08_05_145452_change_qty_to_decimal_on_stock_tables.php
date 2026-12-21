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
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->decimal('qty', 10, 3)->unsigned()->change();
            $table->decimal('base_qty', 10, 3)->unsigned()->change();
        });
        
        Schema::table('product_stock', function (Blueprint $table) {
            $table->decimal('qty', 10, 3)->unsigned()->change();
        });
        
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->decimal('qty', 10, 3)->unsigned()->change();
            $table->decimal('balance_after', 10, 3)->change();
        });
        
        if (Schema::hasTable('stock_adjustments')) {
            Schema::table('stock_adjustments', function (Blueprint $table) {
                $table->decimal('qty', 10, 3)->unsigned()->change();
            });
        }
        
        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->decimal('system_qty', 10, 3)->unsigned()->change();
            $table->decimal('physical_qty', 10, 3)->unsigned()->change();
            $table->decimal('difference', 10, 3)->change(); // Can be negative
        });
        
        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->decimal('qty', 10, 3)->unsigned()->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->integer('qty')->change();
            $table->integer('base_qty')->change();
        });
        
        Schema::table('product_stock', function (Blueprint $table) {
            $table->integer('qty')->change();
        });
        
        Schema::table('stock_movements', function (Blueprint $table) {
            $table->integer('qty')->change();
            $table->integer('balance_after')->change();
        });
        
        if (Schema::hasTable('stock_adjustments')) {
            Schema::table('stock_adjustments', function (Blueprint $table) {
                $table->integer('qty')->change();
            });
        }
        
        Schema::table('stock_opname_items', function (Blueprint $table) {
            $table->integer('system_qty')->change();
            $table->integer('physical_qty')->change();
            $table->integer('difference')->change();
        });
        
        if (Schema::hasTable('purchase_items')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->integer('qty')->change();
            });
        }
    }
};
