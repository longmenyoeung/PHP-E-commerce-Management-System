<?php

namespace Tests\Feature;

use App\Core\Database;
use App\Core\Request;
use App\Core\Router;
use App\Models\Product;
use App\Models\User;
use App\Services\CartService;
use App\Services\OrderService;

class RouterAndOrderFlowTest
{
    public function run(): array
    {
        $results = [];

        // 1. Router renders home page and blocks guest /admin
        $router = new Router();
        require base_path('routes/web.php');

        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SESSION = [];

        ob_start();
        $homeResp = $router->dispatch(new Request());
        $homeResp->send();
        $homeHtml = ob_get_clean();
        assert(str_contains($homeHtml, 'Featured Products'), 'Home page should render Featured Products');
        $results[] = 'Route GET /: PASS';

        // Guest accessing /admin should be redirected to /login
        $_SERVER['REQUEST_URI'] = '/admin';
        $adminResp = $router->dispatch(new Request());
        ob_start();
        $adminResp->send();
        ob_end_clean();
        assert(str_contains(flash('error') ?? '', 'sign in'), 'AdminMiddleware should block guests');
        $results[] = 'AdminMiddleware guest protection: PASS';

        // 2. Cart & Order placement end-to-end test (cleans up its own test order & restores stock)
        $customer = User::findByEmail('customer@example.com');
        assert($customer !== null, 'Seeded customer must exist');

        $_SESSION['user'] = [
            'id' => (int) $customer['id'],
            'name' => $customer['name'],
            'email' => $customer['email'],
            'role' => $customer['role'],
        ];

        $product = Product::findBySlug('wireless-noise-canceling-headphones');
        assert($product !== null, 'Seeded product must exist');
        $originalStock = (int) $product['stock'];

        $cartService = new CartService();
        $cartService->clearCart();
        $added = $cartService->addItem((int) $product['id'], 2);
        assert($added['ok'] === true, 'Adding product to cart should succeed');

        $orderService = new OrderService($cartService);
        $placed = $orderService->placeOrder((int) $customer['id'], [
            'shipping_name' => 'Test Buyer',
            'shipping_phone' => '555-9999',
            'shipping_address' => '123 Test Ave',
            'payment_method' => 'card',
        ]);
        assert($placed['ok'] === true && !empty($placed['order_id']), 'Order placement should succeed');

        $updatedProduct = Product::find((int) $product['id']);
        assert((int) $updatedProduct['stock'] === $originalStock - 2, 'Stock should decrement by 2');

        // Clean up the test order and restore stock
        Database::execute('DELETE FROM orders WHERE id = ?', [$placed['order_id']]);
        Database::execute('UPDATE products SET stock = ? WHERE id = ?', [$originalStock, $product['id']]);
        $_SESSION = [];

        $results[] = 'Cart + Transactional OrderService: PASS';

        return $results;
    }
}
