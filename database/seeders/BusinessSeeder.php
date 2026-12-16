<?php

use App\Core\Database;

return function (): void {
    // 1. Seed default suppliers if none exist
    $supplierCount = (int) (Database::fetch('SELECT COUNT(*) AS cnt FROM suppliers')['cnt'] ?? 0);
    if ($supplierCount === 0) {
        $suppliers = [
            [
                'name' => 'Apex Tech Wholesale',
                'contact_name' => 'Marcus Lin',
                'email' => 'orders@apextech.example',
                'phone' => '555-0201',
                'address' => '450 Harbor Way, San Jose, CA',
                'notes' => 'Primary electronics and audio hardware distributor.',
            ],
            [
                'name' => 'Northwind Apparel & Goods',
                'contact_name' => 'Elena Brooks',
                'email' => 'supply@northwind.example',
                'phone' => '555-0202',
                'address' => '88 Textile Row, Portland, OR',
                'notes' => 'Cotton apparel, bags, and soft goods.',
            ],
            [
                'name' => 'Artisan Living Co.',
                'contact_name' => 'David Park',
                'email' => 'wholesale@artisanliving.example',
                'phone' => '555-0203',
                'address' => '12 Oak Industrial Park, Austin, TX',
                'notes' => 'Home lighting, ceramics, and stationery.',
            ],
        ];

        foreach ($suppliers as $sup) {
            Database::insert(
                'INSERT INTO suppliers (name, contact_name, email, phone, address, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)',
                [$sup['name'], $sup['contact_name'], $sup['email'], $sup['phone'], $sup['address'], $sup['notes']]
            );
        }
    }

    // 2. Backfill realistic cost_price on seeded products when still 0.00
    $costBySku = [
        'ELEC-1001' => 88.00,
        'ELEC-1002' => 52.00,
        'ELEC-1003' => 68.00,
        'CLTH-2001' => 27.00,
        'CLTH-2002' => 34.00,
        'HOME-3001' => 21.00,
        'HOME-3002' => 19.00,
        'BOOK-4001' => 7.50,
    ];
    foreach ($costBySku as $sku => $cost) {
        Database::execute(
            'UPDATE products SET cost_price = ? WHERE sku = ? AND cost_price = 0',
            [$cost, $sku]
        );
    }

    // Backfill unit_cost on existing order_items where still 0.00
    Database::execute(
        'UPDATE order_items oi
         INNER JOIN products p ON p.id = oi.product_id
         SET oi.unit_cost = p.cost_price
         WHERE oi.unit_cost = 0 AND p.cost_price > 0'
    );

    // 3. Seed initial stock movement history if table is empty
    $movementCount = (int) (Database::fetch('SELECT COUNT(*) AS cnt FROM stock_movements')['cnt'] ?? 0);
    if ($movementCount === 0) {
        $firstSupplier = Database::fetch('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1');
        $supplierId = $firstSupplier ? (int) $firstSupplier['id'] : null;
        $products = Database::fetchAll('SELECT id, stock, cost_price FROM products');

        foreach ($products as $prod) {
            $qty = (int) $prod['stock'];
            $unitCost = (float) $prod['cost_price'];
            Database::insert(
                'INSERT INTO stock_movements (product_id, supplier_id, type, quantity_change, quantity_before, quantity_after, unit_cost, total_cost, reference, notes)
                 VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, ?)',
                [
                    (int) $prod['id'],
                    $supplierId,
                    'purchase',
                    $qty,
                    $qty,
                    $unitCost,
                    round($qty * $unitCost, 2),
                    'PO-INIT-001',
                    'Initial opening inventory from supplier',
                ]
            );
        }
    }

    // 4. Seed sample operating expenses if table is empty
    $expenseCount = (int) (Database::fetch('SELECT COUNT(*) AS cnt FROM expenses')['cnt'] ?? 0);
    if ($expenseCount === 0) {
        $today = date('Y-m-d');
        $expenses = [
            ['Shipping & Packaging', 'Cardboard mailers and packing tape', 42.50, $today, 'EXP-PKG-01'],
            ['Marketing & Ads', 'Social media product promotion', 65.00, date('Y-m-d', strtotime('-5 days')), 'EXP-MKT-01'],
            ['Software & Hosting', 'Monthly storefront hosting & domain', 24.00, date('Y-m-d', strtotime('-12 days')), 'EXP-HOST-01'],
        ];
        foreach ($expenses as $exp) {
            Database::insert(
                'INSERT INTO expenses (category, title, amount, expense_date, reference) VALUES (?, ?, ?, ?, ?)',
                $exp
            );
        }
    }
};
