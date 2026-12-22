<?php

/**
 * Plain PHP Database Installer & Sample Data Setup
 *
 * Usage: php sql/setup.php
 */

require_once dirname(__DIR__) . '/config/config.php';

// 1. Ensure database exists when local permissions allow CREATE DATABASE
$serverDsn = sprintf('mysql:host=%s;port=%s;charset=%s', DB_HOST, DB_PORT, DB_CHARSET);
try {
    $pdo = new PDO($serverDsn, DB_USER, DB_PASS, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    $pdo->exec('CREATE DATABASE IF NOT EXISTS `' . DB_NAME . '` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci');
    echo "Database '" . DB_NAME . "' ready.\n";
} catch (Throwable $e) {
    echo "Skipping CREATE DATABASE check ({$e->getMessage()}); connecting directly...\n";
}

// 2. Execute all CREATE TABLE statements from sql/ecommerce.sql
$conn = Database::connect();
$sqlFile = file_get_contents(__DIR__ . '/ecommerce.sql');
$statements = array_filter(array_map('trim', explode(';', (string) $sqlFile)));

foreach ($statements as $statement) {
    if ($statement === '' || strpos($statement, '--') === 0) {
        $lines = array_filter(explode("\n", $statement), static fn($l) => strpos(ltrim($l), '--') !== 0);
        $statement = trim(implode("\n", $lines));
    }
    if ($statement !== '') {
        $conn->exec($statement);
    }
}

// Ensure cost columns exist if upgrading an older schema
if (!$conn->query("SHOW COLUMNS FROM products LIKE 'cost_price'")->fetch()) {
    $conn->exec('ALTER TABLE products ADD COLUMN cost_price DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER price');
}
if (!$conn->query("SHOW COLUMNS FROM order_items LIKE 'unit_cost'")->fetch()) {
    $conn->exec('ALTER TABLE order_items ADD COLUMN unit_cost DECIMAL(10, 2) NOT NULL DEFAULT 0.00 AFTER unit_price');
}
echo "All database tables created and verified.\n";

// 3. Insert sample users (if not already present)
$demoUsers = [
    ['Store Admin', 'admin@example.com', password_hash('admin123', PASSWORD_DEFAULT), 'admin', '555-0100', '100 Commerce Blvd, Suite 200'],
    ['Jane Customer', 'customer@example.com', password_hash('customer123', PASSWORD_DEFAULT), 'customer', '555-0142', '42 Maple Street, Springfield'],
];
foreach ($demoUsers as $u) {
    if (!Database::fetch('SELECT id FROM users WHERE email = ?', [$u[1]])) {
        Database::insert('INSERT INTO users (name, email, password, role, phone, address) VALUES (?, ?, ?, ?, ?, ?)', $u);
    }
}

// 4. Insert sample categories
$demoCategories = [
    ['Electronics', 'electronics', 'Laptops, headphones, smart gadgets, and accessories.'],
    ['Clothing', 'clothing', 'Everyday essentials, jackets, and comfortable apparel.'],
    ['Home & Living', 'home-living', 'Coffee makers, desk lamps, and modern home goods.'],
    ['Books & Stationery', 'books-stationery', 'Notebooks, tech guides, and workspace supplies.'],
];
foreach ($demoCategories as $cat) {
    if (!Database::fetch('SELECT id FROM categories WHERE slug = ?', [$cat[1]])) {
        Database::insert('INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)', $cat);
    }
}

// 5. Insert sample products
$categoryMap = [];
foreach (Database::fetchAll('SELECT id, slug FROM categories') as $cat) {
    $categoryMap[$cat['slug']] = (int) $cat['id'];
}

$demoProducts = [
    ['electronics', 'Wireless Noise-Canceling Headphones', 'wireless-noise-canceling-headphones', 'ELEC-1001', 'Over-ear Bluetooth 5.3 headphones with 35-hour battery life and rich studio sound.', 149.99, 88.00, 25, 'assets/images/product-headphones.svg', 1],
    ['electronics', 'Mechanical Compact Keyboard', 'mechanical-compact-keyboard', 'ELEC-1002', '75% layout tactile mechanical keyboard with warm white backlight and USB-C.', 89.50, 52.00, 18, 'assets/images/product-keyboard.svg', 1],
    ['electronics', 'Smart Fitness Watch', 'smart-fitness-watch', 'ELEC-1003', 'AMOLED display, heart rate monitor, sleep tracking, and 7-day battery.', 119.00, 68.00, 15, 'assets/images/product-watch.svg', 1],
    ['clothing', 'Classic Cotton Hoodie', 'classic-cotton-hoodie', 'CLTH-2001', 'Heavyweight 100% organic cotton fleece hoodie built for daily comfort.', 54.00, 27.00, 40, 'assets/images/product-hoodie.svg', 1],
    ['clothing', 'Everyday Canvas Backpack', 'everyday-canvas-backpack', 'CLTH-2002', 'Water-resistant 20L backpack with padded 15-inch laptop sleeve.', 64.99, 34.00, 22, 'assets/images/product-backpack.svg', 0],
    ['home-living', 'Minimalist LED Desk Lamp', 'minimalist-led-desk-lamp', 'HOME-3001', 'Adjustable aluminum desk lamp with 3 color temperatures and stepless dimming.', 42.00, 21.00, 30, 'assets/images/product-lamp.svg', 1],
    ['home-living', 'Pour-Over Ceramic Coffee Set', 'pour-over-ceramic-coffee-set', 'HOME-3002', 'Handcrafted stoneware dripper and carafe for smooth morning brews.', 38.00, 19.00, 16, 'assets/images/product-coffee.svg', 0],
    ['books-stationery', 'Hardcover Dotted Notebook', 'hardcover-dotted-notebook', 'BOOK-4001', '192 pages of thick 120gsm fountain-pen-friendly paper with lay-flat binding.', 18.50, 7.50, 60, 'assets/images/product-notebook.svg', 0],
];

foreach ($demoProducts as $p) {
    $catId = $categoryMap[$p[0]] ?? null;
    if ($catId && !Database::fetch('SELECT id FROM products WHERE slug = ?', [$p[2]])) {
        Database::insert(
            'INSERT INTO products (category_id, name, slug, sku, description, price, cost_price, stock, image, is_featured, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
            [$catId, $p[1], $p[2], $p[3], $p[4], $p[5], $p[6], $p[7], $p[8], $p[9]]
        );
    }
}

// 6. Insert sample suppliers
if ((int) (Database::fetch('SELECT COUNT(*) AS cnt FROM suppliers')['cnt'] ?? 0) === 0) {
    $suppliers = [
        ['Apex Tech Wholesale', 'Marcus Lin', 'orders@apextech.example', '555-0201', '450 Harbor Way, San Jose, CA', 'Primary electronics and audio hardware distributor.'],
        ['Northwind Apparel & Goods', 'Elena Brooks', 'supply@northwind.example', '555-0202', '88 Textile Row, Portland, OR', 'Cotton apparel, bags, and soft goods.'],
        ['Artisan Living Co.', 'David Park', 'wholesale@artisanliving.example', '555-0203', '12 Oak Industrial Park, Austin, TX', 'Home lighting, ceramics, and stationery.'],
    ];
    foreach ($suppliers as $sup) {
        Database::insert('INSERT INTO suppliers (name, contact_name, email, phone, address, notes, is_active) VALUES (?, ?, ?, ?, ?, ?, 1)', $sup);
    }
}

// 7. Insert initial stock movement logs if empty
if ((int) (Database::fetch('SELECT COUNT(*) AS cnt FROM stock_movements')['cnt'] ?? 0) === 0) {
    $firstSupplier = Database::fetch('SELECT id FROM suppliers ORDER BY id ASC LIMIT 1');
    $supplierId = $firstSupplier ? (int) $firstSupplier['id'] : null;
    foreach (Database::fetchAll('SELECT id, stock, cost_price FROM products') as $prod) {
        $qty = (int) $prod['stock'];
        $unitCost = (float) $prod['cost_price'];
        Database::insert(
            'INSERT INTO stock_movements (product_id, supplier_id, type, quantity_change, quantity_before, quantity_after, unit_cost, total_cost, reference, notes)
             VALUES (?, ?, ?, ?, 0, ?, ?, ?, ?, ?)',
            [(int) $prod['id'], $supplierId, 'purchase', $qty, $qty, $unitCost, round($qty * $unitCost, 2), 'PO-INIT-001', 'Initial opening inventory from supplier']
        );
    }
}

// 8. Insert sample operating expenses if empty
if ((int) (Database::fetch('SELECT COUNT(*) AS cnt FROM expenses')['cnt'] ?? 0) === 0) {
    $today = date('Y-m-d');
    $expenses = [
        ['Shipping & Packaging', 'Cardboard mailers and packing tape', 42.50, $today, 'EXP-PKG-01'],
        ['Marketing & Ads', 'Social media product promotion', 65.00, date('Y-m-d', strtotime('-5 days')), 'EXP-MKT-01'],
        ['Software & Hosting', 'Monthly storefront hosting & domain', 24.00, date('Y-m-d', strtotime('-12 days')), 'EXP-HOST-01'],
    ];
    foreach ($expenses as $exp) {
        Database::insert('INSERT INTO expenses (category, title, amount, expense_date, reference) VALUES (?, ?, ?, ?, ?)', $exp);
    }
}

echo "Setup completed!\n";
echo "Demo Admin:    admin@example.com / admin123\n";
echo "Demo Customer: customer@example.com / customer123\n";
