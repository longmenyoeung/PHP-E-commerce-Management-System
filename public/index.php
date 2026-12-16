<?php

/**
 * Front Controller (Single Entry Point)
 *
 * Every HTTP request enters here via public/.htaccess,
 * loads bootstrap/app.php, loads routes/web.php, and dispatches the Router.
 */

use App\Core\Request;
use App\Core\Router;

require_once dirname(__DIR__) . '/bootstrap/app.php';

$router = new Router();
require_once dirname(__DIR__) . '/routes/web.php';

$request = new Request();
$response = $router->dispatch($request);
$response->send();
