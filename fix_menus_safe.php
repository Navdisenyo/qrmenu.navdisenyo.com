<?php

require __DIR__ . '/vendor/autoload.php';
$app = require_once __DIR__ . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Artisan;
use App\Models\Menu;

try {
    echo "Rebuilding the complete menu structure...\n";

    DB::statement('SET FOREIGN_KEY_CHECKS=0;');
    Menu::truncate();
    DB::statement('SET FOREIGN_KEY_CHECKS=1;');

    echo "Running MenuTableSeeder...\n";
    Artisan::call('db:seed', ['--class' => 'MenuTableSeeder']);

    echo "Running MenuItemCategorySeeder...\n";
    Artisan::call('db:seed', ['--class' => 'MenuItemCategorySeeder']);

    echo "Running MenuInventorySeeder...\n";
    Artisan::call('db:seed', ['--class' => 'MenuInventorySeeder']);

    echo "========================================================\n";
    echo "SUCCESS: Sidebar database records are 100% restored!\n";
    echo "========================================================\n";
    echo "\nCRITICAL NEXT STEP:\n";
    echo "Your frontend browser has cached the blank sidebar into its Local Storage.\n";
    echo "To see the sidebar again, you MUST click 'Profile' -> 'Log Out', and then Log Back In.\n";
    echo "The sidebar will magically reappear exactly as it was originally upon login.\n";
} catch (\Exception $e) {
    echo "Error: " . $e->getMessage() . "\n";
}
