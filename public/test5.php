<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Http\Kernel::class);
$response = $kernel->handle(
    $request = Illuminate\Http\Request::capture()
);

$order = new App\Models\Order([
    'id' => 1,
    'order_serial_no' => '123',
    'status' => 1,
    'total' => 10,
    'user_id' => 9999
]);

$resource = new App\Http\Resources\OrderResource($order);
try {
    echo json_encode($resource->resolve());
} catch (\Throwable $e) {
    echo "ERROR: " . $e->getMessage() . " at " . $e->getFile() . ":" . $e->getLine();
}
