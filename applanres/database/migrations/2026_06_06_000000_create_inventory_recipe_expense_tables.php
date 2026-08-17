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
        // 1. Update inventories table
        Schema::table('inventories', function (Blueprint $table) {
            if (!Schema::hasColumn('inventories', 'purchase_price')) {
                $table->decimal('purchase_price', 15, 2)->default(0)->after('alert_quantity');
            }
            if (!Schema::hasColumn('inventories', 'purchase_quantity')) {
                $table->decimal('purchase_quantity', 15, 2)->default(0)->after('purchase_price');
            }
            if (!Schema::hasColumn('inventories', 'supplier')) {
                $table->string('supplier', 190)->nullable()->after('purchase_quantity');
            }
        });

        // 2. Update items and item_variations tables to support automatic cost_price tracking
        Schema::table('items', function (Blueprint $table) {
            if (!Schema::hasColumn('items', 'cost_price')) {
                $table->decimal('cost_price', 19, 6)->default(0)->after('price');
            }
        });

        Schema::table('item_variations', function (Blueprint $table) {
            if (!Schema::hasColumn('item_variations', 'cost_price')) {
                $table->decimal('cost_price', 19, 6)->default(0)->after('price');
            }
        });

        // 3. Update orders table to support stock deduction state tracking
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'is_stock_deducted')) {
                $table->boolean('is_stock_deducted')->default(false)->after('payment_status');
            }
        });

        // 4. Create item_recipes (BOM) table
        Schema::create('item_recipes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('item_id')->constrained('items')->cascadeOnDelete();
            $table->foreignId('item_variation_id')->nullable()->constrained('item_variations')->cascadeOnDelete();
            $table->foreignId('inventory_id')->constrained('inventories')->cascadeOnDelete();
            $table->decimal('quantity', 15, 4)->default(0);
            $table->string('unit', 60); // KG, Gram, Liter, ML, PCS
            $table->timestamps();

            $table->index(['item_id', 'item_variation_id']);
        });

        // 5. Create expenses table
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->constrained('branches')->cascadeOnDelete();
            $table->string('name', 190);
            $table->string('category', 100);
            $table->decimal('amount', 15, 2)->default(0);
            $table->date('date');
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['branch_id', 'date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('expenses');
        Schema::dropIfExists('item_recipes');

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('is_stock_deducted');
        });

        Schema::table('item_variations', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });

        Schema::table('items', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropColumn(['purchase_price', 'purchase_quantity', 'supplier']);
        });
    }
};
