<?php
header('Content-Type: text/plain');
$output = [];
$return_var = 0;
exec("export PATH=/usr/bin:/bin:/usr/local/bin && cd " . escapeshellarg(realpath(__DIR__ . '/..')) . " && npm run build 2>&1", $output, $return_var);
echo "Exit code: " . $return_var . "\n";
echo "Output:\n" . implode("\n", $output);
