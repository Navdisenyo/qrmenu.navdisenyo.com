<?php

namespace Database\Seeders;

use App\Libraries\AppLibrary;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Enums\Role as EnumRole;

class ItemCategoryPermissionSeeder extends Seeder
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
                'title' => 'Item Categories',
                'name' => 'item_categories',
                'guard_name' => 'sanctum',
                'url' => 'item-categories',
                'created_at' => now(),
                'updated_at' => now(),
                'children' => [
                    [
                        'title' => 'Item Categories Create',
                        'name' => 'item_categories_create',
                        'guard_name' => 'sanctum',
                        'url' => 'item-categories/create',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Item Categories Edit',
                        'name' => 'item_categories_edit',
                        'guard_name' => 'sanctum',
                        'url' => 'item-categories/edit',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Item Categories Delete',
                        'name' => 'item_categories_delete',
                        'guard_name' => 'sanctum',
                        'url' => 'item-categories/delete',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ],
                    [
                        'title' => 'Item Categories Show',
                        'name' => 'item_categories_show',
                        'guard_name' => 'sanctum',
                        'url' => 'item-categories/show',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]
                ]
            ]
        ];

        // Insert new permissions
        $permissionsArray = AppLibrary::associativeToNumericArrayBuilder($permissions);

        // Use firstOrCreate to prevent duplicates if seeder is run multiple times
        foreach ($permissionsArray as $perm) {
            Permission::firstOrCreate(
                ['name' => $perm['name'], 'guard_name' => $perm['guard_name']],
                $perm
            );
        }

        // Add this permission to Admin role by default
        $adminRole = Role::find(EnumRole::ADMIN);
        if ($adminRole) {
            $adminPermissions = Permission::whereIn('name', [
                'item_categories',
                'item_categories_create',
                'item_categories_edit',
                'item_categories_delete',
                'item_categories_show'
            ])->get();
            $adminRole->givePermissionTo($adminPermissions);
        }
    }
}
