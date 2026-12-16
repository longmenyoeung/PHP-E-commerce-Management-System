<?php

namespace App\Models;

use App\Core\Database;

/**
 * CartItem Model
 *
 * Manages products and quantities inside a shopping cart.
 */
class CartItem
{
    public static function forCart(int $cartId): array
    {
        return Database::fetchAll(
            'SELECT ci.id, ci.cart_id, ci.product_id, ci.quantity,
                    p.name, p.slug, p.price, p.stock, p.image, p.is_active
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?
             ORDER BY ci.id ASC',
            [$cartId]
        );
    }

    public static function findItem(int $cartId, int $productId): ?array
    {
        return Database::fetch(
            'SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?',
            [$cartId, $productId]
        );
    }

    public static function addOrIncrement(int $cartId, int $productId, int $quantity): void
    {
        $existing = self::findItem($cartId, $productId);
        if ($existing) {
            Database::execute(
                'UPDATE cart_items SET quantity = quantity + ? WHERE id = ?',
                [$quantity, $existing['id']]
            );
            return;
        }

        Database::insert(
            'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)',
            [$cartId, $productId, $quantity]
        );
    }

    public static function updateQuantity(int $cartId, int $productId, int $quantity): int
    {
        if ($quantity <= 0) {
            return self::remove($cartId, $productId);
        }

        return Database::execute(
            'UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?',
            [$quantity, $cartId, $productId]
        );
    }

    public static function remove(int $cartId, int $productId): int
    {
        return Database::execute(
            'DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?',
            [$cartId, $productId]
        );
    }

    public static function clear(int $cartId): int
    {
        return Database::execute('DELETE FROM cart_items WHERE cart_id = ?', [$cartId]);
    }
}
