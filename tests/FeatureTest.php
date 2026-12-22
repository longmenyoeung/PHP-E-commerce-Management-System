<?php

class FeatureTest
{
    public function run(): array
    {
        $results = [];

        // 1. Storefront home page renders cleanly
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_SERVER['REQUEST_URI'] = '/';
        $_SERVER['SCRIPT_NAME'] = '/index.php';
        $_SESSION = [];

        ob_start();
        $status = routeRequest('GET', '/');
        $homeHtml = ob_get_clean();
        assert($status === 200 && str_contains($homeHtml, 'Featured Products'), 'Home page should render Featured Products');
        $results[] = 'Route GET /: PASS';

        // 2. Admin guard blocks guest access & stale/invalid sessions
        $_SERVER['REQUEST_URI'] = '/admin';
        ob_start();
        routeRequest('GET', '/admin');
        ob_end_clean();
        assert(str_contains(getFlash('error') ?? '', 'admin'), 'Auth::requireAdmin should block guests');

        $_SESSION['user'] = ['id' => 999999999, 'role' => 'admin', 'name' => 'Fake', 'email' => 'fake@example.com'];
        ob_start();
        routeRequest('GET', '/admin');
        ob_end_clean();
        assert(!Auth::check(), 'Non-existent user session must be invalidated');
        $results[] = 'Auth::requireAdmin guest & live-DB check: PASS';

        // 3. Brute-force login rate limiter blocks after 5 failed attempts
        $throttleEmail = 'bruteforce-test-' . bin2hex(random_bytes(4)) . '@example.com';
        $auth = new Auth();
        for ($i = 0; $i < 5; $i++) {
            $fail = $auth->attemptLogin($throttleEmail, 'wrong-password');
            assert($fail['ok'] === false, 'Wrong login must fail');
        }
        $locked = $auth->attemptLogin($throttleEmail, 'wrong-password');
        assert($locked['ok'] === false && str_contains($locked['message'], 'minute'), '6th login attempt must be rate-limited');
        $throttleFile = rootPath('storage/cache/login_attempts/' . hash('sha256', '127.0.0.1|' . $throttleEmail) . '.json');
        @unlink($throttleFile);
        $results[] = 'Login brute-force throttling: PASS';

        // 4. Cart & Transactional Order placement + StockMovement logging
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

        $cart = new Cart();
        $cart->clearCart();
        $added = $cart->addItem((int) $product['id'], 2);
        assert($added['ok'] === true, 'Adding product to cart should succeed');

        $placed = Order::placeOrder((int) $customer['id'], [
            'shipping_name' => 'Test Buyer',
            'shipping_phone' => '555-9999',
            'shipping_address' => '123 Test Ave',
            'payment_method' => 'card',
        ], $cart);
        assert($placed['ok'] === true && !empty($placed['order_id']), 'Order placement should succeed');

        $updatedProduct = Product::find((int) $product['id']);
        assert((int) $updatedProduct['stock'] === $originalStock - 2, 'Stock should decrement by 2');

        // Verify Order::countOpen() tracks active orders and stops when delivered or cancelled
        $openWithPending = Order::countOpen();
        assert($openWithPending >= 1, 'Pending order should be counted in Order::countOpen()');

        // Poll endpoint returns JSON for active admin and 403 for customer
        $admin = User::findByEmail('admin@example.com');
        assert($admin !== null, 'Seeded admin must exist');
        $_SESSION['user'] = [
            'id' => (int) $admin['id'],
            'name' => $admin['name'],
            'email' => $admin['email'],
            'role' => 'admin',
        ];
        ob_start();
        $pollStatus = routeRequest('GET', '/admin/orders/poll');
        $pollJson = json_decode((string) ob_get_clean(), true);
        assert($pollStatus === 200 && !empty($pollJson['ok']) && (int) $pollJson['open_count'] === $openWithPending, 'Order poll JSON mismatch');

        Order::updateStatus((int) $placed['order_id'], 'delivered', 'paid');
        assert(Order::countOpen() === $openWithPending - 1, 'Delivered order must stop counting');
        Order::updateStatus((int) $placed['order_id'], 'cancelled', 'refunded');
        assert(Order::countOpen() === $openWithPending - 1, 'Cancelled order must stop counting');

        // Clean up test order, linked stock_movements (via ON DELETE CASCADE), and restore stock
        Database::execute('DELETE FROM orders WHERE id = ?', [$placed['order_id']]);
        Database::execute('UPDATE products SET stock = ? WHERE id = ?', [$originalStock, $product['id']]);
        $_SESSION = [];

        $results[] = 'Cart + Transactional Order::placeOrder + Open Order Alerts: PASS';

        // 5. IncomeReport reconciliation test
        $income = new IncomeReport();
        foreach (['day', 'week', 'month', 'year'] as $g) {
            $filters = $income->resolveFilters(['period' => 'all', 'groupby' => $g]);
            $rep = $income->generate($filters);
            $s = $rep['summary'];
            assert(round($s['gross_profit'] - ($s['active_subtotal'] - $s['cogs']), 2) === 0.0, 'Gross profit must reconcile');
            assert(round($s['net_profit'] - ($s['gross_profit'] + $s['active_shipping'] - $s['operating_expenses']), 2) === 0.0, 'Net profit must reconcile');
        }
        $results[] = 'IncomeReport exact reconciliation (day/week/month/year): PASS';

        return $results;
    }
}
