<?php

/**
 * Run all seeders inside database/seeders/.
 * Usage: php database/seed.php
 */

require_once dirname(__DIR__) . '/bootstrap/app.php';

$seeders = [
    __DIR__ . '/seeders/UserSeeder.php',
    __DIR__ . '/seeders/CategorySeeder.php',
    __DIR__ . '/seeders/ProductSeeder.php',
    __DIR__ . '/seeders/BusinessSeeder.php',
];

foreach ($seeders as $file) {
    $runner = require $file;
    $runner();
    echo 'Seeded: ' . basename($file) . "\n";
}

echo "All seeders completed.\n";
echo "Demo Admin:    admin@example.com / admin123\n";
echo "Demo Customer: customer@example.com / customer123\n";
