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
        Schema::table('stores', function (Blueprint $table) {
            $table->string('receipt_print_method', 20)->default('browser')->after('receipt_auto_print');
            $table->string('receipt_qz_printer_name', 100)->nullable()->after('receipt_print_method');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('stores', function (Blueprint $table) {
            $table->dropColumn(['receipt_print_method', 'receipt_qz_printer_name']);
        });
    }
};
