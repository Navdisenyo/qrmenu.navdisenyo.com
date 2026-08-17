<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$kernel->bootstrap();

echo "Sessions: " . \Illuminate\Support\Facades\DB::table('table_sessions')->count() . "\n";
echo json_encode(\Illuminate\Support\Facades\DB::table('table_sessions')->get());
