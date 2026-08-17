<?php

namespace Database\Seeders;

use App\Models\Menu;
use Illuminate\Database\Seeder;

class TableSessionMenuSeeder extends Seeder
{
    public function run()
    {
        $parent = Menu::where('url', '#')->where('name', 'Pos & Orders')->first();
        if ($parent) {
            $exists = Menu::where('url', 'table-sessions')->exists();
            if (!$exists) {
                Menu::insert([
                    'name' => 'Table Sessions',
                    'language' => 'table_sessions',
                    'url' => 'table-sessions',
                    'icon' => 'lab lab-reserve-line',
                    'parent' => $parent->id,
                    'priority' => 100,
                    'status' => 1,
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                echo "Table Sessions menu added to parent ID: " . $parent->id . "\n";
            } else {
                echo "Table Sessions menu already exists.\n";
            }
        } else {
            echo "Pos & Orders parent not found!\n";
        }
    }
}
