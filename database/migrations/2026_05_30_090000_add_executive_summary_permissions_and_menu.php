<?php

use Illuminate\Database\Migrations\Migration;
use App\Models\Menu;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * @return void
     */
    public function up()
    {
        // 1. Add permission
        $permissionName = 'executive-summary';
        $permission = Permission::firstOrCreate(['name' => $permissionName, 'guard_name' => 'sanctum']);
        $permission->url = 'executive-summary';
        $permission->save();

        // Assign to Admin and Branch Manager roles
        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        if ($adminRole) {
            $adminRole->givePermissionTo($permissionName);
        }

        $branchManagerRole = Role::where('name', 'Branch Manager')->where('guard_name', 'sanctum')->first();
        if ($branchManagerRole) {
            $branchManagerRole->givePermissionTo($permissionName);
        }

        // 2. Add menu item under "Reports"
        $reportsMenu = Menu::where('language', 'reports')->first();

        if ($reportsMenu) {
            $exists = Menu::where('url', 'executive-summary')->exists();
            if (!$exists) {
                Menu::insert([
                    'parent' => $reportsMenu->id,
                    'name' => 'Executive Summary',
                    'language' => 'executive_sales_summary',
                    'url' => 'executive-summary',
                    'icon' => 'lab lab-sales-report',
                    'priority' => 110,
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
        Menu::where('url', 'executive-summary')->delete();
        
        $permissionName = 'executive-summary';

        $adminRole = Role::where('name', 'Admin')->where('guard_name', 'sanctum')->first();
        if ($adminRole) {
            $adminRole->revokePermissionTo($permissionName);
        }

        $branchManagerRole = Role::where('name', 'Branch Manager')->where('guard_name', 'sanctum')->first();
        if ($branchManagerRole) {
            $branchManagerRole->revokePermissionTo($permissionName);
        }

        Permission::where('name', $permissionName)->delete();
    }
};
