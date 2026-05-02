<?php
if (($_GET['token'] ?? '') !== 'COOKR_SETUP_TOKEN_2026') { http_response_code(403); exit('Forbidden'); }
header('Content-Type: text/plain; charset=utf-8');

chdir(__DIR__ . '/..');
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

echo "Laravel által olvasott DB konfig:\n";
echo "  host: " . config('database.connections.mysql.host') . "\n";
echo "  database: " . config('database.connections.mysql.database') . "\n";
echo "  username: " . config('database.connections.mysql.username') . "\n";
echo "  password: '" . config('database.connections.mysql.password') . "'\n";
echo "  password length: " . strlen(config('database.connections.mysql.password')) . " (várt: 20)\n\n";

echo "env() közvetlenül:\n";
echo "  DB_PASSWORD: '" . env('DB_PASSWORD') . "'\n";
echo "  DB_PASSWORD length: " . strlen(env('DB_PASSWORD')) . "\n\n";

echo ".env fájl tartalmas sorok:\n";
foreach (file(base_path('.env'), FILE_IGNORE_NEW_LINES) as $line) {
    if (preg_match('/^DB_/', $line)) {
        echo "  " . $line . "\n";
    }
}

echo "\n--- PDO közvetlen kapcsolat tesztelése ---\n";
$variants = [
    'Tj9mjUR#3wLTCxXYS1Z4',  // ahogy a chat-ben kaptuk
    config('database.connections.mysql.password'),  // amit a Laravel lát
];
foreach ($variants as $i => $pass) {
    echo "Teszt " . ($i+1) . " (jelszó hossza: " . strlen($pass) . "): ";
    try {
        $pdo = new PDO('mysql:host=localhost;dbname=rh68307_cookr', 'rh68307_cookruser', $pass);
        echo "✓ SIKERES\n";
    } catch (\PDOException $e) {
        echo "✗ " . $e->getMessage() . "\n";
    }
}
