<?php

namespace App\Models;

use App\Core\Database;

/**
 * OrderItem Model
 *
 * Stores line items belonging to an order (captures price & name at purchase time).
 */
class OrderItem
{
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO order_items (order_id, product_id, product_name, unit_price, unit_cost, quantity, line_total)
             VALUES (?, ?, ?, ?, ?, ?, ?)',
            [
                $data['order_id'],
                $data['product_id'],
                $data['product_name'],
                $data['unit_price'],
                $data['unit_cost'] ?? 0.00,
                $data['quantity'],
                $data['line_total'],
            ]
        );
    }

    public static function forOrder(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT oi.*, p.slug AS product_slug, p.image AS product_image
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?',
            [$orderId]
        );
    }
}
