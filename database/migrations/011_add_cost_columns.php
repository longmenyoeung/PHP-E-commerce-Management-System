<?php

return static function (PDO $pdo): void {
    $hasProductCost = $pdo->query("SHOW COLUMNS FROM products LIKE 'cost_price'")->fetch();
    if (!$hasProductCost) {
        $pdo->exec('ALTER TABLE products ADD COLUMN cost_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER price');
    }

    $hasOrderItemCost = $pdo->query("SHOW COLUMNS FROM order_items LIKE 'unit_cost'")->fetch();
    if (!$hasOrderItemCost) {
        $pdo->exec('ALTER TABLE order_items ADD COLUMN unit_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER unit_price');
    }
};
