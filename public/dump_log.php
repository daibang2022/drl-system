<?php
$logFile = __DIR__ . '/../storage/logs/laravel.log';
if (!file_exists($logFile)) {
    echo "Log file not found.";
    exit;
}
$content = file_get_contents($logFile);
$len = strlen($content);
$start = max(0, $len - 10000);
$tail = substr($content, $start);
file_put_contents(__DIR__ . '/last_log.txt', $tail);
echo "Log saved to public/last_log.txt";
