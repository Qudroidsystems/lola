<?php
// One-off helper created by Claude to run "php artisan migrate". Safe to delete.
if (!in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true) || ($_GET['t'] ?? '') !== 'fa36ad5e5c3f9c62e19c07783b0b86aa') {
    http_response_code(404); exit;
}
ini_set('display_errors', '1'); error_reporting(E_ALL); header('Content-Type: text/plain');
try {
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
header('Content-Type: text/plain');
$kernel->call('migrate', ['--force' => true]);
echo $kernel->output();
$kernel->call('optimize:clear');
echo $kernel->output();
} catch (\Throwable $e) { echo get_class($e), ': ', $e->getMessage(), "\n", $e->getFile(), ':', $e->getLine(); }
