<?php
if (!Auth::requireAdmin()) {
    return;
}

$orderId = (int) ($pageParams['orderId'] ?? 0);

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo("/admin/orders/{$orderId}");
        return;
    }

    $allowedStatuses = ['pending', 'processing', 'shipped', 'delivered', 'cancelled'];
    $allowedPayment = ['unpaid', 'paid', 'refunded'];

    $status = (string) postParam('status', 'pending');
    $paymentStatus = (string) postParam('payment_status', 'unpaid');

    if (!in_array($status, $allowedStatuses, true) || !in_array($paymentStatus, $allowedPayment, true)) {
        setFlash('error', lang('msg.order_status_invalid'));
        redirectTo("/admin/orders/{$orderId}");
        return;
    }

    Order::updateStatus($orderId, $status, $paymentStatus);
    setFlash('success', lang('msg.order_status_updated'));
    redirectTo("/admin/orders/{$orderId}");
    return;
}

$order = Order::find($orderId);
if (!$order) {
    setFlash('error', lang('msg.order_not_found'));
    redirectTo('/admin/orders');
    return;
}

$items = Order::items((int) $order['id']);
$title = lang('orders.order_title', ['num' => $order['order_number']]);

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <a href="<?= e(siteUrl('/admin/orders')) ?>" class="btn btn-sm btn-secondary">&larr; <?= elang('orders.back') ?></a>
    <div class="actions-cell">
        <span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span>
        <span class="tag <?= e(statusBadgeClass($order['payment_status'])) ?>"><?= e(statusText($order['payment_status'])) ?></span>
    </div>
</div>

<div class="admin-grid">
    <section class="card">
        <h3 class="admin-card-title"><?= elang('admin.orders.items_in', ['num' => $order['order_number']]) ?></h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('cart.product') ?></th>
                    <th><?= elang('orders.unit_price') ?></th>
                    <th><?= elang('orders.qty') ?></th>
                    <th><?= elang('cart.total') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= e($item['product_name']) ?></td>
                        <td><?= e(formatMoney($item['unit_price'])) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><strong><?= e(formatMoney($item['line_total'])) ?></strong></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="order-summary-grid">
            <div class="order-summary-item">
                <small><?= elang('cart.subtotal') ?></small>
                <strong><?= e(formatMoney($order['subtotal'])) ?></strong>
            </div>
            <div class="order-summary-item">
                <small><?= elang('checkout.tax') ?></small>
                <strong><?= e(formatMoney($order['tax'])) ?></strong>
            </div>
            <div class="order-summary-item">
                <small><?= elang('cart.shipping') ?></small>
                <strong><?= e(formatMoney($order['shipping_fee'])) ?></strong>
            </div>
            <div class="order-summary-item">
                <small><?= elang('admin.orders.grand_total') ?></small>
                <strong><?= e(formatMoney($order['total'])) ?></strong>
            </div>
        </div>
    </section>

    <section class="card">
        <h3><?= elang('admin.orders.update_status') ?></h3>
        <p><strong><?= elang('dash.customer') ?>:</strong> <?= e($order['customer_name']) ?> (<?= e($order['customer_email']) ?>)</p>
        <p><strong><?= elang('orders.ship_to') ?>:</strong><br>
            <?= e($order['shipping_name']) ?><br>
            <?= e($order['shipping_phone']) ?><br>
            <?= nl2br(e($order['shipping_address'])) ?>
        </p>

        <form action="<?= e(siteUrl('/admin/orders/' . $order['id'] . '/status')) ?>" method="POST" class="stack-form">
            <?= csrfInput() ?>
            <div class="form-group">
                <label for="status"><?= elang('admin.orders.order_status') ?></label>
                <select id="status" name="status">
                    <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
                            <?= e(statusText($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="payment_status"><?= elang('admin.orders.payment_status') ?></label>
                <select id="payment_status" name="payment_status">
                    <?php foreach (['unpaid', 'paid', 'refunded'] as $pst): ?>
                        <option value="<?= $pst ?>" <?= $order['payment_status'] === $pst ? 'selected' : '' ?>>
                            <?= e(statusText($pst)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn"><?= elang('admin.orders.save_changes') ?></button>
        </form>
    </section>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
