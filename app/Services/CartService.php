<?php

namespace App\Services;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;

/**
 * CartService
 *
 * Manages shopping cart items and calculates totals (subtotal, tax, shipping, grand total).
 */
class CartService
{
    public function getOrCreateCartId(): int
    {
        $user = auth_user();
        if ($user) {
            $cart = Cart::findByUserId((int) $user['id']);
            return $cart ? (int) $cart['id'] : Cart::create((int) $user['id'], null);
        }

        $sessionId = session_id();
        $cart = Cart::findBySessionId($sessionId);
        return $cart ? (int) $cart['id'] : Cart::create(null, $sessionId);
    }

    public function getCartSummary(): array
    {
        $cartId = $this->getOrCreateCartId();
        $items = CartItem::forCart($cartId);

        $subtotal = 0.0;
        $itemCount = 0;

        foreach ($items as &$item) {
            $item['line_total'] = (float) $item['price'] * (int) $item['quantity'];
            $subtotal += $item['line_total'];
            $itemCount += (int) $item['quantity'];
        }
        unset($item);

        $taxRate = (float) config('app.tax_rate', 0.08);
        $baseShipping = (float) config('app.shipping_fee', 9.99);
        $freeThreshold = (float) config('app.free_shipping_threshold', 100.00);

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
        $existing = CartItem::findItem($cartId, $productId);
        $desiredQty = ($existing ? (int) $existing['quantity'] : 0) + $quantity;

        if ($desiredQty > (int) $product['stock']) {
            return ['ok' => false, 'message' => __('msg.cart_stock_limit', ['stock' => $product['stock']])];
        }

        CartItem::addOrIncrement($cartId, $productId, $quantity);
        return ['ok' => true, 'message' => __('msg.cart_added', ['name' => $product['name']])];
    }

    public function updateQuantity(int $productId, int $quantity): array
    {
        $cartId = $this->getOrCreateCartId();

        if ($quantity <= 0) {
            CartItem::remove($cartId, $productId);
            return ['ok' => true, 'message' => __('msg.cart_removed')];
        }

        $product = Product::find($productId);
        if (!$product) {
            return ['ok' => false, 'message' => __('msg.cart_not_found')];
        }

        if ($quantity > (int) $product['stock']) {
            return ['ok' => false, 'message' => __('msg.cart_stock_limit', ['stock' => $product['stock']])];
        }

        CartItem::updateQuantity($cartId, $productId, $quantity);
        return ['ok' => true, 'message' => __('msg.cart_updated')];
    }

    public function removeItem(int $productId): void
    {
        $cartId = $this->getOrCreateCartId();
        CartItem::remove($cartId, $productId);
    }

    public function clearCart(): void
    {
        $cartId = $this->getOrCreateCartId();
        CartItem::clear($cartId);
    }

    public function mergeGuestCart(int $userId, string $guestSessionId): void
    {
        if ($guestSessionId === '') {
            return;
        }

        $guestCart = Cart::findBySessionId($guestSessionId);
        if (!$guestCart) {
            return;
        }

        $userCart = Cart::findByUserId($userId);
        if (!$userCart) {
            Cart::assignToUser((int) $guestCart['id'], $userId);
            return;
        }

        $guestItems = CartItem::forCart((int) $guestCart['id']);
        foreach ($guestItems as $item) {
            CartItem::addOrIncrement((int) $userCart['id'], (int) $item['product_id'], (int) $item['quantity']);
        }

        Cart::delete((int) $guestCart['id']);
    }
}
