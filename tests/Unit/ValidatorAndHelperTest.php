<?php

namespace Tests\Unit;

use App\Services\PaymentService;
use App\Validators\AuthValidator;
use App\Validators\ProductValidator;

class ValidatorAndHelperTest
{
    public function run(): array
    {
        $results = [];

        // 1. Helper tests
        assert(slugify('Wireless Headphones 2026!') === 'wireless-headphones-2026', 'slugify failed');
        assert(money(49.5) === '$49.50', 'money formatting failed');
        assert(e('<script>alert(1)</script>') === '&lt;script&gt;alert(1)&lt;/script&gt;', 'HTML escaping failed');
        $results[] = 'Helpers (slugify, money, XSS escape): PASS';

        // 2. AuthValidator tests
        $badReg = AuthValidator::validateRegister([
            'name' => 'A',
            'email' => 'not-an-email',
            'password' => '123',
            'password_confirmation' => '456',
        ]);
        assert(isset($badReg['name'], $badReg['email'], $badReg['password'], $badReg['password_confirmation']), 'AuthValidator should catch invalid fields');

        $goodReg = AuthValidator::validateRegister([
            'name' => 'Alice',
            'email' => 'alice@example.com',
            'password' => 'secret12',
            'password_confirmation' => 'secret12',
        ]);
        assert($goodReg === [], 'Valid registration should return no errors');
        $results[] = 'AuthValidator: PASS';

        // 3. ProductValidator tests
        $badProd = ProductValidator::validate([
            'name' => '',
            'category_id' => 0,
            'sku' => '',
            'price' => -5,
            'stock' => -1,
        ]);
        assert(count($badProd) === 5, 'ProductValidator should return 5 errors');
        $results[] = 'ProductValidator: PASS';

        // 4. PaymentService tests
        $payment = (new PaymentService())->process('card', 99.99);
        assert($payment['ok'] === true && $payment['payment_status'] === 'paid', 'Card payment should succeed as paid');
        $results[] = 'PaymentService: PASS';

        return $results;
    }
}
