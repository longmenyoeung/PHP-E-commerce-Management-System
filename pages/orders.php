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
    <div class="card orders-card">
        <div class="table-wrap">
            <table class="table orders-table">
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
                        <td class="order-cell-num" data-label="<?= elang('orders.order_num') ?>">
                            <a href="<?= e(siteUrl('/orders/' . $order['id'])) ?>" class="order-num-link"><strong><?= e($order['order_number']) ?></strong></a>
                        </td>
                        <td class="order-cell-date" data-label="<?= elang('orders.date') ?>"><span class="order-date-text"><?= e($order['created_at']) ?></span></td>
                        <td class="order-cell-status" data-label="<?= elang('orders.status') ?>"><span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span></td>
                        <td class="order-cell-payment" data-label="<?= elang('orders.payment') ?>"><span class="tag <?= e(statusBadgeClass($order['payment_status'])) ?>"><?= e(statusText($order['payment_status'])) ?></span></td>
                        <td class="order-cell-total" data-label="<?= elang('orders.total') ?>"><strong class="order-total-amount"><?= e(formatMoney($order['total'])) ?></strong></td>
                        <td class="order-cell-action"><a href="<?= e(siteUrl('/orders/' . $order['id'])) ?>" class="btn btn-sm btn-secondary"><?= elang('orders.details') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require rootPath('includes/footer.php'); ?>
