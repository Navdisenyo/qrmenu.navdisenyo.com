<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'pricing_type')) {
                $table->string('pricing_type')->nullable()->after('delivery_provider');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (!Schema::hasColumn('order_items', 'original_price')) {
                $table->decimal('original_price', 13, 6)->nullable()->after('price');
            }
            if (!Schema::hasColumn('order_items', 'billed_price')) {
                $table->decimal('billed_price', 13, 6)->nullable()->after('original_price');
            }
            if (!Schema::hasColumn('order_items', 'online_price_used')) {
                $table->boolean('online_price_used')->default(false)->after('billed_price');
            }
        });
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Schema::table('orders', function (Blueprint $table) {
            if (Schema::hasColumn('orders', 'pricing_type')) {
                $table->dropColumn('pricing_type');
            }
        });

        Schema::table('order_items', function (Blueprint $table) {
            if (Schema::hasColumn('order_items', 'original_price')) {
                $table->dropColumn('original_price');
            }
            if (Schema::hasColumn('order_items', 'billed_price')) {
                $table->dropColumn('billed_price');
            }
            if (Schema::hasColumn('order_items', 'online_price_used')) {
                $table->dropColumn('online_price_used');
            }
        });
    }
};
