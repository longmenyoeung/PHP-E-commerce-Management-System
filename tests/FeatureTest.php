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
        $status = dispatch_route('GET', '/');
        $homeHtml = ob_get_clean();
        assert($status === 200 && str_contains($homeHtml, 'Featured Products'), 'Home page should render Featured Products');
        $results[] = 'Route GET /: PASS';

        // 2. Admin guard blocks guest access
        $_SERVER['REQUEST_URI'] = '/admin';
        ob_start();
        dispatch_route('GET', '/admin');
        ob_end_clean();
        assert(str_contains(flash('error') ?? '', 'admin'), 'Auth::requireAdmin should block guests');
        $results[] = 'Auth::requireAdmin guest protection: PASS';

        // 3. Cart & Transactional Order placement + StockMovement logging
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

        // Clean up test order, linked stock_movements (via ON DELETE CASCADE), and restore stock
        Database::execute('DELETE FROM orders WHERE id = ?', [$placed['order_id']]);
        Database::execute('UPDATE products SET stock = ? WHERE id = ?', [$originalStock, $product['id']]);
        $_SESSION = [];

        $results[] = 'Cart + Transactional Order::placeOrder: PASS';

        // 4. IncomeReport reconciliation test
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
