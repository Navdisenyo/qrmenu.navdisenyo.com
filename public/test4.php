<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

echo "DB: " . \Illuminate\Support\Facades\DB::connection()->getDatabaseName() . "\n";
echo "Count: " . \Illuminate\Support\Facades\DB::table('orders')->count() . "\n";
echo "DUMP: " . json_encode(\Illuminate\Support\Facades\DB::table('orders')->orderBy('id', 'desc')->take(2)->get()) . "\n";
