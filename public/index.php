<?php

/**
 * Application Entry Point
 *
 * Loads config/init.php and dispatches the incoming HTTP request to the matching page in pages/.
 */

require_once dirname(__DIR__) . '/config/init.php';

dispatch_route(request_method(), request_path());
