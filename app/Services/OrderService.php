<?php

namespace App\Services;

use App\Core\Database;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockMovement;
use Exception;

/**
 * OrderService
 *
 * Places an order safely inside a database transaction:
 * 1. Check that the cart is not empty
 * 2. Process payment
 * 3. Subtract stock from each product
 * 4. Save the order and its order items
 * 5. Empty the cart
 */
class OrderService
{
    private $cartService;
    private $paymentService;

    public function __construct($cartService = null, $paymentService = null)
    {
        $this->cartService = $cartService ? $cartService : new CartService();
        $this->paymentService = $paymentService ? $paymentService : new PaymentService();
    }

    public function placeOrder($userId, $shippingData)
    {
        // Step 1: Load cart items and totals
        $summary = $this->cartService->getCartSummary();
        if (empty($summary['items'])) {
            return ['ok' => false, 'message' => __('msg.order_empty')];
        }

        // Step 2: Process payment
        $paymentMethod = $shippingData['payment_method'] ?? 'cod';
        $payment = $this->paymentService->process($paymentMethod, $summary['total']);
        if (!$payment['ok']) {
            return ['ok' => false, 'message' => $payment['message'] ?? 'Payment failed.'];
        }

        // Step 3: Start a database transaction so all SQL queries succeed or fail together
        Database::beginTransaction();

        try {
            // Check and subtract stock for every item while capturing current cost_price & stock
            $itemSnapshots = [];
            foreach ($summary['items'] as $item) {
                $productId = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $productRow = Product::find($productId);
                $beforeStock = $productRow ? (int) $productRow['stock'] : 0;
                $unitCost = $productRow ? (float) ($productRow['cost_price'] ?? 0) : 0.0;

                $updatedRows = Product::decrementStock($productId, $qty);
                if ($updatedRows === 0) {
                    throw new Exception(__('msg.order_no_stock', ['name' => $item['name']]));
                }

                $itemSnapshots[$productId] = [
                    'before' => $beforeStock,
                    'after' => $beforeStock - $qty,
                    'unit_cost' => $unitCost,
                ];
            }

            // Create a unique order number like ORD-20261216-A1B2C3
            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $orderStatus = ($payment['payment_status'] === 'paid') ? 'processing' : 'pending';

            // Save the main order row
            $orderId = Order::create([
                'user_id' => $userId,
                'order_number' => $orderNumber,
                'subtotal' => $summary['subtotal'],
                'tax' => $summary['tax'],
                'shipping_fee' => $summary['shipping_fee'],
                'total' => $summary['total'],
                'status' => $orderStatus,
                'payment_method' => $paymentMethod,
                'payment_status' => $payment['payment_status'],
                'shipping_name' => $shippingData['shipping_name'],
                'shipping_phone' => $shippingData['shipping_phone'],
                'shipping_address' => $shippingData['shipping_address'],
                'notes' => $shippingData['notes'] ?? null,
            ]);

            // Save each product line item in order_items & log stock_movements
            foreach ($summary['items'] as $item) {
                $productId = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $snap = $itemSnapshots[$productId];

                OrderItem::create([
                    'order_id' => $orderId,
                    'product_id' => $productId,
                    'product_name' => $item['name'],
                    'unit_price' => (float) $item['price'],
                    'unit_cost' => $snap['unit_cost'],
                    'quantity' => $qty,
                    'line_total' => (float) $item['line_total'],
                ]);

                StockMovement::create([
                    'product_id' => $productId,
                    'order_id' => $orderId,
                    'user_id' => $userId,
                    'type' => 'sale',
                    'quantity_change' => -$qty,
                    'quantity_before' => $snap['before'],
                    'quantity_after' => $snap['after'],
                    'unit_cost' => $snap['unit_cost'],
                    'total_cost' => round($snap['unit_cost'] * $qty, 2),
                    'reference' => $orderNumber,
                    'notes' => 'Sold via customer checkout',
                ]);
            }

            // Empty the shopping cart and save changes permanently
            $this->cartService->clearCart();
            Database::commit();

            return [
                'ok' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'message' => $payment['message'],
            ];
        } catch (Exception $e) {
            // Something failed -> undo all SQL changes from this checkout
            Database::rollBack();
            app_log('Order placement failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
