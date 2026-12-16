<?php

use App\Controllers\Admin\CategoryController as AdminCategoryController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ExpenseController as AdminExpenseController;
use App\Controllers\Admin\IncomeController as AdminIncomeController;
use App\Controllers\Admin\OrderController as AdminOrderController;
use App\Controllers\Admin\ProductController as AdminProductController;
use App\Controllers\Admin\StockController as AdminStockController;
use App\Controllers\Admin\SupplierController as AdminSupplierController;
use App\Controllers\Admin\UserController as AdminUserController;
use App\Controllers\AuthController;
use App\Controllers\CartController;
use App\Controllers\CategoryController;
use App\Controllers\HomeController;
use App\Controllers\LocaleController;
use App\Controllers\OrderController;
use App\Controllers\ProductController;
use App\Middleware\AdminMiddleware;
use App\Middleware\AuthMiddleware;
use App\Middleware\GuestMiddleware;

/**
 * Web Routes
 *
 * All URLs in the application are mapped here to Controller methods.
 * $router is provided by public/index.php.
 */

// Language switcher (en / km)
$router->get('/lang/{locale}', [LocaleController::class, 'switch']);

// Public storefront pages
$router->get('/', [HomeController::class, 'index']);
$router->get('/products', [ProductController::class, 'index']);
$router->get('/products/{slug}', [ProductController::class, 'show']);
$router->get('/categories/{slug}', [CategoryController::class, 'show']);

// Shopping cart
$router->get('/cart', [CartController::class, 'index']);
$router->post('/cart/add', [CartController::class, 'add']);
$router->post('/cart/update', [CartController::class, 'update']);
$router->post('/cart/remove', [CartController::class, 'remove']);
$router->post('/cart/clear', [CartController::class, 'clear']);

// Guest-only auth pages
$router->group(['middleware' => [GuestMiddleware::class]], function ($router) {
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
});

// Logged-in customer routes
$router->group(['middleware' => [AuthMiddleware::class]], function ($router) {
    $router->post('/logout', [AuthController::class, 'logout']);
    $router->get('/checkout', [OrderController::class, 'checkout']);
    $router->post('/checkout', [OrderController::class, 'store']);
    $router->get('/orders', [OrderController::class, 'index']);
    $router->get('/orders/{id}', [OrderController::class, 'show']);
});

// Admin panel routes
$router->group(['prefix' => '/admin', 'middleware' => [AdminMiddleware::class]], function ($router) {
    $router->get('/', [DashboardController::class, 'index']);

    // Products CRUD
    $router->get('/products', [AdminProductController::class, 'index']);
    $router->get('/products/create', [AdminProductController::class, 'create']);
    $router->post('/products', [AdminProductController::class, 'store']);
    $router->get('/products/{id}/edit', [AdminProductController::class, 'edit']);
    $router->post('/products/{id}/update', [AdminProductController::class, 'update']);
    $router->post('/products/{id}/delete', [AdminProductController::class, 'delete']);

    // Categories CRUD
    $router->get('/categories', [AdminCategoryController::class, 'index']);
    $router->post('/categories', [AdminCategoryController::class, 'store']);
    $router->post('/categories/{id}/update', [AdminCategoryController::class, 'update']);
    $router->post('/categories/{id}/delete', [AdminCategoryController::class, 'delete']);

    // Orders management
    $router->get('/orders', [AdminOrderController::class, 'index']);
    $router->get('/orders/{id}', [AdminOrderController::class, 'show']);
    $router->post('/orders/{id}/status', [AdminOrderController::class, 'updateStatus']);

    // Income & profit report
    $router->get('/income', [AdminIncomeController::class, 'index']);
    $router->get('/income/export', [AdminIncomeController::class, 'export']);

    // Suppliers
    $router->get('/suppliers', [AdminSupplierController::class, 'index']);
    $router->post('/suppliers', [AdminSupplierController::class, 'store']);
    $router->post('/suppliers/{id}/update', [AdminSupplierController::class, 'update']);
    $router->post('/suppliers/{id}/delete', [AdminSupplierController::class, 'delete']);

    // Stock movements
    $router->get('/stock', [AdminStockController::class, 'index']);
    $router->post('/stock', [AdminStockController::class, 'store']);

    // Expenses
    $router->get('/expenses', [AdminExpenseController::class, 'index']);
    $router->post('/expenses', [AdminExpenseController::class, 'store']);
    $router->post('/expenses/{id}/delete', [AdminExpenseController::class, 'delete']);

    // Users management
    $router->get('/users', [AdminUserController::class, 'index']);
    $router->post('/users/{id}/update', [AdminUserController::class, 'update']);
});
