<?php

/**
 * Simple Test Runner (no external dependencies required).
 * Usage: php tests/run.php
 */

ini_set('zend.assertions', '1');
ini_set('assert.exception', '1');

require_once dirname(__DIR__) . '/config/config.php';
require_once rootPath('includes/router.php');
require_once __DIR__ . '/UnitTest.php';
require_once __DIR__ . '/FeatureTest.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$suites = [
    new UnitTest(),
    new FeatureTest(),
];

foreach ($suites as $suite) {
    echo 'Running ' . get_class($suite) . "...\n";
    foreach ($suite->run() as $line) {
        echo "  [OK] {$line}\n";
    }
}

echo "\nAll tests passed!\n";
