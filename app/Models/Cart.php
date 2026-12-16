<?php

namespace App\Models;

use App\Core\Database;

/**
 * Cart Model
 *
 * Represents a shopping cart linked to either a logged-in user or a guest session.
 */
class Cart
{
    public static function findByUserId(int $userId): ?array
    {
        return Database::fetch('SELECT * FROM carts WHERE user_id = ? LIMIT 1', [$userId]);
    }

    public static function findBySessionId(string $sessionId): ?array
    {
        return Database::fetch('SELECT * FROM carts WHERE session_id = ? AND user_id IS NULL LIMIT 1', [$sessionId]);
    }

    public static function create(?int $userId, ?string $sessionId): int
    {
        return Database::insert(
            'INSERT INTO carts (user_id, session_id) VALUES (?, ?)',
            [$userId, $sessionId]
        );
    }

    public static function assignToUser(int $cartId, int $userId): int
    {
        return Database::execute(
            'UPDATE carts SET user_id = ?, session_id = NULL WHERE id = ?',
            [$userId, $cartId]
        );
    }

    public static function delete(int $cartId): int
    {
        return Database::execute('DELETE FROM carts WHERE id = ?', [$cartId]);
    }

    /**
     * Aggregate shopping carts created since a timestamp grouped by a MySQL DATE_FORMAT string.
     */
    public static function seriesSince(string $sqlFormat, string $since): array
    {
        $rows = Database::fetchAll(
            "SELECT DATE_FORMAT(created_at, '{$sqlFormat}') AS bucket,
                    COUNT(*) AS cart_count
             FROM carts
             WHERE created_at >= ?
             GROUP BY DATE_FORMAT(created_at, '{$sqlFormat}')",
            [$since]
        );

        $indexed = [];
        foreach ($rows as $row) {
            $indexed[$row['bucket']] = (int) $row['cart_count'];
        }
        return $indexed;
    }
}
