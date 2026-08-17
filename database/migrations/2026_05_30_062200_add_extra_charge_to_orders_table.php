<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        if (!Schema::hasColumn('orders', 'extra_charge')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->decimal('extra_charge', 19, 6)->nullable()->default(0)->after('delivery_charge');
            });
        }
    }

    public function down()
    {
        if (Schema::hasColumn('orders', 'extra_charge')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropColumn('extra_charge');
            });
        }
    }
};
