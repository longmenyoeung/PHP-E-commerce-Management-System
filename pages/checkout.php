<?php
if (!Auth::requireLogin()) {
    return;
}

$cart = new Cart();
$user = auth_user();

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/checkout');
        return;
    }

    $data = [
        'shipping_name' => post_value('shipping_name'),
        'shipping_phone' => post_value('shipping_phone'),
        'shipping_address' => post_value('shipping_address'),
        'payment_method' => post_value('payment_method', 'cod'),
        'notes' => post_value('notes'),
    ];

    $errors = Order::validateCheckout($data);
    if (!empty($errors)) {
        set_old_input($data);
        flash('errors', $errors);
        redirect_to('/checkout');
        return;
    }

    $result = Order::placeOrder((int) $user['id'], $data, $cart);
    if (!$result['ok']) {
        set_old_input($data);
        flash('error', $result['message']);
        redirect_to('/checkout');
        return;
    }

    clear_old_input();
    flash('success', __('msg.order_confirmed', ['num' => $result['order_number'], 'message' => $result['message']]));
    redirect_to('/orders/' . $result['order_id']);
    return;
}

$summary = $cart->getSummary();
if (empty($summary['items'])) {
    flash('error', __('msg.checkout_empty'));
    redirect_to('/products');
    return;
}

$errors = flash('errors') ?? [];
$title = __('checkout.title');

require base_path('includes/header.php');
?>

<h1><?= e__('checkout.title') ?></h1>

<div class="cart-layout">
    <form action="<?= e(url('/checkout')) ?>" method="POST" class="card stack-form">
        <?= csrf_field() ?>
        <h3><?= e__('checkout.shipping_info') ?></h3>

        <div class="form-group <?= !empty($errors['shipping_name']) ? 'has-error' : '' ?>">
            <label for="shipping_name"><?= e__('checkout.full_name') ?></label>
            <input id="shipping_name" type="text" name="shipping_name" value="<?= old('shipping_name', $user['name'] ?? '') ?>" required>
            <?php if (!empty($errors['shipping_name'])): ?>
                <small class="field-error"><?= e($errors['shipping_name']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group <?= !empty($errors['shipping_phone']) ? 'has-error' : '' ?>">
            <label for="shipping_phone"><?= e__('checkout.phone') ?></label>
            <input id="shipping_phone" type="text" name="shipping_phone" value="<?= old('shipping_phone', $user['phone'] ?? '') ?>" required>
            <?php if (!empty($errors['shipping_phone'])): ?>
                <small class="field-error"><?= e($errors['shipping_phone']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group <?= !empty($errors['shipping_address']) ? 'has-error' : '' ?>">
            <label for="shipping_address"><?= e__('checkout.address') ?></label>
            <textarea id="shipping_address" name="shipping_address" rows="3" required><?= old('shipping_address', $user['address'] ?? '') ?></textarea>
            <?php if (!empty($errors['shipping_address'])): ?>
                <small class="field-error"><?= e($errors['shipping_address']) ?></small>
            <?php endif; ?>
        </div>

        <div class="form-group">
            <label for="payment_method"><?= e__('checkout.payment_method') ?></label>
            <select id="payment_method" name="payment_method">
                <option value="cod"><?= e__('checkout.method_cod') ?></option>
                <option value="card"><?= e__('checkout.method_card') ?></option>
                <option value="bank_transfer"><?= e__('checkout.method_bank') ?></option>
            </select>
        </div>

        <div class="form-group">
            <label for="notes"><?= e__('checkout.notes') ?></label>
            <textarea id="notes" name="notes" rows="2"><?= old('notes') ?></textarea>
        </div>

        <button type="submit" class="btn btn-block"><?= e__('checkout.place_order', ['total' => money($summary['total'])]) ?></button>
    </form>

    <aside class="card summary-card">
        <h3><?= e__('checkout.items_count', ['count' => (int) $summary['item_count']]) ?></h3>
        <?php foreach ($summary['items'] as $item): ?>
            <div class="summary-row">
                <span><?= e($item['name']) ?> &times; <?= (int) $item['quantity'] ?></span>
                <span><?= e(money($item['line_total'])) ?></span>
            </div>
        <?php endforeach; ?>
        <hr>
        <div class="summary-row">
            <span><?= e__('cart.subtotal') ?></span>
            <span><?= e(money($summary['subtotal'])) ?></span>
        </div>
        <div class="summary-row">
            <span><?= e__('checkout.tax') ?></span>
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
    </aside>
</div>

<?php require base_path('includes/footer.php'); ?>
