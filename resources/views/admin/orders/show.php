<div class="admin-toolbar">
    <a href="<?= e(url('/admin/orders')) ?>" class="btn btn-sm btn-secondary">&larr; <?= e__('orders.back') ?></a>
    <div class="actions-cell">
        <span class="tag <?= e(status_badge_class($order['status'])) ?>"><?= e(translate_status($order['status'])) ?></span>
        <span class="tag <?= e(status_badge_class($order['payment_status'])) ?>"><?= e(translate_status($order['payment_status'])) ?></span>
    </div>
</div>

<div class="admin-grid">
    <section class="card">
        <h3 class="admin-card-title"><?= e__('admin.orders.items_in', ['num' => $order['order_number']]) ?></h3>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('cart.product') ?></th>
                    <th><?= e__('orders.unit_price') ?></th>
                    <th><?= e__('orders.qty') ?></th>
                    <th><?= e__('cart.total') ?></th>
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
        <div class="order-summary-grid">
            <div class="order-summary-item">
                <small><?= e__('cart.subtotal') ?></small>
                <strong><?= e(money($order['subtotal'])) ?></strong>
            </div>
            <div class="order-summary-item">
                <small><?= e__('checkout.tax') ?></small>
                <strong><?= e(money($order['tax'])) ?></strong>
            </div>
            <div class="order-summary-item">
                <small><?= e__('cart.shipping') ?></small>
                <strong><?= e(money($order['shipping_fee'])) ?></strong>
            </div>
            <div class="order-summary-item">
                <small><?= e__('admin.orders.grand_total') ?></small>
                <strong><?= e(money($order['total'])) ?></strong>
            </div>
        </div>
    </section>

    <section class="card">
        <h3><?= e__('admin.orders.update_status') ?></h3>
        <p><strong><?= e__('dash.customer') ?>:</strong> <?= e($order['customer_name']) ?> (<?= e($order['customer_email']) ?>)</p>
        <p><strong><?= e__('orders.ship_to') ?>:</strong><br>
            <?= e($order['shipping_name']) ?><br>
            <?= e($order['shipping_phone']) ?><br>
            <?= nl2br(e($order['shipping_address'])) ?>
        </p>

        <form action="<?= e(url('/admin/orders/' . $order['id'] . '/status')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>
            <div class="form-group">
                <label for="status"><?= e__('admin.orders.order_status') ?></label>
                <select id="status" name="status">
                    <?php foreach (['pending', 'processing', 'shipped', 'delivered', 'cancelled'] as $st): ?>
                        <option value="<?= $st ?>" <?= $order['status'] === $st ? 'selected' : '' ?>>
                            <?= e(translate_status($st)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="payment_status"><?= e__('admin.orders.payment_status') ?></label>
                <select id="payment_status" name="payment_status">
                    <?php foreach (['unpaid', 'paid', 'refunded'] as $pst): ?>
                        <option value="<?= $pst ?>" <?= $order['payment_status'] === $pst ? 'selected' : '' ?>>
                            <?= e(translate_status($pst)) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <button type="submit" class="btn"><?= e__('admin.orders.save_changes') ?></button>
        </form>
    </section>
</div>
