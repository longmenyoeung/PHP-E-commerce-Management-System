<?php
if (!Auth::requireGuest()) {
    return;
}

if (requestMethod() === 'POST') {
    if (!verifyCsrf()) {
        redirectTo('/login');
        return;
    }

    $data = [
        'email' => postParam('email'),
        'password' => postParam('password'),
    ];
    $errors = Auth::validateLogin($data);

    if (!empty($errors)) {
        saveOldInput($data);
        setFlash('errors', $errors);
        redirectTo('/login');
        return;
    }

    $result = (new Auth())->attemptLogin($data['email'], $data['password']);
    if (!$result['ok']) {
        saveOldInput($data);
        setFlash('auth_error', $result['message']);
        redirectTo('/login');
        return;
    }

    clearOldInput();
    setFlash('success', lang('msg.welcome_back_user', ['name' => $result['user']['name']]));
    redirectTo($result['user']['role'] === 'admin' ? '/admin' : '/');
    return;
}

$errors = getFlash('errors') ?? [];
$authError = getFlash('auth_error');
$appName = APP_NAME;
$title = lang('auth.sign_in_title');

require rootPath('includes/header.php');
?>

<div class="auth-wrapper">
    <div class="auth-card card">
        <div class="auth-header">
            <span class="brand-mark auth-logo">S</span>
            <h2><?= elang('auth.welcome_back') ?></h2>
            <p class="muted"><?= elang('auth.login_subtitle') ?></p>
        </div>

        <div class="auth-tabs" role="tablist" aria-label="Authentication mode">
            <a href="<?= e(siteUrl('/login')) ?>" class="auth-tab active" aria-current="page"><?= elang('auth.sign_in_title') ?></a>
            <a href="<?= e(siteUrl('/register')) ?>" class="auth-tab"><?= elang('auth.create_title') ?></a>
        </div>

        <?php if ($authError): ?>
            <div class="auth-alert auth-alert--error" role="alert">
                <svg class="auth-alert-icon" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                    <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-8-4a.75.75 0 01.75.75v4.5a.75.75 0 01-1.5 0v-4.5A.75.75 0 0110 6zm0 8a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
                <div class="auth-alert-body">
                    <strong><?= elang('auth.unable_sign_in') ?></strong>
                    <p><?= e($authError) ?></p>
                </div>
            </div>
        <?php endif; ?>

        <form action="<?= e(siteUrl('/login')) ?>" method="POST" class="stack-form">
            <?= csrfInput() ?>

            <div class="form-group <?= (!empty($errors['email']) || $authError) ? 'has-error' : '' ?>">
                <label for="email"><?= elang('auth.email') ?></label>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="<?= oldInput('email') ?>"
                    placeholder="<?= elang('auth.email_placeholder') ?>"
                    autocomplete="email"
                    autofocus
                    required
                >
                <?php if (!empty($errors['email'])): ?>
                    <small class="field-error"><?= e($errors['email']) ?></small>
                <?php endif; ?>
            </div>

            <div class="form-group <?= (!empty($errors['password']) || $authError) ? 'has-error' : '' ?>">
                <label for="password"><?= elang('auth.password') ?></label>
                <div class="password-field">
                    <input
                        id="password"
                        type="password"
                        name="password"
                        placeholder="<?= elang('auth.password_placeholder') ?>"
                        autocomplete="current-password"
                        required
                    >
                    <button type="button" class="password-toggle" data-toggle-password="password" aria-label="<?= elang('auth.show') ?>"><?= elang('auth.show') ?></button>
                </div>
                <?php if (!empty($errors['password'])): ?>
                    <small class="field-error"><?= e($errors['password']) ?></small>
                <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-block auth-submit"><?= elang('auth.sign_in_title') ?></button>
        </form>

        <p class="auth-switch muted">
            <?= elang('auth.new_to', ['app' => $appName]) ?> <a href="<?= e(siteUrl('/register')) ?>"><?= elang('auth.create_title') ?></a>
        </p>
    </div>
</div>

<?php require rootPath('includes/footer.php'); ?>
