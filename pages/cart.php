<?php
$cart = new Cart();

if (requestMethod() === 'POST') {
    $action = $pageParams['cartAction'] ?? '';
    if (!verifyCsrf()) {
        if ($action === 'add') {
            redirectBack('/products');
        } else {
            redirectTo('/cart');
        }
        return;
    }

    if ($action === 'add') {
        $result = $cart->addItem((int) postParam('product_id', 0), (int) postParam('quantity', 1));
        setFlash($result['ok'] ? 'success' : 'error', $result['message']);
        redirectBack('/cart');
        return;
    }

    if ($action === 'update') {
        $result = $cart->updateQuantity((int) postParam('product_id', 0), (int) postParam('quantity', 1));
        setFlash($result['ok'] ? 'success' : 'error', $result['message']);
        redirectTo('/cart');
        return;
    }

    if ($action === 'remove') {
        $cart->removeItem((int) postParam('product_id', 0));
        setFlash('success', lang('msg.cart_removed'));
        redirectTo('/cart');
        return;
    }

    if ($action === 'clear') {
        $cart->clearCart();
        setFlash('success', lang('msg.cart_cleared'));
        redirectTo('/cart');
        return;
    }
}

$summary = $cart->getSummary();
$title = lang('cart.title');

require rootPath('includes/header.php');
?>

<h1><?= elang('cart.title') ?></h1>

<?php if (empty($summary['items'])): ?>
    <div class="empty-state card">
        <h3><?= elang('cart.empty_title') ?></h3>
        <p class="muted"><?= elang('cart.empty_hint') ?></p>
        <a href="<?= e(siteUrl('/products')) ?>" class="btn"><?= elang('cart.browse_products') ?></a>
    </div>
<?php else: ?>
    <div class="cart-layout">
        <div class="card">
            <div class="table-wrap">
                <table class="table cart-table">
                    <thead>
                    <tr>
                        <th><?= elang('cart.product') ?></th>
                        <th><?= elang('cart.price') ?></th>
                        <th><?= elang('cart.quantity') ?></th>
                        <th><?= elang('cart.total') ?></th>
                        <th></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($summary['items'] as $item): ?>
                        <tr>
                            <td class="cart-cell-product">
                                <div class="table-product">
                                    <img src="<?= e(uploadUrl($item['image'])) ?>" alt="<?= e($item['name']) ?>">
                                    <a href="<?= e(siteUrl('/products/' . $item['slug'])) ?>"><?= e($item['name']) ?></a>
                                </div>
                            </td>
                            <td class="cart-cell-price" data-label="<?= elang('cart.price') ?>"><?= e(formatMoney($item['price'])) ?></td>
                            <td class="cart-cell-qty" data-label="<?= elang('cart.quantity') ?>">
                                <form action="<?= e(siteUrl('/cart/update')) ?>" method="POST" class="qty-form">
                                    <?= csrfInput() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                    <input type="number" name="quantity" value="<?= (int) $item['quantity'] ?>" min="0" max="<?= (int) $item['stock'] ?>">
                                    <button type="submit" class="btn btn-sm btn-secondary"><?= elang('cart.update') ?></button>
                                </form>
                            </td>
                            <td class="cart-cell-total" data-label="<?= elang('cart.total') ?>"><strong><?= e(formatMoney($item['line_total'])) ?></strong></td>
                            <td class="cart-cell-remove">
                                <form action="<?= e(siteUrl('/cart/remove')) ?>" method="POST">
                                    <?= csrfInput() ?>
                                    <input type="hidden" name="product_id" value="<?= (int) $item['product_id'] ?>">
                                    <button type="submit" class="btn btn-sm btn-danger"><?= elang('cart.remove') ?></button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="cart-actions">
                <form action="<?= e(siteUrl('/cart/clear')) ?>" method="POST" data-confirm="<?= elang('cart.clear_confirm') ?>">
                    <?= csrfInput() ?>
                    <button type="submit" class="btn btn-sm btn-secondary"><?= elang('cart.clear') ?></button>
                </form>
                <a href="<?= e(siteUrl('/products')) ?>"><?= elang('cart.continue') ?> &rarr;</a>
            </div>
        </div>

        <aside class="card summary-card">
            <h3><?= elang('cart.order_summary') ?></h3>
            <div class="summary-row">
                <span><?= elang('cart.subtotal') ?></span>
                <span><?= e(formatMoney($summary['subtotal'])) ?></span>
            </div>
            <div class="summary-row">
                <span><?= elang('cart.estimated_tax', ['rate' => (int) (TAX_RATE * 100)]) ?></span>
                <span><?= e(formatMoney($summary['tax'])) ?></span>
            </div>
            <div class="summary-row">
                <span><?= elang('cart.shipping') ?></span>
                <span><?= $summary['shipping_fee'] == 0.0 ? elang('cart.free') : e(formatMoney($summary['shipping_fee'])) ?></span>
            </div>
            <hr>
            <div class="summary-row summary-total">
                <strong><?= elang('cart.total') ?></strong>
                <strong><?= e(formatMoney($summary['total'])) ?></strong>
            </div>

            <a href="<?= e(siteUrl('/checkout')) ?>" class="btn btn-block"><?= elang('cart.proceed_checkout') ?></a>
        </aside>
    </div>
<?php endif; ?>

<?php require rootPath('includes/footer.php'); ?>
