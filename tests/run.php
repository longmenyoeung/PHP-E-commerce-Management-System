<?php

/**
 * Simple Test Runner (no external test dependencies required).
 * Usage: php tests/run.php
 */

ini_set('zend.assertions', '1');
ini_set('assert.exception', '1');

require_once dirname(__DIR__) . '/bootstrap/app.php';
require_once __DIR__ . '/Unit/ValidatorAndHelperTest.php';
require_once __DIR__ . '/Feature/RouterAndOrderFlowTest.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

$suites = [
    new \Tests\Unit\ValidatorAndHelperTest(),
    new \Tests\Feature\RouterAndOrderFlowTest(),
];

foreach ($suites as $suite) {
    echo 'Running ' . get_class($suite) . "...\n";
    foreach ($suite->run() as $line) {
        echo "  [OK] {$line}\n";
    }
}

echo "\nAll tests passed!\n";
