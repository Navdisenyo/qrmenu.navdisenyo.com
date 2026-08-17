<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Menu;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Add permissions
        $permissions = [
            ['name' => 'online-sale-report', 'guard_name' => 'sanctum'],
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate($permission);
        }

        // Assign to Admin and Branch Manager
        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo('online-sale-report');
        }

        $branchManagerRole = Role::where('name', 'Branch Manager')->where('guard_name', 'sanctum')->first();
        if ($branchManagerRole) {
            $branchManagerRole->givePermissionTo('online-sale-report');
        }

        // 2. Add menu
        $reportsMenu = Menu::where('language', 'reports')->first();

        if ($reportsMenu) {
            $exists = Menu::where('url', 'online-sale-report')->exists();
            if (!$exists) {
                Menu::insert([
                    'parent' => $reportsMenu->id,
                    'name' => 'Online Sale',
                    'language' => 'online_sale',
                    'url' => 'online-sale-report',
                    'icon' => 'lab lab-sales-report',
                    'priority' => 100,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     *
     * @return void
     */
    public function down()
    {
        Menu::where('url', 'online-sale-report')->delete();
        
        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        if ($adminRole) {
            $adminRole->revokePermissionTo('online-sale-report');
        }

        $branchManagerRole = Role::where('name', 'Branch Manager')->where('guard_name', 'sanctum')->first();
        if ($branchManagerRole) {
            $branchManagerRole->revokePermissionTo('online-sale-report');
        }

        Permission::where('name', 'online-sale-report')->delete();
    }
};
