<?php

namespace App\Core;

/**
 * Router Class
 *
 * Matches the browser's URL (like "/products/laptop") to a Controller method.
 * Uses simple "/" splitting instead of complicated regular expressions so it's easy to read!
 */
class Router
{
    private $routes = [];
    private $groupPrefix = '';
    private $groupMiddleware = [];

    // Register a GET route
    public function get($uri, $action, $middleware = [])
    {
        $this->addRoute('GET', $uri, $action, $middleware);
    }

    // Register a POST route
    public function post($uri, $action, $middleware = [])
    {
        $this->addRoute('POST', $uri, $action, $middleware);
    }

    // Group multiple routes that share a URL prefix (like "/admin") or middleware
    public function group($attributes, $callback)
    {
        $previousPrefix = $this->groupPrefix;
        $previousMiddleware = $this->groupMiddleware;

        if (!empty($attributes['prefix'])) {
            $this->groupPrefix .= '/' . trim($attributes['prefix'], '/');
        }
        if (!empty($attributes['middleware'])) {
            $this->groupMiddleware = array_merge($this->groupMiddleware, $attributes['middleware']);
        }

        $callback($this);

        // Restore previous group settings when done
        $this->groupPrefix = $previousPrefix;
        $this->groupMiddleware = $previousMiddleware;
    }

    private function addRoute($method, $uri, $action, $middleware = [])
    {
        $fullUri = '/' . trim($this->groupPrefix . '/' . trim($uri, '/'), '/');
        if ($fullUri === '') {
            $fullUri = '/';
        }

        $this->routes[] = [
            'method' => $method,
            'uri' => $fullUri,
            'action' => $action,
            'middleware' => array_merge($this->groupMiddleware, $middleware),
        ];
    }

    // Find a matching route for the incoming Request and run it
    public function dispatch(Request $request)
    {
        $method = $request->method();
        $path = $request->path();

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $params = $this->matchPath($route['uri'], $path);
            if ($params === false) {
                continue;
            }

            // Step 1: Run any middleware checks (for example: is the user logged in?)
            foreach ($route['middleware'] as $middlewareClass) {
                $middleware = new $middlewareClass();
                $result = $middleware->handle($request);
                if ($result instanceof Response) {
                    return $result; // Stop here if middleware redirected or blocked the user
                }
            }

            // Step 2: Create the controller and call its method
            $controllerClass = $route['action'][0];
            $controllerMethod = $route['action'][1];
            $controller = new $controllerClass();

            // Pass $request first, followed by any URL parameters like {slug} or {id}
            $arguments = array_merge([$request], $params);
            $result = call_user_func_array([$controller, $controllerMethod], $arguments);

            if ($result instanceof Response) {
                return $result;
            }

            $response = new Response();
            return $response->html((string) $result);
        }

        // No route matched -> show 404 page
        $html = view_render('errors/404', ['path' => $path]);
        $response = new Response();
        return $response->html($html, 404);
    }

    /**
     * Compare a route pattern like "/products/{slug}" against a URL like "/products/laptop".
     * Returns an array of parameter values (['laptop']) if matched, or false if not matched.
     */
    private function matchPath($routeUri, $requestPath)
    {
        if ($routeUri === $requestPath) {
            return [];
        }

        $routeParts = explode('/', trim($routeUri, '/'));
        $pathParts = explode('/', trim($requestPath, '/'));

        if (count($routeParts) !== count($pathParts)) {
            return false;
        }

        $params = [];
        for ($i = 0; $i < count($routeParts); $i++) {
            $part = $routeParts[$i];

            // If this segment looks like {id} or {slug}, capture its value
            if (strlen($part) > 2 && $part[0] === '{' && $part[strlen($part) - 1] === '}') {
                $params[] = $pathParts[$i];
            } elseif ($part !== $pathParts[$i]) {
                return false;
            }
        }

        return $params;
    }
}
