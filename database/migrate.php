<?php

/**
 * Run all SQL migrations inside database/migrations/.
 * Usage: php database/migrate.php
 */

require_once dirname(__DIR__) . '/bootstrap/app.php';

$config = config('database');
$dbName = $config['database'];

// Create database first if it does not exist yet (skip gracefully if managed user lacks CREATE DATABASE privileges)
$serverDsn = sprintf(
    '%s:host=%s;port=%s;charset=%s',
    $config['driver'],
    $config['host'],
    $config['port'],
    $config['charset']
);

try {
    $pdo = new PDO($serverDsn, $config['username'], $config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec("CREATE DATABASE IF NOT EXISTS `{$dbName}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    echo "Database '{$dbName}' ready.\n";
} catch (Throwable $e) {
    echo "Skipping CREATE DATABASE check ({$e->getMessage()}); connecting directly to '{$dbName}'...\n";
}

$files = glob(__DIR__ . '/migrations/*.php');
sort($files);

foreach ($files as $file) {
    $migration = require $file;
    $conn = \App\Core\Database::connect();
    if (is_callable($migration)) {
        $migration($conn);
    } else {
        $conn->exec($migration);
    }
    echo 'Migrated: ' . basename($file) . "\n";
}

echo "All migrations completed.\n";
