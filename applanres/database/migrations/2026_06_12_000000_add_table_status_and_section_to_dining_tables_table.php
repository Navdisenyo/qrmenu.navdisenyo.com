<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Models\Menu;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Add table_status and section columns to dining_tables
        Schema::table('dining_tables', function (Blueprint $table) {
            if (!Schema::hasColumn('dining_tables', 'table_status')) {
                $table->string('table_status')->default('available')->after('status');
            }
            if (!Schema::hasColumn('dining_tables', 'section')) {
                $table->string('section')->nullable()->default('Main Hall')->after('table_status');
            }
        });

        // 2. Create 'table-map' permission
        $permissionName = 'table-map';
        $permission = Permission::where('name', $permissionName)->first();
        if (!$permission) {
            $permission = new Permission();
            $permission->name = $permissionName;
            $permission->guard_name = 'sanctum';
            $permission->title = 'Table Map';
            $permission->url = 'table-map';
            $permission->save();
        }

        // Assign permission to Roles: Admin (1), Waiter (3), Branch Manager (5), POS Operator (6), Stuff (7)
        $roleIds = [1, 3, 5, 6, 7];
        foreach ($roleIds as $roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $role->givePermissionTo($permission);
            }
        }

        // 3. Find Items parent menu to add Table Map menu item
        $parentMenu = Menu::where('url', 'items')->first();
        if ($parentMenu) {
            $menu = Menu::where('url', 'table-map')->first();
            if (!$menu) {
                $menu = new Menu();
                $menu->url = 'table-map';
                $menu->name = 'Table Map';
                $menu->language = 'table_map';
                $menu->icon = 'lab lab-dining-table';
                $menu->parent = $parentMenu->id;
                $menu->priority = 95;
                $menu->status = 1;
                $menu->save();
            } else {
                $menu->parent = $parentMenu->id;
                $menu->save();
            }
        }

        // 4. Hide Dining Tables menu item
        Menu::where('url', 'dining-tables')->delete();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // 1. Remove columns
        Schema::table('dining_tables', function (Blueprint $table) {
            if (Schema::hasColumn('dining_tables', 'table_status')) {
                $table->dropColumn('table_status');
            }
            if (Schema::hasColumn('dining_tables', 'section')) {
                $table->dropColumn('section');
            }
        });

        // 2. Remove menu
        Menu::where('url', 'table-map')->delete();

        // 3. Remove permission
        $permission = Permission::where('name', 'table-map')->first();
        if ($permission) {
            $roleIds = [1, 3, 5, 6, 7];
            foreach ($roleIds as $roleId) {
                $role = Role::find($roleId);
                if ($role) {
                    $role->revokePermissionTo($permission);
                }
            }
            $permission->delete();
        }
    }
};
