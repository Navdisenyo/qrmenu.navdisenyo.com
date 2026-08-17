<?php

namespace Database\Seeders;

use App\Libraries\AppLibrary;
use App\Models\Menu;
use Illuminate\Database\Seeder;

class MenuItemCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */
    public function run()
    {
        // Clean up old broken URL from previous attempt
        Menu::where('url', 'item-categories')->delete();

        // Ensure Dashboard is first (Priority 10)
        Menu::where('url', 'dashboard')->update(['priority' => 10]);

        $menuData = [
            'name' => 'Categories',
            'language' => 'categories',
            'url' => 'settings/item-categories/list',
            'icon' => 'lab lab-item-categories',
            'priority' => 20,
            'status' => 1,
            'parent' => 0
        ];

        $existing = Menu::where('url', 'settings/item-categories/list')->first();
        if ($existing) {
            Menu::where('id', $existing->id)->update($menuData);
            return;
        }

        $menuData['created_at'] = now();
        $menuData['updated_at'] = now();

        Menu::insert([$menuData]);
    }
}
