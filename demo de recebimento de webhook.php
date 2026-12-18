<?php
date_default_timezone_set('America/Sao_Paulo');

ini_set('display_errors',1);
ini_set('display_startup_errors',1);
error_reporting(E_ALL);

$raw = file_get_contents('php://input');
$headers = getallheaders();

$ip = $_SERVER['REMOTE_ADDR'];
$port = $_SERVER['REMOTE_PORT'];
$hostname = gethostbyaddr($ip);

$timestamp = date('Y-m-d H:i:s');

$logFile = __DIR__ . '/webhook_log.txt';

file_put_contents(
    $logFile,
    "[$timestamp]\n" .
    "METHOD: " . $_SERVER['REQUEST_METHOD'] . "\n" .
    "IP: " . $ip . "\n" .
    "PORT: " . $port . "\n" .
    "HOSTNAME: " . $hostname . "\n" .
    "HEADERS:\n" . print_r($headers, true) . "\n" .
    "RAW:\n" . $raw . "\n\n" .
    str_repeat('=', 50) . "\n\n",
    FILE_APPEND
);

http_response_code(200);
echo "OK";
?>