<?php
if (!Auth::requireLogin()) {
    return;
}

$user = auth_user();
$orders = Order::forUser((int) $user['id']);
$title = __('orders.title');

require base_path('includes/header.php');
?>

<h1><?= e__('orders.title') ?></h1>

<?php if (empty($orders)): ?>
    <div class="empty-state card">
        <h3><?= e__('orders.empty_title') ?></h3>
        <p class="muted"><?= e__('orders.empty_hint') ?></p>
        <a href="<?= e(url('/products')) ?>" class="btn"><?= e__('orders.start_shopping') ?></a>
    </div>
<?php else: ?>
    <div class="card">
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('orders.order_num') ?></th>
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
                        <td><?= e($order['created_at']) ?></td>
                        <td><span class="tag <?= e(status_badge_class($order['status'])) ?>"><?= e(translate_status($order['status'])) ?></span></td>
                        <td><span class="tag <?= e(status_badge_class($order['payment_status'])) ?>"><?= e(translate_status($order['payment_status'])) ?></span></td>
                        <td><strong><?= e(money($order['total'])) ?></strong></td>
                        <td><a href="<?= e(url('/orders/' . $order['id'])) ?>" class="btn btn-sm btn-secondary"><?= e__('orders.details') ?></a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php require base_path('includes/footer.php'); ?>
