<?php
$lock = __DIR__ . '/../testsprite_tests/tmp/execution.lock';
if (file_exists($lock)) {
    $data = json_decode(file_get_contents($lock), true);
    if (isset($data['pid'])) {
        $alive = posix_kill($data['pid'], 0);
        echo "PID {$data['pid']} is " . ($alive ? "ALIVE" : "DEAD");
    } else {
        echo "Lock exists but no PID inside.";
    }
} else {
    echo "Lock DELETED (tests might have finished).";
}
