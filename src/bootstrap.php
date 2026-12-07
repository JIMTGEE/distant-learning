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
$GLOBALS['config'] = require ROOT . '/config/app.php';
if ($GLOBALS['config']['env'] !== 'production') { ini_set('display_errors', '1'); error_reporting(E_ALL); }

require ROOT . '/src/helpers.php';
require ROOT . '/src/Database.php';
require ROOT . '/src/Auth.php';

session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax', 'secure' => !empty($_SERVER['HTTPS'])]);
session_start();
