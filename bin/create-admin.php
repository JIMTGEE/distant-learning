<?php
require dirname(__DIR__) . '/src/bootstrap.php';
$email = $argv[1] ?? null; $name = $argv[2] ?? 'Admin';
if (!$email) exit("Usage: php bin/create-admin.php email \"Name\"\n");
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) exit("Enter a valid email address.\n");
echo 'Password (min 10 characters): '; $pass = trim((string)fgets(STDIN));
if (strlen($pass) < 10) exit("Password too short.\n");
$pdo = Database::pdo();
$pdo->beginTransaction();
try {
    $insert = $pdo->prepare("INSERT INTO users (email,password_hash,role,date_of_birth) VALUES (?,?, 'admin','1990-01-01') RETURNING id");
    $insert->execute([strtolower($email), password_hash($pass, PASSWORD_DEFAULT)]);
    $id = (int)$insert->fetchColumn();
    $pdo->prepare('INSERT INTO profiles (user_id,display_name,avatar) VALUES (?, ?, ?)')->execute([$id, $name, '🛡️']);
    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
echo "Admin created.\n";
