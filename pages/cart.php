<?php
$cart = new Cart();

if (request_method() === 'POST') {
    $action = $routeParams['cartAction'] ?? '';
    if (!verify_csrf_request()) {
        if ($action === 'add') {
            redirect_back('/products');
        } else {
            redirect_to('/cart');
        }
        return;
    }

    if ($action === 'add') {
        $result = $cart->addItem((int) post_value('product_id', 0), (int) post_value('quantity', 1));
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect_back('/cart');
        return;
    }

    if ($action === 'update') {
        $result = $cart->updateQuantity((int) post_value('product_id', 0), (int) post_value('quantity', 1));
        flash($result['ok'] ? 'success' : 'error', $result['message']);
        redirect_to('/cart');
        return;
    }

    if ($action === 'remove') {
        $cart->removeItem((int) post_value('product_id', 0));
        flash('success', __('msg.cart_removed'));
        redirect_to('/cart');
        return;
    }

    if ($action === 'clear') {
        $cart->clearCart();
        flash('success', __('msg.cart_cleared'));
        redirect_to('/cart');
        return;
    }
}

$summary = $cart->getSummary();
$title = __('cart.title');

require base_path('includes/header.php');
?>

<h1><?= e__('cart.title') ?></h1>

<?php if (empty($summary['items'])): ?>
    <div class="empty-state card">
        <h3><?= e__('cart.empty_title') ?></h3>
        <p class="muted"><?= e__('cart.empty_hint') ?></p>
        <a href="<?= e(url('/products')) ?>" class="btn"><?= e__('cart.browse_products') ?></a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="card">
            <div class="table-wrap">
                <table class="table cart-table">
                    <thead>
                    <tr>
                        <th><?= e__('cart.product') ?></th>
                        <th><?= e__('cart.price') ?></th>
                        <th><?= e__('cart.quantity') ?></th>
                        <th><?= e__('cart.total') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($summary['items'] as $item): ?>
                        <tr>
                            <td class="cart-cell-product">
                                <div class="table-product">
                                    <img src="<?= e(upload_url($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                                    <a href="<?= e(url('/products/' . $item['slug'])) ?>"><?= e($item['name']) ?></a>
                                </div>
                            </td>
                            <td class="cart-cell-price" data-label="<?= e__('cart.price') ?>"><?= e(money($item['price'])) ?></td>
                            <td class="cart-cell-qty" data-label="<?= e__('cart.quantity') ?>">
                                <form action="<?= e(url('/cart/update')) ?>" method="POST" class="qty-form">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                    <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="0" max="<?= (int) $item['stock'] ?>">
                                    <button type="submit" class="btn btn-sm btn-secondary"><?= e__('cart.update') ?></button>
                                </form>
                            </td>
                            <td class="cart-cell-total" data-label="<?= e__('cart.total') ?>"><strong><?= e(money($item['line_total'])) ?></strong></td>
                            <td class="cart-cell-remove">
                                <form action="<?= e(url('/cart/remove')) ?>" method="POST">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><?= e__('cart.remove') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-actions">
                <form action="<?= e(url('/cart/clear')) ?>" method="POST" data-confirm="<?= e__('cart.clear_confirm') ?>">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-secondary"><?= e__('cart.clear') ?></button>
                </form>
                <a href="<?= e(url('/products')) ?>"><?= e__('cart.continue') ?> &rarr;</a>
            </div>
        </div>

        <aside class="card summary-card">
            <h3><?= e__('cart.order_summary') ?></h3>
            <div class="summary-row">
                <span><?= e__('cart.subtotal') ?></span>
                <span><?= e(money($summary['subtotal'])) ?></span>
            </div>
            <div class="summary-row">
                <span><?= e__('cart.estimated_tax', ['rate' => (int) (setting('app.tax_rate', 0.08) * 100)]) ?></span>
                <span><?= e(money($summary['tax'])) ?></span>
            </div>
            <div class="summary-row">
                <span><?= e__('cart.shipping') ?></span>
                <span><?= $summary['shipping_fee'] == 0.0 ? e__('cart.free') : e(money($summary['shipping_fee'])) ?></span>
            </div>
            <hr>
            <div class="summary-row summary-total">
                <strong><?= e__('cart.total') ?></strong>
                <strong><?= e(money($summary['total'])) ?></strong>
            </div>

            <a href="<?= e(url('/checkout')) ?>" class="btn btn-block"><?= e__('cart.proceed_checkout') ?></a>
        </aside>
    </div>
<?php endif; ?>

<?php require base_path('includes/footer.php'); ?>
