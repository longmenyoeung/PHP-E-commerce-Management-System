<?php

namespace App\Models;

use App\Core\Database;

/**
 * Category Model
 *
 * Handles database queries for the `categories` table.
 */
class Category
{
    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT c.*, COUNT(p.id) AS product_count
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.is_active = 1
             GROUP BY c.id
             ORDER BY c.name ASC'
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE id = ?', [$id]);
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch('SELECT * FROM categories WHERE slug = ?', [$slug]);
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO categories (name, slug, description) VALUES (?, ?, ?)',
            [$data['name'], $data['slug'], $data['description'] ?? null]
        );
    }

    public static function update(int $id, array $data): int
    {
        return Database::execute(
            'UPDATE categories SET name = ?, slug = ?, description = ? WHERE id = ?',
            [$data['name'], $data['slug'], $data['description'] ?? null, $id]
        );
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM categories WHERE id = ?', [$id]);
    }
}
