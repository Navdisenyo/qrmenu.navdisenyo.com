<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuInventorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // First delete any existing standalone inventory menus
        Menu::where('url', 'inventory')->delete();

        // Find the Accounts menu
        $accountsMenu = Menu::where('name', 'Accounts')->first();
        $parentId = $accountsMenu ? $accountsMenu->id : 0;

        $menuData = [
            'name' => 'Inventory',
            'language' => 'inventory',
            'url' => 'inventory',
            'icon' => 'lab lab-fill-cart',
            'priority' => 100, // It goes inside a parent, so priority within its own level
            'status' => 1,
            'parent' => $parentId
        ];

        $menuData['created_at'] = now();
        $menuData['updated_at'] = now();

        Menu::insert([$menuData]);
    }
}
