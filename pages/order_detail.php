<?php
if (!Auth::requireLogin()) {
    return;
}

$id = (int) ($pageParams['orderId'] ?? 0);
$order = Order::find($id);
$user = currentUser();

if (!$order || (int) $order['user_id'] !== (int) $user['id']) {
    http_response_code(404);
    renderPage('404', ['title' => '404', 'path' => requestPath()], 'app');
    return;
}

$items = Order::items((int) $order['id']);
$title = lang('orders.order_title', ['num' => $order['order_number']]);

require rootPath('includes/header.php');
?>

<div class="section-header">
    <div>
        <h1><?= elang('orders.order_title', ['num' => $order['order_number']]) ?></h1>
        <p class="muted"><?= elang('orders.placed_on', ['date' => $order['created_at']]) ?></p>
    </div>
    <a href="<?= e(siteUrl('/orders')) ?>" class="btn btn-secondary">&larr; <?= elang('orders.back') ?></a>
</div>

<div class="cart-layout">
    <div class="card">
        <h3><?= elang('orders.items') ?></h3>
        <div class="table-wrap">
            <table class="table order-items-table">
                <thead>
                <tr>
                    <th><?= elang('cart.product') ?></th>
                    <th><?= elang('orders.unit_price') ?></th>
                    <th><?= elang('orders.qty') ?></th>
                    <th><?= elang('orders.line_total') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td class="order-item-name" data-label="<?= elang('cart.product') ?>"><strong><?= e($item['product_name']) ?></strong></td>
                        <td class="order-item-price" data-label="<?= elang('orders.unit_price') ?>"><?= e(formatMoney($item['unit_price'])) ?></td>
                        <td class="order-item-qty" data-label="<?= elang('orders.qty') ?>">&times;<?= (int) $item['quantity'] ?></td>
                        <td class="order-item-total" data-label="<?= elang('orders.line_total') ?>"><strong><?= e(formatMoney($item['line_total'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <aside class="card summary-card">
        <h3><?= elang('orders.order_details') ?></h3>
        <p><strong><?= elang('orders.status') ?>:</strong> <span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span></p>
        <p><strong><?= elang('orders.payment') ?>:</strong> <?= e(strtoupper($order['payment_method'])) ?> (<span class="tag <?= e(statusBadgeClass($order['payment_status'])) ?>"><?= e(statusText($order['payment_status'])) ?></span>)</p>
        <p><strong><?= elang('orders.ship_to') ?>:</strong><br>
            <?= e($order['shipping_name']) ?><br>
            <?= e($order['shipping_phone']) ?><br>
            <?= nl2br(e($order['shipping_address'])) ?>
        </p>
        <hr>
        <div class="summary-row"><span><?= elang('cart.subtotal') ?></span><span><?= e(formatMoney($order['subtotal'])) ?></span></div>
        <div class="summary-row"><span><?= elang('checkout.tax') ?></span><span><?= e(formatMoney($order['tax'])) ?></span></div>
        <div class="summary-row"><span><?= elang('cart.shipping') ?></span><span><?= e(formatMoney($order['shipping_fee'])) ?></span></div>
        <hr>
        <div class="summary-row summary-total">
            <strong><?= elang('cart.total') ?></strong>
            <strong><?= e(formatMoney($order['total'])) ?></strong>
        </div>
    </aside>
</div>

<?php require rootPath('includes/footer.php'); ?>
