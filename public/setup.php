<?php

/**
 * EGYSZER HASZNÁLATOS TELEPÍTŐ SCRIPT
 *
 * Hívás: https://api.cookr.hu/setup.php?token=COOKR_SETUP_TOKEN_2026
 *
 * Lefuttatja a Laravel telepítéséhez szükséges artisan parancsokat,
 * majd futás után önmagát törli. NE hagyd elérhetőnek!
 */

// --- 1) Token védelem ---
$expectedToken = 'COOKR_SETUP_TOKEN_2026';
$providedToken = $_GET['token'] ?? '';
if (!hash_equals($expectedToken, (string) $providedToken)) {
    http_response_code(403);
    exit('Forbidden');
}

// --- 2) Bootstrap a Laravel-be ---
chdir(__DIR__ . '/..');
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);

// Output mint sima text
header('Content-Type: text/plain; charset=utf-8');
@set_time_limit(300);
error_reporting(E_ALL);
ini_set('display_errors', '1');

function run(string $cmd, Illuminate\Contracts\Console\Kernel $kernel): void
{
    echo "==> php artisan {$cmd}\n";
    $output = new Symfony\Component\Console\Output\BufferedOutput();
    try {
        $exitCode = $kernel->call($cmd, [], $output);
        echo $output->fetch();
        echo "    [exit: {$exitCode}]\n\n";
    } catch (\Throwable $e) {
        echo $output->fetch();
        echo "    [EXCEPTION] " . get_class($e) . ": " . $e->getMessage() . "\n";
        echo "    File: " . $e->getFile() . ":" . $e->getLine() . "\n";
        if ($prev = $e->getPrevious()) {
            echo "    [Caused by] " . get_class($prev) . ": " . $prev->getMessage() . "\n";
        }
        echo "\n";
    }
}

// --- 3) Artisan parancsok (migrate ELŐSZÖR, mert a cache/session backend a DB) ---
run('config:clear', $kernel);
run('migrate --force', $kernel);
run('cache:clear', $kernel);
run('view:clear', $kernel);
run('storage:link', $kernel);
run('config:cache', $kernel);
run('route:cache', $kernel);
run('view:cache', $kernel);

// --- 4) Önmegsemmisítés ---
echo "==> setup.php önmagát törli...\n";
@unlink(__FILE__);
echo "Kész. Frissítsd az oldalt — 404-et kell kapnod.\n";
