<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $inventoryPermissions = [
        ['title' => 'Inventory', 'name' => 'inventory', 'url' => 'inventory', 'parent' => 0],
        ['title' => 'Inventory Create', 'name' => 'inventory_create', 'url' => 'inventory/create'],
        ['title' => 'Inventory Edit', 'name' => 'inventory_edit', 'url' => 'inventory/edit'],
        ['title' => 'Inventory Delete', 'name' => 'inventory_delete', 'url' => 'inventory/delete'],
        ['title' => 'Inventory Show', 'name' => 'inventory_show', 'url' => 'inventory/show'],
        ['title' => 'Inventory Stock Update', 'name' => 'inventory_stock_update', 'url' => 'inventory/stock-update'],
        ['title' => 'Inventory Use', 'name' => 'inventory_use', 'url' => 'inventory/use'],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->insertPermissions();
        $this->insertMenu();
        $this->assignRolePermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $permissionIds = DB::table('permissions')
            ->whereIn('name', array_column($this->inventoryPermissions, 'name'))
            ->pluck('id')
            ->all();

        if (!empty($permissionIds)) {
            DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }

        DB::table('menus')->where('url', 'inventory')->delete();
    }

    private function insertPermissions(): void
    {
        $parentPermission = DB::table('permissions')->where('name', 'inventory')->first();

        if (!$parentPermission) {
            $parentId = DB::table('permissions')->insertGetId([
                'title'      => 'Inventory',
                'name'       => 'inventory',
                'guard_name' => 'sanctum',
                'url'        => 'inventory',
                'parent'     => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $parentId = (int) $parentPermission->id;
        }

        foreach ($this->inventoryPermissions as $permission) {
            if ($permission['name'] === 'inventory') {
                continue;
            }

            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            if (!$exists) {
                DB::table('permissions')->insert([
                    'title'      => $permission['title'],
                    'name'       => $permission['name'],
                    'guard_name' => 'sanctum',
                    'url'        => $permission['url'],
                    'parent'     => $parentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }
    }

    private function insertMenu(): void
    {
        $exists = DB::table('menus')->where('url', 'inventory')->exists();
        if (!$exists) {
            DB::table('menus')->insert([
                'name'       => 'Inventory',
                'language'   => 'inventory',
                'url'        => 'inventory',
                'icon'       => 'lab lab-item',
                'status'     => 1,
                'parent'     => 0,
                'type'       => 1,
                'priority'   => 100,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function assignRolePermissions(): void
    {
        $map = [
            Role::ADMIN          => ['inventory', 'inventory_create', 'inventory_edit', 'inventory_delete', 'inventory_show', 'inventory_stock_update', 'inventory_use'],
            Role::BRANCH_MANAGER => ['inventory', 'inventory_show', 'inventory_create', 'inventory_edit', 'inventory_delete', 'inventory_stock_update', 'inventory_use'],
            Role::STUFF          => ['inventory', 'inventory_create', 'inventory_edit', 'inventory_show', 'inventory_stock_update'],
            Role::CHEF           => ['inventory', 'inventory_show', 'inventory_use'],
        ];

        foreach ($map as $roleId => $permissionNames) {
            if (!DB::table('roles')->where('id', $roleId)->exists()) {
                continue;
            }

            $permissionIds = DB::table('permissions')
                ->whereIn('name', $permissionNames)
                ->pluck('id')
                ->all();

            foreach ($permissionIds as $permissionId) {
                $exists = DB::table('role_has_permissions')
                    ->where('permission_id', $permissionId)
                    ->where('role_id', $roleId)
                    ->exists();

                if (!$exists) {
                    DB::table('role_has_permissions')->insert([
                        'permission_id' => $permissionId,
                        'role_id'       => $roleId,
                    ]);
                }
            }
        }
    }
};
