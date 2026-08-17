<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

$orders = \Illuminate\Support\Facades\DB::table('orders')->get();
echo "Orders in DB: " . count($orders) . "\n";
echo "Raw Orders: " . json_encode($orders) . "\n";
