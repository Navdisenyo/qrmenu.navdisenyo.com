<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Enums\Role as EnumRole;
use App\Libraries\AppLibrary;

class InventoryPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        $permissions = [
            [
                'title' => 'Inventory',
                'name' => 'inventory',
                'guard_name' => 'sanctum',
                'url' => 'inventory',
                'created_at' => now(),
                'updated_at' => now(),
                'children' => [
                    [
                        'title' => 'Inventory Create',
                        'name' => 'inventory_create',
                        'guard_name' => 'sanctum',
                        'url' => 'inventory/create',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Inventory Edit',
                        'name' => 'inventory_edit',
                        'guard_name' => 'sanctum',
                        'url' => 'inventory/edit',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Inventory Delete',
                        'name' => 'inventory_delete',
                        'guard_name' => 'sanctum',
                        'url' => 'inventory/delete',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Inventory Show',
                        'name' => 'inventory_show',
                        'guard_name' => 'sanctum',
                        'url' => 'inventory/show',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Inventory Stock Update',
                        'name' => 'inventory_stock_update',
                        'guard_name' => 'sanctum',
                        'url' => 'inventory/stock-update',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Inventory Use',
                        'name' => 'inventory_use',
                        'guard_name' => 'sanctum',
                        'url' => 'inventory/use',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                ]
            ]
        ];

        foreach ($permissions as $permissionData) {
            $children = $permissionData['children'] ?? [];
            unset($permissionData['children']);

            $permissionData['parent'] = 0;

            $parentPermission = Permission::updateOrCreate(
                ['name' => $permissionData['name'], 'guard_name' => $permissionData['guard_name']],
                $permissionData
            );

            foreach ($children as $child) {
                $child['parent'] = $parentPermission->id;
                Permission::updateOrCreate(
                    ['name' => $child['name'], 'guard_name' => $child['guard_name']],
                    $child
                );
            }
        }

        // Add this permission to Admin role by default
        $adminRole = Role::find(EnumRole::ADMIN);
        if ($adminRole) {
            $adminPermissions = Permission::whereIn('name', [
                'inventory',
                'inventory_create',
                'inventory_edit',
                'inventory_delete',
                'inventory_show',
                'inventory_stock_update',
                'inventory_use'
            ])->get();
            $adminRole->givePermissionTo($adminPermissions);
        }
    }
}
