<?php
if (!Auth::requireGuest()) {
    return;
}

if (request_method() === 'POST') {
    if (!verify_csrf_request()) {
        redirect_to('/login');
        return;
    }

    $data = [
        'email' => post_value('email'),
        'password' => post_value('password'),
    ];
    $errors = Auth::validateLogin($data);

    if (!empty($errors)) {
        set_old_input($data);
        flash('errors', $errors);
        redirect_to('/login');
        return;
    }

    $result = (new Auth())->attemptLogin($data['email'], $data['password']);
    if (!$result['ok']) {
        set_old_input($data);
        flash('auth_error', $result['message']);
        redirect_to('/login');
        return;
    }

    clear_old_input();
    flash('success', __('msg.welcome_back_user', ['name' => $result['user']['name']]));
    redirect_to($result['user']['role'] === 'admin' ? '/admin' : '/');
    return;
}

$errors = flash('errors') ?? [];
$authError = flash('auth_error');
$appName = setting('app.name', 'ShopLite E-Commerce');
$title = __('auth.sign_in_title');

require base_path('includes/header.php');
?>

<div class="auth-wrapper">
    <div class="auth-card card">
        <div class="auth-header">
            <span class="brand-mark auth-logo">S</span>
            <h2><?= e__('auth.welcome_back') ?></h2>
            <p class="muted"><?= e__('auth.login_subtitle') ?></p>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Authentication mode">
            <a href="<?= e(url('/login')) ?>" class="auth-tab active" aria-current="page"><?= e__('auth.sign_in_title') ?></a>
            <a href="<?= e(url('/register')) ?>" class="auth-tab"><?= e__('auth.create_title') ?></a>
        </div>

        <?php if ($authError): ?>
            <div class="auth-alert auth-alert--error" role="alert">
                <svg class="auth-alert-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
                <div class="auth-alert-body">
                    <strong><?= e__('auth.unable_sign_in') ?></strong>
                    <p><?= e($authError) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= e(url('/login')) ?>" method="POST" class="stack-form">
            <?= csrf_field() ?>

            <div class="form-group <?= (!empty($errors['email']) || $authError) ? 'has-error' : '' ?>">
                <label for="email"><?= e__('auth.email') ?></label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= old('email') ?>"
                    placeholder="<?= e__('auth.email_placeholder') ?>"
                    autocomplete="email"
                    autofocus
                    required
                >
                <?php if (!empty($errors['email'])): ?>
                    <small class="field-error"><?= e($errors['email']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group <?= (!empty($errors['password']) || $authError) ? 'has-error' : '' ?>">
                <label for="password"><?= e__('auth.password') ?></label>
                <div class="password-field">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="<?= e__('auth.password_placeholder') ?>"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-label="<?= e__('auth.show') ?>"><?= e__('auth.show') ?></button>
                </div>
                <?php if (!empty($errors['password'])): ?>
                    <small class="field-error"><?= e($errors['password']) ?></small>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-block auth-submit"><?= e__('auth.sign_in_title') ?></button>
        </form>

        <p class="auth-switch muted">
            <?= e__('auth.new_to', ['app' => $appName]) ?> <a href="<?= e(url('/register')) ?>"><?= e__('auth.create_title') ?></a>
        </p>
    </div>
</div>

<?php require base_path('includes/footer.php'); ?>
