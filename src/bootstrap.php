<?php
declare(strict_types=1);
define('ROOT', dirname(__DIR__));

$envFile = ROOT . '/.env';
if (is_file($envFile)) {
    foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
        if ($line[0] === '#' || !str_contains($line, '=')) continue;
        [$k, $v] = explode('=', $line, 2);
        $_ENV[trim($k)] = trim($v, " \t\"'");
    }
}
// Populate known settings from the process environment (Render/Docker) when PHP's
// variables_order does not include environment variables in $_ENV.
foreach (['APP_NAME', 'APP_ENV', 'APP_URL', 'RENDER_EXTERNAL_URL', 'DATABASE_URL', 'DB_HOST', 'DB_PORT', 'DB_NAME', 'DB_USER', 'DB_PASS', 'DB_SSLMODE'] as $key) {
    $value = getenv($key);
    if (!isset($_ENV[$key]) && $value !== false) $_ENV[$key] = $value;
}
$GLOBALS['config'] = require ROOT . '/config/app.php';
if ($GLOBALS['config']['env'] !== 'production') { ini_set('display_errors', '1'); error_reporting(E_ALL); }

require ROOT . '/src/helpers.php';
require ROOT . '/src/Database.php';
require ROOT . '/src/Auth.php';

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (strtolower($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => $isHttps]);
session_start();
