<?php
echo tailLog();
function tailLog()
{
    $file = '/home/navdisenyo/menu/storage/logs/laravel.log';
    if (!file_exists($file))
        return "No log file";
    $lines = file($file);
    return implode("", array_slice($lines, -150));
}
