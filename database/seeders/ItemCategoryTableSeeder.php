<?php

namespace Database\Seeders;

use Dipokhalder\EnvEditor\EnvEditor;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\ItemCategory;
use Illuminate\Support\Str;
use App\Enums\Status;
use Dipokhalder\Settings\Facades\Settings;

class ItemCategoryTableSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * @return void
     */

    public array $categories = [
        'Appetizers',
        'Flame Grill Burgers',
        'Veggie & Plant Based Burgers',
        'Sandwich from the Grill',
        'Hot Chicken Entrees',
        'Beef Entrees',
        'Seafood Entrees',
        'House Special Salads',
        'Zoop Soups',
        'Side Orders',
        'Beverages'
    ];

    public function run()
    {
        $envService = new EnvEditor();
        $defaultBranchId = (int) (Settings::group('site')->get('site_default_branch') ?? 1);
        if ($envService->getValue('DEMO')) {
            foreach ($this->categories as $category) {
                $itemCategory = ItemCategory::create([
                    'branch_id'   => $defaultBranchId,
                    'name'        => $category,
                    'slug'        => Str::slug($category),
                    'description' => null,
                    'status'      => Status::ACTIVE,
                ]);

                if(file_exists(public_path('/images/seeder/item-category/' . strtolower(str_replace(' ', '_', $category)) . '.png'))) {
                    $itemCategory->addMedia(
                        public_path('/images/seeder/item-category/' . strtolower(str_replace(' ', '_', $category)) . '.png')
                    )->preservingOriginal()->toMediaCollection('item-category');
                }
            }
        }
    }
}
