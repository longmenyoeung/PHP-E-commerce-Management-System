<?php

/**
 * Application Configuration
 *
 * Central place for general app settings loaded from .env.
 */
return [
    'name' => env('APP_NAME', 'ShopLite E-Commerce'),
    'env' => env('APP_ENV', 'local'),
    'debug' => filter_var(env('APP_DEBUG', true), FILTER_VALIDATE_BOOLEAN),
    'url' => env('APP_URL', 'http://localhost'),
    'currency' => '$',
    'tax_rate' => 0.08, // 8% sales tax
    'shipping_fee' => 9.99,
    'free_shipping_threshold' => 100.00,
];
