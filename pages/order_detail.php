<?php
if (!Auth::requireLogin()) {
    return;
}

$id = (int) ($routeParams['orderId'] ?? 0);
$order = Order::find($id);
$user = auth_user();

if (!$order || (int) $order['user_id'] !== (int) $user['id']) {
    http_response_code(404);
    render_page('404', ['title' => '404', 'path' => request_path()], 'app');
    return;
}

$items = Order::items((int) $order['id']);
$title = __('orders.order_title', ['num' => $order['order_number']]);

require base_path('includes/header.php');
?>

<div class="section-header">
    <div>
        <h1><?= e__('orders.order_title', ['num' => $order['order_number']]) ?></h1>
        <p class="muted"><?= e__('orders.placed_on', ['date' => $order['created_at']]) ?></p>
    </div>
    <a href="<?= e(url('/orders')) ?>" class="btn btn-secondary">&larr; <?= e__('orders.back') ?></a>
</div>

<div class="cart-layout">
    <div class="card">
        <h3><?= e__('orders.items') ?></h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('cart.product') ?></th>
                    <th><?= e__('orders.unit_price') ?></th>
                    <th><?= e__('orders.qty') ?></th>
                    <th><?= e__('orders.line_total') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['product_name']) ?></td>
                        <td><?= e(money($item['unit_price'])) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><strong><?= e(money($item['line_total'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="card summary-card">
        <h3><?= e__('orders.order_details') ?></h3>
        <p><strong><?= e__('orders.status') ?>:</strong> <span class="tag <?= e(status_badge_class($order['status'])) ?>"><?= e(translate_status($order['status'])) ?></span></p>
        <p><strong><?= e__('orders.payment') ?>:</strong> <?= e(strtoupper($order['payment_method'])) ?> (<span class="tag <?= e(status_badge_class($order['payment_status'])) ?>"><?= e(translate_status($order['payment_status'])) ?></span>)</p>
        <p><strong><?= e__('orders.ship_to') ?>:</strong><br>
            <?= e($order['shipping_name']) ?><br>
            <?= e($order['shipping_phone']) ?><br>
            <?= nl2br(e($order['shipping_address'])) ?>
        </p>
        <hr>
        <div class="summary-row"><span><?= e__('cart.subtotal') ?></span><span><?= e(money($order['subtotal'])) ?></span></div>
        <div class="summary-row"><span><?= e__('checkout.tax') ?></span><span><?= e(money($order['tax'])) ?></span></div>
        <div class="summary-row"><span><?= e__('cart.shipping') ?></span><span><?= e(money($order['shipping_fee'])) ?></span></div>
        <hr>
        <div class="summary-row summary-total">
            <strong><?= e__('cart.total') ?></strong>
            <strong><?= e(money($order['total'])) ?></strong>
        </div>
    </aside>
</div>

<?php require base_path('includes/footer.php'); ?>
