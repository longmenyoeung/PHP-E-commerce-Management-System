<?php

/**
 * Database Configuration
 *
 * Default values match a standard Laragon MySQL setup:
 * host = 127.0.0.1, port = 3306, user = root, password = ""
 */
return [
    'driver' => env('DB_CONNECTION', 'mysql'),
    'host' => env('DB_HOST', '127.0.0.1'),
    'port' => env('DB_PORT', '3306'),
    'database' => env('DB_DATABASE', 'ecommerce_db'),
    'username' => env('DB_USERNAME', 'root'),
    'password' => env('DB_PASSWORD', ''),
    'charset' => 'utf8mb4',
];
