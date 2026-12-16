<?php

namespace App\Models;

use App\Core\Database;

/**
 * Product Model
 *
 * Handles database queries for the `products` table.
 */
class Product
{
    public static function all(array $filters = []): array
    {
        $sql = 'SELECT p.*, c.name AS category_name, c.slug AS category_slug
                FROM products p
                INNER JOIN categories c ON c.id = p.category_id
                WHERE 1=1';
        $params = [];

        if (!isset($filters['include_inactive']) || !$filters['include_inactive']) {
            $sql .= ' AND p.is_active = 1';
        }

        if (!empty($filters['category_id'])) {
            $sql .= ' AND p.category_id = ?';
            $params[] = (int) $filters['category_id'];
        }

        if (!empty($filters['search'])) {
            $sql .= ' AND (p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)';
            $term = '%' . $filters['search'] . '%';
            $params[] = $term;
            $params[] = $term;
            $params[] = $term;
        }

        $sql .= ' ORDER BY p.id DESC';

        if (!empty($filters['limit'])) {
            $sql .= ' LIMIT ' . (int) $filters['limit'];
        }

        return Database::fetchAll($sql, $params);
    }

    public static function featured(int $limit = 4): array
    {
        return Database::fetchAll(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.is_active = 1 AND p.is_featured = 1
             ORDER BY p.id DESC
             LIMIT ' . (int) $limit
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.id = ?',
            [$id]
        );
    }

    public static function findBySlug(string $slug): ?array
    {
        return Database::fetch(
            'SELECT p.*, c.name AS category_name, c.slug AS category_slug
             FROM products p
             INNER JOIN categories c ON c.id = p.category_id
             WHERE p.slug = ?',
            [$slug]
        );
    }

    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO products (category_id, name, slug, sku, description, price, cost_price, stock, image, is_featured, is_active)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['category_id'],
                $data['name'],
                $data['slug'],
                $data['sku'],
                $data['description'] ?? null,
                $data['price'],
                $data['cost_price'] ?? 0.00,
                $data['stock'],
                $data['image'] ?? null,
                $data['is_featured'] ?? 0,
                $data['is_active'] ?? 1,
            ]
        );
    }

    public static function update(int $id, array $data): int
    {
        return Database::execute(
            'UPDATE products
             SET category_id = ?, name = ?, slug = ?, sku = ?, description = ?, price = ?, cost_price = ?, stock = ?, image = ?, is_featured = ?, is_active = ?
             WHERE id = ?',
            [
                $data['category_id'],
                $data['name'],
                $data['slug'],
                $data['sku'],
                $data['description'] ?? null,
                $data['price'],
                $data['cost_price'] ?? 0.00,
                $data['stock'],
                $data['image'] ?? null,
                $data['is_featured'] ?? 0,
                $data['is_active'] ?? 1,
                $id,
            ]
        );
    }

    public static function decrementStock(int $id, int $quantity): int
    {
        return Database::execute(
            'UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?',
            [$quantity, $id, $quantity]
        );
    }

    public static function delete(int $id): int
    {
        return Database::execute('DELETE FROM products WHERE id = ?', [$id]);
    }

    public static function countAll(): int
    {
        $row = Database::fetch('SELECT COUNT(*) AS total FROM products');
        return (int) ($row['total'] ?? 0);
    }

    public static function lowStock(int $threshold = 10): array
    {
        return Database::fetchAll(
            'SELECT id, name, sku, stock FROM products WHERE stock <= ? ORDER BY stock ASC LIMIT 5',
            [$threshold]
        );
    }
}
