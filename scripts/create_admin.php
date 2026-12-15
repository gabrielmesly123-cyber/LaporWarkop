<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$pdo = require __DIR__ . '/../config/database.php';

$username = getenv('LAPORWARKOP_ADMIN_USERNAME');
$password = getenv('LAPORWARKOP_ADMIN_PASSWORD');

if ($username === false || $password === false) {
    fwrite(STDERR, "Set LAPORWARKOP_ADMIN_USERNAME and LAPORWARKOP_ADMIN_PASSWORD first.\n");
    exit(1);
}

$username = trim($username);
if (!preg_match('/^[A-Za-z0-9_.-]{3,50}$/', $username)) {
    throw new RuntimeException('Admin username must be 3-50 letters, digits, dots, underscores, or hyphens.');
}
if (strlen($password) < 12) {
    throw new RuntimeException('Admin password must contain at least 12 characters.');
}

$check = $pdo->prepare('SELECT id FROM users WHERE username = :username LIMIT 1');
$check->execute(['username' => $username]);
if ($check->fetch()) {
    fwrite(STDERR, "That username already exists.\n");
    exit(1);
}

$insert = $pdo->prepare(
    'INSERT INTO users (username, password_hash, role) VALUES (:username, :password_hash, :role)'
);
$insert->execute([
    'username' => $username,
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
    'role' => 'admin',
]);

fwrite(STDOUT, "Admin account created. The password was stored as a hash.\n");
