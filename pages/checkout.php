<?php
if (!Auth::requireLogin()) {
    return;
}

$cart = new Cart();
$user = currentUser();

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/checkout');
        return;
    }

    $data = [
        'shipping_name' => postParam('shipping_name'),
        'shipping_phone' => postParam('shipping_phone'),
        'shipping_address' => postParam('shipping_address'),
        'payment_method' => postParam('payment_method', 'cod'),
        'notes' => postParam('notes'),
    ];

    $errors = Order::validateCheckout($data);
    if (!empty($errors)) {
        saveOldInput($data);
        setFlash('errors', $errors);
        redirectTo('/checkout');
        return;
    }

    $result = Order::placeOrder((int) $user['id'], $data, $cart);
    if (!$result['ok']) {
        saveOldInput($data);
        setFlash('error', $result['message']);
        redirectTo('/checkout');
        return;
    }

    clearOldInput();
    setFlash('success', lang('msg.order_confirmed', ['num' => $result['order_number'], 'message' => $result['message']]));
    redirectTo('/orders/' . $result['order_id']);
    return;
}

$summary = $cart->getSummary();
if (empty($summary['items'])) {
    setFlash('error', lang('msg.checkout_empty'));
    redirectTo('/products');
    return;
}

$errors = getFlash('errors') ?? [];
$title = lang('checkout.title');

require rootPath('includes/header.php');
?>

<h1><?= elang('checkout.title') ?></h1>

<div class="cart-layout">
    <form action="<?= e(siteUrl('/checkout')) ?>" method="POST" class="card stack-form">
        <?= csrfInput() ?>
        <h3><?= elang('checkout.shipping_info') ?></h3>

        <div class="form-group <?= !empty($errors['shipping_name']) ? 'has-error' : '' ?>">
            <label for="shipping_name"><?= elang('checkout.full_name') ?></label>
            <input id="shipping_name" type="text" name="shipping_name" value="<?= oldInput('shipping_name', $user['name'] ?? '') ?>" required>
            <?php if (!empty($errors['shipping_name'])): ?>
                <small class="field-error"><?= e($errors['shipping_name']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group <?= !empty($errors['shipping_phone']) ? 'has-error' : '' ?>">
            <label for="shipping_phone"><?= elang('checkout.phone') ?></label>
            <input id="shipping_phone" type="text" name="shipping_phone" value="<?= oldInput('shipping_phone', $user['phone'] ?? '') ?>" required>
            <?php if (!empty($errors['shipping_phone'])): ?>
                <small class="field-error"><?= e($errors['shipping_phone']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group <?= !empty($errors['shipping_address']) ? 'has-error' : '' ?>">
            <label for="shipping_address"><?= elang('checkout.address') ?></label>
            <textarea id="shipping_address" name="shipping_address" rows="3" required><?= oldInput('shipping_address', $user['address'] ?? '') ?></textarea>
            <?php if (!empty($errors['shipping_address'])): ?>
                <small class="field-error"><?= e($errors['shipping_address']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="payment_method"><?= elang('checkout.payment_method') ?></label>
            <select id="payment_method" name="payment_method">
                <option value="cod"><?= elang('checkout.method_cod') ?></option>
                <option value="card"><?= elang('checkout.method_card') ?></option>
                <option value="bank_transfer"><?= elang('checkout.method_bank') ?></option>
            </select>
        </div>

        <div class="form-group">
            <label for="notes"><?= elang('checkout.notes') ?></label>
            <textarea id="notes" name="notes" rows="2"><?= oldInput('notes') ?></textarea>
        </div>

        <button type="submit" class="btn btn-block"><?= elang('checkout.place_order', ['total' => formatMoney($summary['total'])]) ?></button>
    </form>

    <aside class="card summary-card">
        <h3><?= elang('checkout.items_count', ['count' => (int) $summary['item_count']]) ?></h3>
        <?php foreach ($summary['items'] as $item): ?>
            <div class="summary-row">
                <span><?= e($item['name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                <span><?= e(formatMoney($item['line_total'])) ?></span>
            </div>
        <?php endforeach; ?>
        <hr>
        <div class="summary-row">
            <span><?= elang('cart.subtotal') ?></span>
            <span><?= e(formatMoney($summary['subtotal'])) ?></span>
        </div>
        <div class="summary-row">
            <span><?= elang('checkout.tax') ?></span>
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
    </aside>
</div>

<?php require rootPath('includes/footer.php'); ?>
