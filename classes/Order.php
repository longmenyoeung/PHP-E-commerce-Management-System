<?php

/**
 * Order Class
 *
 * Handles order queries, payment processing, transactional checkout, and status updates.
 */
class Order
{
    public const PAYMENT_METHODS = ['cod', 'card', 'bank_transfer'];

    public static function processPayment(string $method, float $amount): array
    {
        switch ($method) {
            case 'card':
                return [
                    'ok' => true,
                    'payment_status' => 'paid',
                    'message' => lang('msg.pay_card', ['amount' => formatMoney($amount)]),
                ];

            case 'bank_transfer':
                return [
                    'ok' => true,
                    'payment_status' => 'unpaid',
                    'message' => lang('msg.pay_bank'),
                ];

            default:
                return [
                    'ok' => true,
                    'payment_status' => 'unpaid',
                    'message' => lang('msg.pay_cod'),
                ];
        }
    }

    public static function validateCheckout(array $data): array
    {
        $errors = [];
        $name = trim((string) ($data['shipping_name'] ?? ''));
        $phone = trim((string) ($data['shipping_phone'] ?? ''));
        $address = trim((string) ($data['shipping_address'] ?? ''));
        $paymentMethod = (string) ($data['payment_method'] ?? 'cod');

        if ($name === '' || mb_strlen($name) > 120) {
            $errors['shipping_name'] = lang('msg.checkout_name_req');
        }
        if ($phone === '' || mb_strlen($phone) > 30) {
            $errors['shipping_phone'] = lang('msg.checkout_phone_req');
        }
        if ($address === '' || mb_strlen($address) > 1000) {
            $errors['shipping_address'] = lang('msg.checkout_addr_req');
        }
        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            $errors['payment_method'] = lang('msg.invalid_payment_method');
        }
        return $errors;
    }

    public static function placeOrder(int $userId, array $shippingData, ?Cart $cart = null): array
    {
        $cart = $cart ?? new Cart();
        $summary = $cart->getSummary();
        if (empty($summary['items'])) {
            return ['ok' => false, 'message' => lang('msg.order_empty')];
        }

        $paymentMethod = (string) ($shippingData['payment_method'] ?? 'cod');
        if (!in_array($paymentMethod, self::PAYMENT_METHODS, true)) {
            return ['ok' => false, 'message' => lang('msg.invalid_payment_method')];
        }

        $payment = self::processPayment($paymentMethod, $summary['total']);
        if (!$payment['ok']) {
            return ['ok' => false, 'message' => $payment['message'] ?? 'Payment failed.'];
        }

        Database::beginTransaction();
        try {
            $itemSnapshots = [];
            foreach ($summary['items'] as $item) {
                $productId = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $productRow = Database::fetch(
                    'SELECT id, stock, cost_price, is_active FROM products WHERE id = ? FOR UPDATE',
                    [$productId]
                );
                if (!$productRow || (int) $productRow['is_active'] !== 1) {
                    throw new Exception(lang('msg.cart_unavailable'));
                }
                $beforeStock = (int) $productRow['stock'];
                $unitCost = (float) ($productRow['cost_price'] ?? 0);

                if (Product::decrementStock($productId, $qty) === 0) {
                    throw new Exception(lang('msg.order_no_stock', ['name' => $item['name']]));
                }

                $itemSnapshots[$productId] = [
                    'before' => $beforeStock,
                    'after' => $beforeStock - $qty,
                    'unit_cost' => $unitCost,
                ];
            }

            $orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $orderStatus = ($payment['payment_status'] === 'paid') ? 'processing' : 'pending';

            $orderId = Database::insert(
                'INSERT INTO orders (
                    user_id, order_number, subtotal, tax, shipping_fee, total,
                    status, payment_method, payment_status,
                    shipping_name, shipping_phone, shipping_address, notes
                 ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $userId,
                    $orderNumber,
                    $summary['subtotal'],
                    $summary['tax'],
                    $summary['shipping_fee'],
                    $summary['total'],
                    $orderStatus,
                    $paymentMethod,
                    $payment['payment_status'],
                    $shippingData['shipping_name'],
                    $shippingData['shipping_phone'],
                    $shippingData['shipping_address'],
                    $shippingData['notes'] ?? null,
                ]
            );

            foreach ($summary['items'] as $item) {
                $productId = (int) $item['product_id'];
                $qty = (int) $item['quantity'];
                $snap = $itemSnapshots[$productId];

                Database::insert(
                    'INSERT INTO order_items (order_id, product_id, product_name, unit_price, unit_cost, quantity, line_total)
                     VALUES (?, ?, ?, ?, ?, ?, ?)',
                    [
                        $orderId,
                        $productId,
                        $item['name'],
                        (float) $item['price'],
                        $snap['unit_cost'],
                        $qty,
                        (float) $item['line_total'],
                    ]
                );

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

            $cart->clearCart();
            Database::commit();

            return [
                'ok' => true,
                'order_id' => $orderId,
                'order_number' => $orderNumber,
                'message' => $payment['message'],
            ];
        } catch (Exception $e) {
            Database::rollBack();
            writeLog('Order placement failed: ' . $e->getMessage());
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public static function forUser(int $userId): array
    {
        return Database::fetchAll('SELECT * FROM orders WHERE user_id = ? ORDER BY id DESC', [$userId]);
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

    public static function items(int $orderId): array
    {
        return Database::fetchAll(
            'SELECT oi.*, p.slug AS product_slug, p.image AS product_image
             FROM order_items oi
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE oi.order_id = ?',
            [$orderId]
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

    public static function countOpen(): int
    {
        $row = Database::fetch(
            "SELECT COUNT(*) AS total FROM orders WHERE status NOT IN ('delivered', 'cancelled')"
        );
        return (int) ($row['total'] ?? 0);
    }

    public static function openAlertSummary(): array
    {
        $row = Database::fetch(
            "SELECT COUNT(*) AS open_count, COALESCE(MAX(id), 0) AS latest_id
             FROM orders
             WHERE status NOT IN ('delivered', 'cancelled')"
        ) ?: [];

        $openCount = (int) ($row['open_count'] ?? 0);
        $latestId = (int) ($row['latest_id'] ?? 0);
        $latestOrder = null;

        if ($latestId > 0) {
            $order = Database::fetch(
                'SELECT id, order_number, total, shipping_name, status, created_at
                 FROM orders
                 WHERE id = ?',
                [$latestId]
            );
            if ($order) {
                $latestOrder = [
                    'id' => (int) $order['id'],
                    'order_number' => $order['order_number'],
                    'shipping_name' => $order['shipping_name'],
                    'total_formatted' => formatMoney($order['total']),
                    'status' => $order['status'],
                    'url' => siteUrl('/admin/orders/' . $order['id']),
                ];
            }
        }

        return [
            'ok' => true,
            'open_count' => $openCount,
            'latest_id' => $latestId,
            'latest_order' => $latestOrder,
        ];
    }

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
