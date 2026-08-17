<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

return new class extends Migration {
    public function up(): void
    {
        $permissions = [
            ['title' => 'Inventory Wastage', 'name' => 'inventory_wastage', 'url' => '', 'guard_name' => 'sanctum'],
            ['title' => 'Wastage Report', 'name' => 'inventory_wastage_report', 'url' => 'wastage-report', 'guard_name' => 'sanctum'],
        ];

        // Ensure stale web ones are gone
        \Illuminate\Support\Facades\DB::table('permissions')
            ->whereIn('name', ['inventory_wastage', 'inventory_wastage_report'])
            ->where('guard_name', 'web')
            ->delete();

        foreach ($permissions as $permission) {
            $exists = \Illuminate\Support\Facades\DB::table('permissions')->where('name', $permission['name'])->exists();
            if (!$exists) {
                $parentId = 0;

                // If it's a report, optionally put it under "Reports"
                if ($permission['name'] === 'inventory_wastage_report') {
                    $parent = \Illuminate\Support\Facades\DB::table('permissions')->where('name', 'reports')->first();
                    $parentId = $parent ? $parent->id : 0;
                } else {
                    // For the main wastage feature, put it under inventory
                    $parent = \Illuminate\Support\Facades\DB::table('permissions')->where('name', 'inventory')->first();
                    $parentId = $parent ? $parent->id : 0;
                }

                \Illuminate\Support\Facades\DB::table('permissions')->insert([
                    'title' => $permission['title'],
                    'name' => $permission['name'],
                    'guard_name' => 'sanctum',
                    'url' => $permission['url'],
                    'parent' => $parentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // ADD TO MENUS TABLE SO VUE FINDS IT
        $reportsMenu = \Illuminate\Support\Facades\DB::table('menus')->where('url', '#')->where('name', 'Reports')->first();
        if ($reportsMenu) {
            $exists = \Illuminate\Support\Facades\DB::table('menus')->where('url', 'wastage-report')->exists();
            if (!$exists) {
                \Illuminate\Support\Facades\DB::table('menus')->insert([
                    'name' => 'Wastage Report',
                    'language' => 'wastage_report',
                    'url' => 'wastage-report',
                    'icon' => 'lab lab-sales-report',
                    'status' => 1,
                    'parent' => $reportsMenu->id,
                    'type' => 1,
                    'priority' => 100,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // Give to Admin and Branch Manager dynamically
        $adminRole = \Illuminate\Support\Facades\DB::table('roles')->where('name', 'Admin')->first();
        $managerRole = \Illuminate\Support\Facades\DB::table('roles')->where('name', 'Branch Manager')->first();

        $roles = [];
        if ($adminRole)
            $roles[] = $adminRole->id;
        if ($managerRole)
            $roles[] = $managerRole->id;

        foreach (['inventory_wastage', 'inventory_wastage_report'] as $pName) {
            $permissionId = \Illuminate\Support\Facades\DB::table('permissions')->where('name', $pName)->value('id');
            if ($permissionId) {
                foreach ($roles as $roleId) {
                    $exists = \Illuminate\Support\Facades\DB::table('role_has_permissions')
                        ->where('permission_id', $permissionId)
                        ->where('role_id', $roleId)
                        ->exists();

                    if (!$exists) {
                        \Illuminate\Support\Facades\DB::table('role_has_permissions')->insert([
                            'permission_id' => $permissionId,
                            'role_id' => $roleId,
                        ]);
                    }
                }
            }
        }

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        $permissionIds = \Illuminate\Support\Facades\DB::table('permissions')
            ->whereIn('name', ['inventory_wastage', 'inventory_wastage_report'])
            ->pluck('id')
            ->all();

        if (!empty($permissionIds)) {
            \Illuminate\Support\Facades\DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            \Illuminate\Support\Facades\DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }

        \Illuminate\Support\Facades\DB::table('menus')->where('url', 'wastage-report')->delete();

        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
