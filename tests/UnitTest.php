<?php

class UnitTest
{
    public function run(): array
    {
        $results = [];

        // 1. Helper & formatting tests
        assert(makeSlug('Wireless Headphones 2026!') === 'wireless-headphones-2026', 'makeSlug failed');
        assert(formatMoney(49.5) === '$49.50', 'formatMoney failed');
        assert(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'HTML escaping failed');
        $results[] = 'Helpers (makeSlug, formatMoney, XSS escape): PASS';

        // 2. Open-redirect & CSRF protection tests
        $_SERVER['HTTP_HOST'] = 'localhost:8000';
        $_SERVER['HTTP_REFERER'] = 'https://evil.com/phish';
        assert(safeLocalReferer() === null, 'External referer must be blocked');
        $_SERVER['HTTP_REFERER'] = '//evil.com/phish';
        assert(safeLocalReferer() === null, 'Protocol-relative referer must be blocked');
        $_SERVER['HTTP_REFERER'] = "http://localhost:8000/products?q=1\r\nSet-Cookie: bad=1";
        assert(safeLocalReferer() === '/products?q=1Set-Cookie: bad=1' || !str_contains((string) safeLocalReferer(), "\r"), 'CRLF must be stripped');
        $_SERVER['HTTP_REFERER'] = 'http://localhost:8000/products?category=electronics';
        assert(safeLocalReferer() === '/products?category=electronics', 'Same-host referer should be allowed');
        unset($_SERVER['HTTP_REFERER']);

        $_SESSION = [];
        $token = csrfToken();
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $_GET['_token'] = $token;
        $_POST = [];
        assert(verifyCsrf() === false, 'CSRF must reject GET requests');
        unset($_GET['_token']);

        $_SERVER['REQUEST_METHOD'] = 'POST';
        $_POST['_token'] = 'wrong-token';
        assert(verifyCsrf() === false, 'CSRF must reject invalid token');
        $_POST['_token'] = $token;
        assert(verifyCsrf() === true, 'CSRF must accept valid POST token');
        $_POST = [];
        $_SERVER['REQUEST_METHOD'] = 'GET';
        $results[] = 'Security (open-redirect & POST CSRF): PASS';

        // 3. Auth validation tests
        $badReg = Auth::validateRegister([
            'name' => 'A',
            'email' => 'not-an-email',
            'password' => '123',
            'password_confirmation' => '456',
        ]);
        assert(isset($badReg['name'], $badReg['email'], $badReg['password'], $badReg['password_confirmation']), 'Auth::validateRegister should catch invalid fields');

        $goodReg = Auth::validateRegister([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
        ]);
        assert($goodReg === [], 'Valid registration should return no errors');
        $results[] = 'Auth validation: PASS';

        // 4. Product & Checkout validation tests
        $badProd = Product::validate([
            'name' => '',
            'category_id' => 0,
            'sku' => '',
            'price' => -5,
            'stock' => -1,
        ]);
        assert(count($badProd) === 5, 'Product::validate should return 5 errors');

        $genSku = Product::generateSku(0, 'Wireless Mouse');
        assert((bool) preg_match('/^[A-Z0-9]{2,4}-[A-Z0-9]{4,6}$/', $genSku), 'Product::generateSku format invalid');

        $badCheckout = Order::validateCheckout([
            'shipping_name' => 'Jane',
            'shipping_phone' => '555-0100',
            'shipping_address' => '123 Street',
            'payment_method' => 'bitcoin',
        ]);
        assert(isset($badCheckout['payment_method']), 'Unsupported payment method must fail checkout validation');
        $results[] = 'Product & Checkout validation: PASS';

        // 5. Payment processing & CSV formula injection protection
        $payment = Order::processPayment('card', 99.99);
        assert($payment['ok'] === true && $payment['payment_status'] === 'paid', 'Card payment should succeed as paid');

        $incomeReport = new IncomeReport();
        $csvSample = $incomeReport->toCsv([
            'filters' => ['label' => 'Test', 'from' => '2026-01-01', 'to' => '2026-01-31', 'groupby' => 'day', 'payment_status' => 'all', 'payment_method' => 'all'],
            'summary' => ['active_subtotal' => 10, 'active_count' => 1, 'cogs' => 5, 'gross_profit' => 5, 'gross_margin' => 50, 'active_shipping' => 0, 'operating_expenses' => 0, 'expense_count' => 0, 'net_profit' => 5, 'net_margin' => 50, 'active_tax' => 0, 'active_gross' => 10, 'paid_income' => 10, 'paid_count' => 1, 'unpaid_income' => 0, 'unpaid_count' => 0, 'stock_purchased' => 0, 'units_purchased' => 0],
            'timeline' => [],
            'orders' => [[
                'order_number' => 'ORD-1',
                'created_at' => '2026-01-01',
                'customer_name' => '=CMD()',
                'customer_email' => 'test@example.com',
                'payment_method' => 'card',
                'status' => 'pending',
                'payment_status' => 'paid',
                'subtotal' => 10,
                'tax' => 0,
                'shipping_fee' => 0,
                'total' => 10,
            ]],
        ]);
        assert(str_contains($csvSample, "'=CMD()"), 'CSV export must neutralize spreadsheet formulas');
        $results[] = 'Payment & CSV injection protection: PASS';

        // 6. EN / KM dictionary key parity
        $en = require rootPath('lang/en.php');
        $km = require rootPath('lang/km.php');
        assert(array_diff_key($en, $km) === [] && array_diff_key($km, $en) === [], 'EN and KM lang keys must match');
        $results[] = 'Language EN/KM parity (' . count($en) . ' keys): PASS';

        return $results;
    }
}
