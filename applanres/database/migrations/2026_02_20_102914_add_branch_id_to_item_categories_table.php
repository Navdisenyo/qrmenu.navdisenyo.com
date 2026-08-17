<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Dipokhalder\Settings\Facades\Settings;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('item_categories', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable()->after('id')->index();
        });

        $defaultBranchId = (int) (Settings::group('site')->get('site_default_branch') ?? 1);
        DB::table('item_categories')->whereNull('branch_id')->update(['branch_id' => $defaultBranchId]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('item_categories', function (Blueprint $table) {
            $table->dropColumn('branch_id');
        });
    }
};
