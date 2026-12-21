<?php
if (!Auth::requireAdmin()) {
    return;
}

$orders = Order::all();
$title = __('admin.orders.title');

require base_path('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= e__('admin.orders.total', ['count' => count($orders)]) ?></p>
</div>

<div class="card">
    <?php if (empty($orders)): ?>
        <p class="muted"><?= e__('dash.no_orders_yet') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('orders.order_num') ?></th>
                    <th><?= e__('dash.customer') ?></th>
                    <th><?= e__('orders.date') ?></th>
                    <th><?= e__('orders.status') ?></th>
                    <th><?= e__('orders.payment') ?></th>
                    <th><?= e__('orders.total') ?></th>
                    <th></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td><strong><?= e($order['order_number']) ?></strong></td>
                        <td>
                            <?= e($order['customer_name']) ?><br>
                            <small class="muted"><?= e($order['customer_email']) ?></small>
                        </td>
                        <td><?= e($order['created_at']) ?></td>
                        <td><span class="tag <?= e(status_badge_class($order['status'])) ?>"><?= e(translate_status($order['status'])) ?></span></td>
                        <td><span class="tag <?= e(status_badge_class($order['payment_status'])) ?>"><?= e(translate_status($order['payment_status'])) ?></span></td>
                        <td><strong><?= e(money($order['total'])) ?></strong></td>
                        <td><a href="<?= e(url('/admin/orders/' . $order['id'])) ?>" class="btn btn-sm btn-secondary"><?= e__('admin.orders.manage') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require base_path('includes/admin_footer.php'); ?>
