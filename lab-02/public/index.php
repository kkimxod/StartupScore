<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database\Connection;
use App\Http\Kernel;
use App\Repository\PdoStartupRepository;

$envFile = __DIR__ . '/../.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if (str_starts_with(trim($line), '#') || !str_contains($line, '=')) {
            continue;
        }
        [$name, $value] = explode('=', $line, 2);
        putenv(trim($name) . '=' . trim($value));
    }
}

$kernel = new Kernel(new PdoStartupRepository(Connection::fromEnv()));
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
[$status, $type, $body] = $kernel->handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $path, $_GET);

http_response_code($status);
header('Content-Type: ' . $type);
echo $body;
