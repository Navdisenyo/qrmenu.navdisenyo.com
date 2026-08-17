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
        // 1. Create permission
        $permissionName = 'cancel-report';
        $permission = Permission::where('name', $permissionName)->first();
        if (!$permission) {
            $permission = new Permission();
            $permission->name = $permissionName;
            $permission->guard_name = 'sanctum';
            $permission->title = 'Cancel Report';
            $permission->url = 'cancel-report';
            $permission->save();
        }

        // Assign to Roles: Admin (1), Branch Manager (5), Stuff (7), Waiter (3), POS Operator (6)
        $roleIds = [1, 3, 5, 6, 7];
        foreach ($roleIds as $roleId) {
            $role = Role::find($roleId);
            if ($role) {
                $role->givePermissionTo($permission);
            }
        }

        // 2. Find Reports parent menu
        $parentMenu = Menu::where('name', 'Reports')->where('url', '#')->first();
        if ($parentMenu) {
            $menu = Menu::where('url', 'cancel-report')->first();
            if (!$menu) {
                $menu = new Menu();
                $menu->url = 'cancel-report';
                $menu->name = 'Cancel Report';
                $menu->language = 'cancel_report';
                $menu->icon = 'lab lab-items-report';
                $menu->parent = $parentMenu->id;
                $menu->priority = 110;
                $menu->status = 1;
                $menu->save();
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // Remove menu
        Menu::where('url', 'cancel-report')->delete();

        // Remove permission
        $permission = Permission::where('name', 'cancel-report')->first();
        if ($permission) {
            // Revoke from roles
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
