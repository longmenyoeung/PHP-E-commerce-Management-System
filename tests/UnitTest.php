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

        // 2. Auth validation tests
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

        // 3. Product validation tests
        $badProd = Product::validate([
            'name' => '',
            'category_id' => 0,
            'sku' => '',
            'price' => -5,
            'stock' => -1,
        ]);
        assert(count($badProd) === 5, 'Product::validate should return 5 errors');
        $results[] = 'Product validation: PASS';

        // 4. Payment processing tests
        $payment = Order::processPayment('card', 99.99);
        assert($payment['ok'] === true && $payment['payment_status'] === 'paid', 'Card payment should succeed as paid');
        $results[] = 'Order::processPayment: PASS';

        // 5. EN / KM dictionary key parity
        $en = require rootPath('lang/en.php');
        $km = require rootPath('lang/km.php');
        assert(array_diff_key($en, $km) === [] && array_diff_key($km, $en) === [], 'EN and KM lang keys must match');
        $results[] = 'Language EN/KM parity (' . count($en) . ' keys): PASS';

        return $results;
    }
}
