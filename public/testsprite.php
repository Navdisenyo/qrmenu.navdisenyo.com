<?php
$cmd = 'cd ' . __DIR__ . '/.. && nohup /usr/bin/node /home/navdisenyo/.npm/_npx/8ddf6bea01b2519d/node_modules/@testsprite/testsprite-mcp/dist/index.js generateCodeAndExecute > ' . __DIR__ . '/testsprite_output.log 2>&1 & echo $!';
$pid = exec($cmd);
echo "Started testsprite in background with PID: " . $pid;
