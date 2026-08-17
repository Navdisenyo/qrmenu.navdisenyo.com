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
        if (!Schema::hasColumn('items', 'online_price')) {
            Schema::table('items', function (Blueprint $table) {
                $table->decimal('online_price', 13, 6)->nullable()->after('price');
            });
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        if (Schema::hasColumn('items', 'online_price')) {
            Schema::table('items', function (Blueprint $table) {
                $table->dropColumn('online_price');
            });
        }
    }
};
