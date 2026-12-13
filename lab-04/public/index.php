<?php
declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Database\Connection;
use App\Http\Kernel;
use App\Http\Session;
use App\Repository\PdoStartupRepository;
use App\Repository\PdoUserRepository;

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

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
session_start();

$connection = Connection::fromEnv();
$kernel = new Kernel(
    new PdoStartupRepository($connection),
    new Session($_SESSION),
    null,
    new PdoUserRepository($connection),
);
$path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$response = $kernel->handle($_SERVER['REQUEST_METHOD'] ?? 'GET', $path, $_GET, $_POST);

http_response_code($response[0]);
header('Content-Type: ' . $response[1]);
foreach ($response[3] ?? [] as $name => $value) {
    header($name . ': ' . $value);
}
echo $response[2];
