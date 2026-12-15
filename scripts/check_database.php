<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

try {
    $pdo = require __DIR__ . '/../config/database.php';
    $server = $pdo->query('SELECT VERSION()')->fetchColumn();
    $tables = $pdo->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);

    $requiredTables = ['users', 'categories', 'complaints', 'responses'];
    $missing = array_values(array_diff($requiredTables, $tables));
    if ($missing !== []) {
        fwrite(STDERR, 'Connected, but missing tables: ' . implode(', ', $missing) . "\n");
        exit(1);
    }

    fwrite(STDOUT, "Database connection successful. Server: {$server}\n");
    fwrite(STDOUT, 'Tables verified: ' . implode(', ', $requiredTables) . "\n");
} catch (Throwable $error) {
    fwrite(STDERR, 'Database check failed: ' . $error->getMessage() . "\n");
    exit(1);
}
