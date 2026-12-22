<?php

/**
 * Application Entry Point
 *
 * Loads PHP configuration, includes the switch/if router, and serves the requested page.
 */

require_once dirname(__DIR__) . '/config/config.php';
require_once rootPath('includes/router.php');

routeRequest(requestMethod(), requestPath());
