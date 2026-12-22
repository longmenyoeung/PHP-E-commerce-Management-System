<?php
if (!Auth::requireAdmin()) {
    return;
}

$orders = Order::all();
$title = lang('admin.orders.title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('admin.orders.total', ['count' => count($orders)]) ?></p>
</div>

<div class="card">
    <?php if (empty($orders)): ?>
        <p class="muted"><?= elang('dash.no_orders_yet') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('orders.order_num') ?></th>
                    <th><?= elang('dash.customer') ?></th>
                    <th><?= elang('orders.date') ?></th>
                    <th><?= elang('orders.status') ?></th>
                    <th><?= elang('orders.payment') ?></th>
                    <th><?= elang('orders.total') ?></th>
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
                        <td><span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span></td>
                        <td><span class="tag <?= e(statusBadgeClass($order['payment_status'])) ?>"><?= e(statusText($order['payment_status'])) ?></span></td>
                        <td><strong><?= e(formatMoney($order['total'])) ?></strong></td>
                        <td><a href="<?= e(siteUrl('/admin/orders/' . $order['id'])) ?>" class="btn btn-sm btn-secondary"><?= elang('admin.orders.manage') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
