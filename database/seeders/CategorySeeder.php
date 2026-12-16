<?php

use App\Core\Database;

return function (): void {
    $categories = [
        ['name' => 'Electronics', 'slug' => 'electronics', 'description' => 'Laptops, headphones, smart gadgets, and accessories.'],
        ['name' => 'Clothing', 'slug' => 'clothing', 'description' => 'Everyday essentials, jackets, and comfortable apparel.'],
        ['name' => 'Home & Living', 'slug' => 'home-living', 'description' => 'Coffee makers, desk lamps, and modern home goods.'],
        ['name' => 'Books & Stationery', 'slug' => 'books-stationery', 'description' => 'Notebooks, tech guides, and workspace supplies.'],
    ];

    foreach ($categories as $category) {
        $exists = Database::fetch('SELECT id FROM categories WHERE slug = ?', [$category['slug']]);
        if (!$exists) {
            Database::insert(
                'INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)',
                [$category['name'], $category['slug'], $category['description']]
            );
        }
    }
};
