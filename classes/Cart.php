<?php

/**
 * Cart Class
 *
 * Manages shopping carts, cart items, totals calculation, and guest-cart merging.
 */
class Cart
{
    public function getOrCreateCartId(): int
    {
        $user = auth_user();
        if ($user) {
            $cart = Database::fetch('SELECT * FROM carts WHERE user_id = ? LIMIT 1', [(int) $user['id']]);
            if ($cart) {
                return (int) $cart['id'];
            }
            return Database::insert('INSERT INTO carts (user_id, session_id) VALUES (?, NULL)', [(int) $user['id']]);
        }

        $sessionId = session_id();
        $cart = Database::fetch('SELECT * FROM carts WHERE session_id = ? AND user_id IS NULL LIMIT 1', [$sessionId]);
        if ($cart) {
            return (int) $cart['id'];
        }
        return Database::insert('INSERT INTO carts (user_id, session_id) VALUES (NULL, ?)', [$sessionId]);
    }

    public function getSummary(): array
    {
        $cartId = $this->getOrCreateCartId();
        $items = Database::fetchAll(
            'SELECT ci.id, ci.cart_id, ci.product_id, ci.quantity,
                    p.name, p.slug, p.price, p.stock, p.image, p.is_active
             FROM cart_items ci
             INNER JOIN products p ON p.id = ci.product_id
             WHERE ci.cart_id = ?
             ORDER BY ci.id ASC',
            [$cartId]
        );

        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($items as &$item) {
            $item['line_total'] = (float) $item['price'] * (int) $item['quantity'];
            $subtotal += $item['line_total'];
            $itemCount += (int) $item['quantity'];
        }
        unset($item);

        $taxRate = (float) setting('app.tax_rate', 0.08);
        $baseShipping = (float) setting('app.shipping_fee', 9.99);
        $freeThreshold = (float) setting('app.free_shipping_threshold', 100.00);

        $tax = round($subtotal * $taxRate, 2);
        $shippingFee = ($subtotal <= 0 || $subtotal >= $freeThreshold) ? 0.00 : $baseShipping;
        $total = round($subtotal + $tax + $shippingFee, 2);

        return [
            'cart_id' => $cartId,
            'items' => $items,
            'item_count' => $itemCount,
            'subtotal' => round($subtotal, 2),
            'tax' => $tax,
            'shipping_fee' => $shippingFee,
            'total' => $total,
        ];
    }

    public function addItem(int $productId, int $quantity = 1): array
    {
        $product = Product::find($productId);
        if (!$product || (int) $product['is_active'] !== 1) {
            return ['ok' => false, 'message' => __('msg.cart_unavailable')];
        }

        if ($quantity < 1) {
            $quantity = 1;
        }

        $cartId = $this->getOrCreateCartId();
        $existing = $this->findItem($cartId, $productId);
        $desiredQty = ($existing ? (int) $existing['quantity'] : 0) + $quantity;

        if ($desiredQty > (int) $product['stock']) {
            return ['ok' => false, 'message' => __('msg.cart_stock_limit', ['stock' => $product['stock']])];
        }

        if ($existing) {
            Database::execute('UPDATE cart_items SET quantity = quantity + ? WHERE id = ?', [$quantity, $existing['id']]);
        } else {
            Database::insert('INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)', [$cartId, $productId, $quantity]);
        }

        return ['ok' => true, 'message' => __('msg.cart_added', ['name' => $product['name']])];
    }

    public function updateQuantity(int $productId, int $quantity): array
    {
        $cartId = $this->getOrCreateCartId();

        if ($quantity <= 0) {
            Database::execute('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cartId, $productId]);
            return ['ok' => true, 'message' => __('msg.cart_removed')];
        }

        $product = Product::find($productId);
        if (!$product) {
            return ['ok' => false, 'message' => __('msg.cart_not_found')];
        }

        if ($quantity > (int) $product['stock']) {
            return ['ok' => false, 'message' => __('msg.cart_stock_limit', ['stock' => $product['stock']])];
        }

        Database::execute('UPDATE cart_items SET quantity = ? WHERE cart_id = ? AND product_id = ?', [$quantity, $cartId, $productId]);
        return ['ok' => true, 'message' => __('msg.cart_updated')];
    }

    public function removeItem(int $productId): void
    {
        $cartId = $this->getOrCreateCartId();
        Database::execute('DELETE FROM cart_items WHERE cart_id = ? AND product_id = ?', [$cartId, $productId]);
    }

    public function clearCart(): void
    {
        $cartId = $this->getOrCreateCartId();
        Database::execute('DELETE FROM cart_items WHERE cart_id = ?', [$cartId]);
    }

    public function mergeGuestCart(int $userId, string $guestSessionId): void
    {
        if ($guestSessionId === '') {
            return;
        }

        $guestCart = Database::fetch('SELECT * FROM carts WHERE session_id = ? AND user_id IS NULL LIMIT 1', [$guestSessionId]);
        if (!$guestCart) {
            return;
        }

        $userCart = Database::fetch('SELECT * FROM carts WHERE user_id = ? LIMIT 1', [$userId]);
        if (!$userCart) {
            Database::execute('UPDATE carts SET user_id = ?, session_id = NULL WHERE id = ?', [$userId, (int) $guestCart['id']]);
            return;
        }

        $guestItems = Database::fetchAll('SELECT product_id, quantity FROM cart_items WHERE cart_id = ?', [(int) $guestCart['id']]);
        foreach ($guestItems as $item) {
            $existing = $this->findItem((int) $userCart['id'], (int) $item['product_id']);
            if ($existing) {
                Database::execute(
                    'UPDATE cart_items SET quantity = quantity + ? WHERE id = ?',
                    [(int) $item['quantity'], $existing['id']]
                );
            } else {
                Database::insert(
                    'INSERT INTO cart_items (cart_id, product_id, quantity) VALUES (?, ?, ?)',
                    [(int) $userCart['id'], (int) $item['product_id'], (int) $item['quantity']]
                );
            }
        }

        Database::execute('DELETE FROM carts WHERE id = ?', [(int) $guestCart['id']]);
    }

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

    private function findItem(int $cartId, int $productId): ?array
    {
        return Database::fetch(
            'SELECT * FROM cart_items WHERE cart_id = ? AND product_id = ?',
            [$cartId, $productId]
        );
    }
}
