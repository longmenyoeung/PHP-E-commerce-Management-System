<?php
if (!Auth::requireGuest()) {
    return;
}

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/register');
        return;
    }

    $data = [
        'name' => postParam('name'),
        'email' => postParam('email'),
        'phone' => postParam('phone'),
        'address' => postParam('address'),
        'password' => postParam('password'),
        'password_confirmation' => postParam('password_confirmation'),
    ];
    $errors = Auth::validateRegister($data);

    if (!empty($errors)) {
        saveOldInput($data);
        setFlash('errors', $errors);
        redirectTo('/register');
        return;
    }

    $result = (new Auth())->register($data);
    if (!$result['ok']) {
        saveOldInput($data);
        setFlash('errors', $result['errors']);
        redirectTo('/register');
        return;
    }

    clearOldInput();
    setFlash('success', lang('msg.account_created'));
    redirectTo('/');
    return;
}

$errors = getFlash('errors') ?? [];
$appName = APP_NAME;
$title = lang('auth.create_title');

require rootPath('includes/header.php');
?>

<div class="auth-wrapper">
    <div class="auth-card auth-card--wide card">
        <div class="auth-header">
            <span class="brand-mark auth-logo">S</span>
            <h2><?= elang('auth.create_heading') ?></h2>
            <p class="muted"><?= elang('auth.register_subtitle', ['app' => $appName]) ?></p>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Authentication mode">
            <a href="<?= e(siteUrl('/login')) ?>" class="auth-tab"><?= elang('auth.sign_in_title') ?></a>
            <a href="<?= e(siteUrl('/register')) ?>" class="auth-tab active" aria-current="page"><?= elang('auth.create_title') ?></a>
        </div>

        <form action="<?= e(siteUrl('/register')) ?>" method="POST" class="stack-form">
            <?= csrfInput() ?>

            <div class="form-row">
                <div class="form-group <?= !empty($errors['name']) ? 'has-error' : '' ?>">
                    <label for="name"><?= elang('auth.full_name') ?></label>
                    <input
                        id="name"
                        type="text"
                        name="name"
                        value="<?= oldInput('name') ?>"
                        placeholder="<?= elang('auth.name_placeholder') ?>"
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
                    <label for="phone"><?= elang('auth.phone_label') ?> <span class="label-optional"><?= elang('auth.optional') ?></span></label>
                    <input
                        id="phone"
                        type="tel"
                        name="phone"
                        value="<?= oldInput('phone') ?>"
                        placeholder="<?= elang('auth.phone_placeholder') ?>"
                        autocomplete="tel"
                    >
                </div>
            </div>

            <div class="form-group <?= !empty($errors['email']) ? 'has-error' : '' ?>">
                <label for="email"><?= elang('auth.email') ?></label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= oldInput('email') ?>"
                    placeholder="<?= elang('auth.email_placeholder') ?>"
                    autocomplete="email"
                    required
                >
                <?php if (!empty($errors['email'])): ?>
                    <small class="field-error"><?= e($errors['email']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group">
                <label for="address"><?= elang('auth.shipping_address_label') ?> <span class="label-optional"><?= elang('auth.optional') ?></span></label>
                <textarea
                    id="address"
                    name="address"
                    rows="2"
                    placeholder="<?= elang('auth.address_placeholder') ?>"
                    autocomplete="street-address"
                ><?= oldInput('address') ?></textarea>
            </div>

            <div class="form-row">
                <div class="form-group <?= !empty($errors['password']) ? 'has-error' : '' ?>">
                    <label for="password"><?= elang('auth.password') ?></label>
                    <div class="password-field">
                        <input
                            id="password"
                            type="password"
                            name="password"
                            placeholder="<?= elang('auth.password_min_placeholder') ?>"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-password="password" aria-label="<?= elang('auth.show') ?>"><?= elang('auth.show') ?></button>
                    </div>
                    <?php if (!empty($errors['password'])): ?>
                        <small class="field-error"><?= e($errors['password']) ?></small>
                    <?php else: ?>
                        <small class="field-hint"><?= elang('auth.password_min_hint') ?></small>
                    <?php endif; ?>
                </div>

                <div class="form-group <?= !empty($errors['password_confirmation']) ? 'has-error' : '' ?>">
                    <label for="password_confirmation"><?= elang('auth.confirm_password') ?></label>
                    <div class="password-field">
                        <input
                            id="password_confirmation"
                            type="password"
                            name="password_confirmation"
                            placeholder="<?= elang('auth.confirm_placeholder') ?>"
                            autocomplete="new-password"
                            minlength="6"
                            required
                        >
                        <button type="button" class="password-toggle" data-toggle-password="password_confirmation" aria-label="<?= elang('auth.show') ?>"><?= elang('auth.show') ?></button>
                    </div>
                    <?php if (!empty($errors['password_confirmation'])): ?>
                        <small class="field-error"><?= e($errors['password_confirmation']) ?></small>
                    <?php endif; ?>
                </div>
            </div>

            <button type="submit" class="btn btn-block auth-submit"><?= elang('auth.create_title') ?></button>
        </form>

        <p class="auth-switch muted">
            <?= elang('auth.already_have') ?> <a href="<?= e(siteUrl('/login')) ?>"><?= elang('auth.sign_in_title') ?></a>
        </p>
    </div>
</div>

<?php require rootPath('includes/footer.php'); ?>
