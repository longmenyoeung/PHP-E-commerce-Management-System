<?php

/**
 * Plain PHP Page Router
 *
 * Uses straightforward PHP switch / if statements to map clean URLs to pages/.
 */
function routeRequest(string $method, string $path): int
{
    $pageParams = [];

    // 1. Static Storefront & Auth routes
    if ($path === '/' && $method === 'GET') {
        require rootPath('pages/home.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/products' && $method === 'GET') {
        require rootPath('pages/products.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/cart' && $method === 'GET') {
        require rootPath('pages/cart.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && in_array($path, ['/cart/add', '/cart/update', '/cart/remove', '/cart/clear'], true)) {
        $pageParams['cartAction'] = substr($path, 6);
        require rootPath('pages/cart.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/login' && ($method === 'GET' || $method === 'POST')) {
        require rootPath('pages/login.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/register' && ($method === 'GET' || $method === 'POST')) {
        require rootPath('pages/register.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/logout' && $method === 'POST') {
        require rootPath('pages/logout.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/checkout' && ($method === 'GET' || $method === 'POST')) {
        require rootPath('pages/checkout.php');
        return http_response_code() ?: 200;
    }
    if ($path === '/orders' && $method === 'GET') {
        require rootPath('pages/orders.php');
        return http_response_code() ?: 200;
    }

    // 2. Dynamic Storefront & Language routes
    if ($method === 'GET' && preg_match('#^/lang/([a-zA-Z]{2})$#', $path, $m)) {
        $pageParams['locale'] = $m[1];
        require rootPath('pages/lang.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'GET' && preg_match('#^/products/([^/]+)$#', $path, $m)) {
        $pageParams['slug'] = $m[1];
        require rootPath('pages/product_detail.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'GET' && preg_match('#^/categories/([^/]+)$#', $path, $m)) {
        $pageParams['categorySlug'] = $m[1];
        require rootPath('pages/products.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'GET' && preg_match('#^/orders/(\d+)$#', $path, $m)) {
        $pageParams['orderId'] = $m[1];
        require rootPath('pages/order_detail.php');
        return http_response_code() ?: 200;
    }

    // 3. Admin Panel routes
    switch ($path) {
        case '/admin':
            if ($method === 'GET') {
                require rootPath('pages/admin/dashboard.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/products':
            if ($method === 'GET') {
                require rootPath('pages/admin/products.php');
                return http_response_code() ?: 200;
            }
            if ($method === 'POST') {
                $pageParams['productAction'] = 'store';
                require rootPath('pages/admin/product_form.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/products/create':
            if ($method === 'GET') {
                require rootPath('pages/admin/product_form.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/categories':
            if ($method === 'GET' || $method === 'POST') {
                $pageParams['catAction'] = 'store';
                require rootPath('pages/admin/categories.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/orders':
            if ($method === 'GET') {
                require rootPath('pages/admin/orders.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/orders/poll':
            if ($method === 'GET') {
                require rootPath('pages/admin/orders_poll.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/users':
            if ($method === 'GET') {
                require rootPath('pages/admin/users.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/suppliers':
            if ($method === 'GET' || $method === 'POST') {
                $pageParams['supAction'] = 'store';
                require rootPath('pages/admin/suppliers.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/stock':
            if ($method === 'GET' || $method === 'POST') {
                require rootPath('pages/admin/stock.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/expenses':
            if ($method === 'GET' || $method === 'POST') {
                $pageParams['expAction'] = 'store';
                require rootPath('pages/admin/expenses.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/income':
            if ($method === 'GET') {
                require rootPath('pages/admin/income.php');
                return http_response_code() ?: 200;
            }
            break;

        case '/admin/income/export':
            if ($method === 'GET') {
                $pageParams['exportCsv'] = true;
                require rootPath('pages/admin/income.php');
                return http_response_code() ?: 200;
            }
            break;
    }

    // 4. Dynamic Admin routes with IDs
    if ($method === 'GET' && preg_match('#^/admin/products/(\d+)/edit$#', $path, $m)) {
        $pageParams['productId'] = $m[1];
        require rootPath('pages/admin/product_form.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/products/(\d+)/update$#', $path, $m)) {
        $pageParams['productId'] = $m[1];
        $pageParams['productAction'] = 'update';
        require rootPath('pages/admin/product_form.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/products/(\d+)/delete$#', $path, $m)) {
        $pageParams['deleteId'] = $m[1];
        require rootPath('pages/admin/products.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/categories/(\d+)/(update|delete)$#', $path, $m)) {
        $pageParams['catId'] = $m[1];
        $pageParams['catAction'] = $m[2];
        require rootPath('pages/admin/categories.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'GET' && preg_match('#^/admin/orders/(\d+)$#', $path, $m)) {
        $pageParams['orderId'] = $m[1];
        require rootPath('pages/admin/order_detail.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/orders/(\d+)/status$#', $path, $m)) {
        $pageParams['orderId'] = $m[1];
        require rootPath('pages/admin/order_detail.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/users/(\d+)/update$#', $path, $m)) {
        $pageParams['userId'] = $m[1];
        require rootPath('pages/admin/users.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/suppliers/(\d+)/(update|delete)$#', $path, $m)) {
        $pageParams['supId'] = $m[1];
        $pageParams['supAction'] = $m[2];
        require rootPath('pages/admin/suppliers.php');
        return http_response_code() ?: 200;
    }
    if ($method === 'POST' && preg_match('#^/admin/expenses/(\d+)/delete$#', $path, $m)) {
        $pageParams['expId'] = $m[1];
        $pageParams['expAction'] = 'delete';
        require rootPath('pages/admin/expenses.php');
        return http_response_code() ?: 200;
    }

    // 5. Fallback 404
    http_response_code(404);
    renderPage('404', ['title' => '404', 'path' => $path], 'app');
    return 404;
}
