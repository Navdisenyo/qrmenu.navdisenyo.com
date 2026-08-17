<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration {
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Find the 'Accounts' menu item
        $accountsMenu = DB::table('menus')->where('url', '#')->where('name', 'Accounts')->first();
        $inventoryMenu = DB::table('menus')->where('url', 'inventory')->first();

        if ($accountsMenu && $inventoryMenu) {
            DB::table('menus')
                ->where('id', $inventoryMenu->id)
                ->update([
                    'parent' => $accountsMenu->id,
                    'priority' => 90,
                ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $inventoryMenu = DB::table('menus')->where('url', 'inventory')->first();

        if ($inventoryMenu) {
            DB::table('menus')
                ->where('id', $inventoryMenu->id)
                ->update([
                    'parent' => 0,
                ]);
        }
    }
};
