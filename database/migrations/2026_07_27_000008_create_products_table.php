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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained('categories')->restrictOnDelete();
            $table->foreignId('unit_id')->constrained('units')->restrictOnDelete();
            $table->string('sku', 100)->unique();
            $table->string('barcode', 100)->nullable()->unique();
            $table->string('name');
            $table->string('photo')->nullable();
            $table->decimal('buy_price', 15, 0)->default(0);
            $table->decimal('sell_price', 15, 0)->default(0);
            $table->integer('min_stock')->default(0);
            $table->timestamps();
            $table->softDeletes();
            
            // Fulltext index for fast searching on POS
            if (\Illuminate\Support\Facades\DB::connection()->getDriverName() !== 'sqlite') {
                $table->fullText('name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
