<?php

/**
 * Application and Database Settings
 *
 * Plain PHP configuration array populated from .env or environment variables.
 */
return [
    'app' => [
        'name' => env_value('APP_NAME', 'ShopLite E-Commerce'),
        'env' => env_value('APP_ENV', 'local'),
        'debug' => filter_var(env_value('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
        'url' => env_value('APP_URL', 'http://localhost'),
        'currency' => '$',
        'tax_rate' => 0.08,
        'shipping_fee' => 9.99,
        'free_shipping_threshold' => 100.00,
    ],
    'database' => [
        'driver' => env_value('DB_CONNECTION', 'mysql'),
        'host' => env_value('DB_HOST', '127.0.0.1'),
        'port' => env_value('DB_PORT', '3306'),
        'database' => env_value('DB_DATABASE', 'ecommerce_db'),
        'username' => env_value('DB_USERNAME', 'root'),
        'password' => env_value('DB_PASSWORD', ''),
        'charset' => 'utf8mb4',
    ],
];
