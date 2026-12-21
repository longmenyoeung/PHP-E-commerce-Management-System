<?php
if (!Auth::requireGuest()) {
    return;
}

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/register');
        return;
    }

    $data = [
        'name' => post_value('name'),
        'email' => post_value('email'),
        'phone' => post_value('phone'),
        'address' => post_value('address'),
        'password' => post_value('password'),
        'password_confirmation' => post_value('password_confirmation'),
    ];
    $errors = Auth::validateRegister($data);

    if (!empty($errors)) {
        set_old_input($data);
        flash('errors', $errors);
        redirect_to('/register');
        return;
    }

    $result = (new Auth())->register($data);
    if (!$result['ok']) {
        set_old_input($data);
        flash('errors', $result['errors']);
        redirect_to('/register');
        return;
    }

    clear_old_input();
    flash('success', __('msg.account_created'));
    redirect_to('/');
    return;
}

$errors = flash('errors') ?? [];
$appName = setting('app.name', 'ShopLite E-Commerce');
$title = __('auth.create_title');

require base_path('includes/header.php');
?>

<div class="auth-wrapper">
    <div class="auth-card auth-card--wide card">
        <div class="auth-header">
            <span class="brand-mark auth-logo">S</span>
            <h2><?= e__('auth.create_heading') ?></h2>
            <p class="muted"><?= e__('auth.register_subtitle', ['app' => $appName]) ?></p>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Authentication mode">
            <a href="<?= e(url('/login')) ?>" class="auth-tab"><?= e__('auth.sign_in_title') ?></a>
            <a href="<?= e(url('/register')) ?>" class="auth-tab active" aria-current="page"><?= e__('auth.create_title') ?></a>
        </div>

        <form action="<?= e(url('/register')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>

            <div class="form-row">
                <div class="form-group <?= !empty($errors['name']) ? 'has-error' : '' ?>">
                    <label for="name"><?= e__('auth.full_name') ?></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="<?= old('name') ?>"
                        placeholder="<?= e__('auth.name_placeholder') ?>"
                        autocomplete="name"
                        minlength="2"
                        autofocus
                        required
                    >
                    <?php if (!empty($errors['name'])): ?>
                        <small class="field-error"><?= e($errors['name']) ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group">
                    <label for="phone"><?= e__('auth.phone_label') ?> <span class="label-optional"><?= e__('auth.optional') ?></span></label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="<?= old('phone') ?>"
                        placeholder="<?= e__('auth.phone_placeholder') ?>"
                        autocomplete="tel"
                    >
                </div>
            </div>

            <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
                <label for="email"><?= e__('auth.email') ?></label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= old('email') ?>"
                    placeholder="<?= e__('auth.email_placeholder') ?>"
                    autocomplete="email"
                    required
                >
                <?php if (!empty($errors['email'])): ?>
                    <small class="field-error"><?= e($errors['email']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="address"><?= e__('auth.shipping_address_label') ?> <span class="label-optional"><?= e__('auth.optional') ?></span></label>
                <textarea
                    id="address"
                    name="address"
                    rows="2"
                    placeholder="<?= e__('auth.address_placeholder') ?>"
                    autocomplete="street-address"
                ><?= old('address') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group <?= !empty($errors['password']) ? 'has-error' : '' ?>">
                    <label for="password"><?= e__('auth.password') ?></label>
                    <div class="password-field">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="<?= e__('auth.password_min_placeholder') ?>"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="<?= e__('auth.show') ?>"><?= e__('auth.show') ?></button>
                    </div>
                    <?php if (!empty($errors['password'])): ?>
                        <small class="field-error"><?= e($errors['password']) ?></small>
                    <?php else: ?>
                        <small class="field-hint"><?= e__('auth.password_min_hint') ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group <?= !empty($errors['password_confirmation']) ? 'has-error' : '' ?>">
                    <label for="password_confirmation"><?= e__('auth.confirm_password') ?></label>
                    <div class="password-field">
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            placeholder="<?= e__('auth.confirm_placeholder') ?>"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-label="<?= e__('auth.show') ?>"><?= e__('auth.show') ?></button>
                    </div>
                    <?php if (!empty($errors['password_confirmation'])): ?>
                        <small class="field-error"><?= e($errors['password_confirmation']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-block auth-submit"><?= e__('auth.create_title') ?></button>
        </form>

        <p class="auth-switch muted">
            <?= e__('auth.already_have') ?> <a href="<?= e(url('/login')) ?>"><?= e__('auth.sign_in_title') ?></a>
        </p>
    </div>
</div>

<?php require base_path('includes/footer.php'); ?>
