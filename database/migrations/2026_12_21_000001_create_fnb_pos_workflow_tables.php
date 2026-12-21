<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dining_tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('code', 20);
            $table->string('name', 60);
            $table->string('zone', 40)->default('Indoor');
            $table->unsignedSmallInteger('capacity')->default(4);
            $table->string('status', 20)->default('available');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['store_id', 'code']);
            $table->index(['store_id', 'is_active', 'zone']);
        });

        Schema::create('modifier_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->string('name', 80);
            $table->string('selection_type', 20)->default('single');
            $table->boolean('is_required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['store_id', 'sort_order']);
        });

        Schema::create('modifier_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('modifier_group_id')->constrained('modifier_groups')->cascadeOnDelete();
            $table->string('name', 80);
            $table->decimal('price_delta', 15, 0)->default(0);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['modifier_group_id', 'is_active', 'sort_order']);
        });

        Schema::create('product_modifier_group', function (Blueprint $table) {
            $table->foreignId('product_id')->constrained('products')->cascadeOnDelete();
            $table->foreignId('modifier_group_id')->constrained('modifier_groups')->cascadeOnDelete();

            $table->primary(['product_id', 'modifier_group_id']);
        });

        Schema::create('open_bills', function (Blueprint $table) {
            $table->id();
            $table->foreignId('store_id')->constrained('stores')->cascadeOnDelete();
            $table->foreignId('shift_id')->constrained('shifts')->restrictOnDelete();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained('customers')->nullOnDelete();
            $table->foreignId('dining_table_id')->nullable()->constrained('dining_tables')->nullOnDelete();
            $table->string('bill_number', 50)->unique();
            $table->string('order_type', 20)->default('dine_in');
            $table->string('table_number', 30)->nullable();
            $table->string('guest_name', 100)->nullable();
            $table->string('status', 20)->default('open');
            $table->decimal('subtotal', 15, 0)->default(0);
            $table->decimal('discount', 15, 0)->default(0);
            $table->decimal('tax_amount', 15, 0)->default(0);
            $table->decimal('shipping_cost', 15, 0)->default(0);
            $table->decimal('grand_total', 15, 0)->default(0);
            $table->string('notes', 255)->nullable();
            $table->foreignId('transaction_id')->nullable()->constrained('transactions')->nullOnDelete();
            $table->unsignedInteger('kitchen_print_count')->default(0);
            $table->timestamp('last_kitchen_printed_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();

            $table->index(['store_id', 'status']);
            $table->index(['dining_table_id', 'status']);
        });

        Schema::create('open_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('open_bill_id')->constrained('open_bills')->cascadeOnDelete();
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            $table->decimal('qty', 15, 3);
            $table->decimal('printed_qty', 15, 3)->default(0);
            $table->decimal('unit_price', 15, 0);
            $table->json('modifiers_json')->nullable();
            $table->decimal('modifiers_total', 15, 0)->default(0);
            $table->decimal('subtotal', 15, 0);
            $table->string('notes', 255)->nullable();
            $table->timestamps();
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->foreignId('dining_table_id')
                ->nullable()
                ->after('order_type')
                ->constrained('dining_tables')
                ->nullOnDelete();
        });

        Schema::table('transaction_items', function (Blueprint $table) {
            $table->json('modifiers_json')->nullable()->after('subtotal');
            $table->decimal('modifiers_total', 15, 0)->default(0)->after('modifiers_json');
        });
    }

    public function down(): void
    {
        Schema::table('transaction_items', function (Blueprint $table) {
            $table->dropColumn(['modifiers_json', 'modifiers_total']);
        });

        Schema::table('transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('dining_table_id');
        });

        Schema::dropIfExists('open_bill_items');
        Schema::dropIfExists('open_bills');
        Schema::dropIfExists('product_modifier_group');
        Schema::dropIfExists('modifier_options');
        Schema::dropIfExists('modifier_groups');
        Schema::dropIfExists('dining_tables');
    }
};
