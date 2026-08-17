<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

echo "Users: " . \Illuminate\Support\Facades\DB::table('users')->count() . "\n";
echo "Items: " . \Illuminate\Support\Facades\DB::table('items')->count() . "\n";
