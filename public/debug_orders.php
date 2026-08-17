<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

echo "DB: " . env('DB_DATABASE') . "\n";
echo "Count: " . \Illuminate\Support\Facades\DB::table('orders')->count() . "\n";
echo "SQL: " . \Illuminate\Support\Facades\DB::table('table_sessions')->count() . "\n";
