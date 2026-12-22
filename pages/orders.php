<?php
if (!Auth::requireLogin()) {
    return;
}

$user = currentUser();
$orders = Order::forUser((int) $user['id']);
$title = lang('orders.title');

require rootPath('includes/header.php');
?>

<h1><?= elang('orders.title') ?></h1>

<?php if (empty($orders)): ?>
    <div class="empty-state card">
        <h3><?= elang('orders.empty_title') ?></h3>
        <p class="muted"><?= elang('orders.empty_hint') ?></p>
        <a href="<?= e(siteUrl('/products')) ?>" class="btn"><?= elang('orders.start_shopping') ?></a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('orders.order_num') ?></th>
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
                        <td><?= e($order['created_at']) ?></td>
                        <td><span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span></td>
                        <td><span class="tag <?= e(statusBadgeClass($order['payment_status'])) ?>"><?= e(statusText($order['payment_status'])) ?></span></td>
                        <td><strong><?= e(formatMoney($order['total'])) ?></strong></td>
                        <td><a href="<?= e(siteUrl('/orders/' . $order['id'])) ?>" class="btn btn-sm btn-secondary"><?= elang('orders.details') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require rootPath('includes/footer.php'); ?>
