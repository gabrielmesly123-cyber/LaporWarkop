<?php
declare(strict_types=1);

/**
 * Reusable PDO connection. Credentials are read from process environment and
 * this configuration file is outside the public web root.
 */

return (static function (): PDO {
    $host = getenv('LAPORWARKOP_DB_HOST') ?: '127.0.0.1';
    $database = getenv('LAPORWARKOP_DB_NAME') ?: 'laporwarkop';
    $username = getenv('LAPORWARKOP_DB_USER');
    $password = getenv('LAPORWARKOP_DB_PASSWORD');

    if ($username === false || $username === '') {
        throw new RuntimeException('Set LAPORWARKOP_DB_USER before connecting.');
    }
    $password = $password === false ? '' : $password;

    if (!preg_match('/^[A-Za-z0-9_]+$/', $database)) {
        throw new RuntimeException('LAPORWARKOP_DB_NAME contains invalid characters.');
    }

    $dsn = sprintf(
        'mysql:host=%s;dbname=%s;charset=utf8mb4',
        $host,
        $database
    );

    return new PDO($dsn, $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
})();
