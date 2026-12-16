<?php

namespace App\Models;

use App\Core\Database;

/**
 * Order Model
 *
 * Handles database queries for customer orders.
 */
class Order
{
    public static function create(array $data): int
    {
        return Database::insert(
            'INSERT INTO orders (
                user_id, order_number, subtotal, tax, shipping_fee, total,
                status, payment_method, payment_status,
                shipping_name, shipping_phone, shipping_address, notes
             ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $data['user_id'],
                $data['order_number'],
                $data['subtotal'],
                $data['tax'],
                $data['shipping_fee'],
                $data['total'],
                $data['status'] ?? 'pending',
                $data['payment_method'] ?? 'cod',
                $data['payment_status'] ?? 'unpaid',
                $data['shipping_name'],
                $data['shipping_phone'],
                $data['shipping_address'],
                $data['notes'] ?? null,
            ]
        );
    }

    public static function forUser(int $userId): array
    {
        return Database::fetchAll(
            'SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC',
            [$userId]
        );
    }

    public static function all(): array
    {
        return Database::fetchAll(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             ORDER BY o.id DESC'
        );
    }

    public static function recent(int $limit = 5): array
    {
        return Database::fetchAll(
            'SELECT o.*, u.name AS customer_name
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             ORDER BY o.id DESC
             LIMIT ' . (int) $limit
        );
    }

    public static function find(int $id): ?array
    {
        return Database::fetch(
            'SELECT o.*, u.name AS customer_name, u.email AS customer_email
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             WHERE o.id = ?',
            [$id]
        );
    }

    public static function updateStatus(int $id, string $status, ?string $paymentStatus = null): int
    {
        if ($paymentStatus !== null) {
            return Database::execute(
                'UPDATE orders SET status = ?, payment_status = ? WHERE id = ?',
                [$status, $paymentStatus, $id]
            );
        }

        return Database::execute('UPDATE orders SET status = ? WHERE id = ?', [$status, $id]);
    }

    public static function stats(): array
    {
        $row = Database::fetch(
            "SELECT COUNT(*) AS total_orders,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS total_revenue
             FROM orders"
        );
        return [
            'total_orders' => (int) ($row['total_orders'] ?? 0),
            'total_revenue' => (float) ($row['total_revenue'] ?? 0),
        ];
    }

    /**
     * Aggregate order count and non-cancelled revenue grouped by a MySQL DATE_FORMAT string.
     */
    public static function seriesSince(string $sqlFormat, string $since): array
    {
        $rows = Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '{$sqlFormat}') AS bucket,
                    COUNT(*) AS order_count,
                    COALESCE(SUM(CASE WHEN status != 'cancelled' THEN total ELSE 0 END), 0) AS revenue
             FROM orders
             WHERE created_at >= ?
             GROUP BY DATE_FORMAT(created_at, '{$sqlFormat}')",
            [$since]
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['bucket']] = [
                'orders' => (int) $row['order_count'],
                'revenue' => round((float) $row['revenue'], 2),
            ];
        }
        return $indexed;
    }

    public static function databaseTimestamp(): int
    {
        $row = Database::fetch('SELECT NOW() AS now_dt');
        return strtotime($row['now_dt'] ?? 'now') ?: time();
    }
}
