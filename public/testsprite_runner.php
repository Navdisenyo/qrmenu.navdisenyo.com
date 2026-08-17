<?php
$cmd = "cd /home/navdisenyo/menu && env -i PATH=\"\$PATH\" node /home/navdisenyo/.npm/_npx/8ddf6bea01b2519d/node_modules/@testsprite/testsprite-mcp/dist/index.js generateCodeAndExecute > /home/navdisenyo/menu/public/testsprite_output.txt 2>&1 & echo $!";
exec($cmd, $output, $result_code);
echo "Background PID: " . implode("\n", $output) . "\n";
