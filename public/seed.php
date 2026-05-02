<?php
if (($_GET['token'] ?? '') !== 'COOKR_SETUP_TOKEN_2026') { http_response_code(403); exit('Forbidden'); }
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(1800);
@ini_set('memory_limit', '512M');
error_reporting(E_ALL);
ini_set('display_errors', '1');

chdir(__DIR__ . '/..');
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

echo "==> php artisan db:seed --force\n";
$output = new Symfony\Component\Console\Output\BufferedOutput();
try {
    $exitCode = $kernel->call('db:seed', ['--force' => true], $output);
    echo $output->fetch();
    echo "    [exit: {$exitCode}]\n";
} catch (\Throwable $e) {
    echo $output->fetch();
    echo "    [EXCEPTION] " . get_class($e) . ": " . $e->getMessage() . "\n";
    echo "    File: " . $e->getFile() . ":" . $e->getLine() . "\n";
}

echo "\n--- DB statisztika ---\n";
try {
    $tables = ['users', 'recipes', 'ingredients', 'categories', 'kitchen_tools', 'units'];
    foreach ($tables as $t) {
        $count = \DB::table($t)->count();
        echo "  $t: $count sor\n";
    }
} catch (\Throwable $e) {
    echo "  hiba: " . $e->getMessage() . "\n";
}

@unlink(__FILE__);
echo "\nseed.php önmagát törli.\n";
