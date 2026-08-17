<?php

use App\Enums\Role;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private array $expensePermissions = [
        ['title' => 'Expenses', 'name' => 'expenses', 'url' => 'expenses', 'parent' => 0],
        ['title' => 'Expenses Create', 'name' => 'expenses_create', 'url' => 'expenses/create'],
        ['title' => 'Expenses Edit', 'name' => 'expenses_edit', 'url' => 'expenses/edit'],
        ['title' => 'Expenses Delete', 'name' => 'expenses_delete', 'url' => 'expenses/delete'],
        ['title' => 'Expenses Show', 'name' => 'expenses_show', 'url' => 'expenses/show'],
    ];

    private array $reportPermissions = [
        ['title' => 'Inventory Reports', 'name' => 'inventory-reports', 'url' => 'inventory-reports', 'parent' => 0],
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->insertPermissions();
        $this->insertMenus();
        $this->assignRolePermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $allPermNames = array_merge(
            array_column($this->expensePermissions, 'name'),
            array_column($this->reportPermissions, 'name')
        );

        $permissionIds = DB::table('permissions')
            ->whereIn('name', $allPermNames)
            ->pluck('id')
            ->all();

        if (!empty($permissionIds)) {
            DB::table('role_has_permissions')->whereIn('permission_id', $permissionIds)->delete();
            DB::table('permissions')->whereIn('id', $permissionIds)->delete();
        }

        DB::table('menus')->whereIn('url', ['expenses', 'inventory-reports'])->delete();
    }

    private function insertPermissions(): void
    {
        // 1. Expenses Permissions
        $expenseParent = DB::table('permissions')->where('name', 'expenses')->first();
        if (!$expenseParent) {
            $expenseParentId = DB::table('permissions')->insertGetId([
                'title'      => 'Expenses',
                'name'       => 'expenses',
                'guard_name' => 'sanctum',
                'url'        => 'expenses',
                'parent'     => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $expenseParentId = (int) $expenseParent->id;
        }

        foreach ($this->expensePermissions as $permission) {
            if ($permission['name'] === 'expenses') {
                continue;
            }

            $exists = DB::table('permissions')->where('name', $permission['name'])->exists();
            if (!$exists) {
                DB::table('permissions')->insert([
                    'title'      => $permission['title'],
                    'name'       => $permission['name'],
                    'guard_name' => 'sanctum',
                    'url'        => $permission['url'],
                    'parent'     => $expenseParentId,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        }

        // 2. Inventory Reports Permissions
        $reportParent = DB::table('permissions')->where('name', 'inventory-reports')->first();
        if (!$reportParent) {
            DB::table('permissions')->insert([
                'title'      => 'Inventory Reports',
                'name'       => 'inventory-reports',
                'guard_name' => 'sanctum',
                'url'        => 'inventory-reports',
                'parent'     => 0,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function insertMenus(): void
    {
        // 1. Expenses menu (placed under Accounts / same parent as Inventory)
        $inventoryMenu = DB::table('menus')->where('url', 'inventory')->first();
        $accountsParentId = $inventoryMenu ? $inventoryMenu->parent : 0;

        $exists = DB::table('menus')->where('url', 'expenses')->exists();
        if (!$exists) {
            DB::table('menus')->insert([
                'name'       => 'Expenses',
                'language'   => 'expenses',
                'url'        => 'expenses',
                'icon'       => 'lab lab-transactions',
                'status'     => 1,
                'parent'     => $accountsParentId,
                'type'       => 1,
                'priority'   => 110,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // 2. Inventory Reports menu (placed under Reports parent menu)
        $reportsMenu = DB::table('menus')->where('url', '#')->where('language', 'reports')->first();
        $reportsParentId = $reportsMenu ? $reportsMenu->id : 0;

        $reportExists = DB::table('menus')->where('url', 'inventory-reports')->exists();
        if (!$reportExists) {
            DB::table('menus')->insert([
                'name'       => 'P&L Report',
                'language'   => 'p_l_report',
                'url'        => 'inventory-reports',
                'icon'       => 'lab lab-items-report',
                'status'     => 1,
                'parent'     => $reportsParentId,
                'type'       => 1,
                'priority'   => 120,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    private function assignRolePermissions(): void
    {
        $map = [
            Role::ADMIN          => [
                'expenses', 'expenses_create', 'expenses_edit', 'expenses_delete', 'expenses_show',
                'inventory-reports'
            ],
            Role::BRANCH_MANAGER => [
                'expenses', 'expenses_create', 'expenses_edit', 'expenses_delete', 'expenses_show',
                'inventory-reports'
            ],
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
