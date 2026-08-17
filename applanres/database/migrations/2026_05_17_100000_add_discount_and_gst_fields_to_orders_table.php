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
            $table->string('discount_type')->nullable()->after('discount');
            $table->decimal('discount_value', 19, 6)->nullable()->after('discount_type');
            $table->decimal('sgst', 19, 6)->nullable()->default(0)->after('total_tax');
            $table->decimal('cgst', 19, 6)->nullable()->default(0)->after('sgst');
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
            $table->dropColumn(['discount_type', 'discount_value', 'sgst', 'cgst']);
        });
    }
};
