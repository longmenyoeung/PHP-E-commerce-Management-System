<?php

use App\Core\Database;

return function (): void {
    $categoryMap = [];
    foreach (Database::fetchAll('SELECT id, slug FROM categories') as $cat) {
        $categoryMap[$cat['slug']] = (int) $cat['id'];
    }

    $products = [
        [
            'category' => 'electronics',
            'name' => 'Wireless Noise-Canceling Headphones',
            'slug' => 'wireless-noise-canceling-headphones',
            'sku' => 'ELEC-1001',
            'description' => 'Over-ear Bluetooth 5.3 headphones with 35-hour battery life and rich studio sound.',
            'price' => 149.99,
            'stock' => 25,
            'image' => 'assets/images/product-headphones.svg',
            'is_featured' => 1,
        ],
        [
            'category' => 'electronics',
            'name' => 'Mechanical Compact Keyboard',
            'slug' => 'mechanical-compact-keyboard',
            'sku' => 'ELEC-1002',
            'description' => '75% layout tactile mechanical keyboard with warm white backlight and USB-C.',
            'price' => 89.50,
            'stock' => 18,
            'image' => 'assets/images/product-keyboard.svg',
            'is_featured' => 1,
        ],
        [
            'category' => 'electronics',
            'name' => 'Smart Fitness Watch',
            'slug' => 'smart-fitness-watch',
            'sku' => 'ELEC-1003',
            'description' => 'AMOLED display, heart rate monitor, sleep tracking, and 7-day battery.',
            'price' => 119.00,
            'stock' => 15,
            'image' => 'assets/images/product-watch.svg',
            'is_featured' => 1,
        ],
        [
            'category' => 'clothing',
            'name' => 'Classic Cotton Hoodie',
            'slug' => 'classic-cotton-hoodie',
            'sku' => 'CLTH-2001',
            'description' => 'Heavyweight 100% organic cotton fleece hoodie built for daily comfort.',
            'price' => 54.00,
            'stock' => 40,
            'image' => 'assets/images/product-hoodie.svg',
            'is_featured' => 1,
        ],
        [
            'category' => 'clothing',
            'name' => 'Everyday Canvas Backpack',
            'slug' => 'everyday-canvas-backpack',
            'sku' => 'CLTH-2002',
            'description' => 'Water-resistant 20L backpack with padded 15-inch laptop sleeve.',
            'price' => 64.99,
            'stock' => 22,
            'image' => 'assets/images/product-backpack.svg',
            'is_featured' => 0,
        ],
        [
            'category' => 'home-living',
            'name' => 'Minimalist LED Desk Lamp',
            'slug' => 'minimalist-led-desk-lamp',
            'sku' => 'HOME-3001',
            'description' => 'Adjustable aluminum desk lamp with 3 color temperatures and stepless dimming.',
            'price' => 42.00,
            'stock' => 30,
            'image' => 'assets/images/product-lamp.svg',
            'is_featured' => 1,
        ],
        [
            'category' => 'home-living',
            'name' => 'Pour-Over Ceramic Coffee Set',
            'slug' => 'pour-over-ceramic-coffee-set',
            'sku' => 'HOME-3002',
            'description' => 'Handcrafted stoneware dripper and carafe for smooth morning brews.',
            'price' => 38.00,
            'stock' => 16,
            'image' => 'assets/images/product-coffee.svg',
            'is_featured' => 0,
        ],
        [
            'category' => 'books-stationery',
            'name' => 'Hardcover Dotted Notebook',
            'slug' => 'hardcover-dotted-notebook',
            'sku' => 'BOOK-4001',
            'description' => '192 pages of thick 120gsm fountain-pen-friendly paper with lay-flat binding.',
            'price' => 18.50,
            'stock' => 60,
            'image' => 'assets/images/product-notebook.svg',
            'is_featured' => 0,
        ],
    ];

    foreach ($products as $p) {
        $categoryId = $categoryMap[$p['category']] ?? null;
        if (!$categoryId) {
            continue;
        }
        $exists = Database::fetch('SELECT id FROM products WHERE slug = ?', [$p['slug']]);
        if (!$exists) {
            Database::insert(
                'INSERT INTO products (category_id, name, slug, sku, description, price, stock, image, is_featured, is_active)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 1)',
                [$categoryId, $p['name'], $p['slug'], $p['sku'], $p['description'], $p['price'], $p['stock'], $p['image'], $p['is_featured']]
            );
        }
    }
};
