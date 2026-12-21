<?php
$appName = setting('app.name', 'ShopLite E-Commerce');
$cartSummary = (new Cart())->getSummary();
$cartCount = $cartSummary['item_count'] ?? 0;
$successMsg = flash('success');
$errorMsg = flash('error');
$user = auth_user();
$locale = current_locale();
$styleVer = @filemtime(base_path('public/assets/css/style.css')) ?: 1;
$scriptVer = @filemtime(base_path('public/assets/js/app.js')) ?: 1;
$jsI18n = [
    'show' => __('auth.show'),
    'hide' => __('auth.hide'),
];
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? $appName) ?> - <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=<?= (int) $styleVer ?>">
</head>
<body class="lang-<?= e($locale) ?>">
<header class="site-header">
    <div class="container nav-bar">
        <a class="brand" href="<?= e(url('/')) ?>">
            <span class="brand-mark">S</span>
            <span><?= e($appName) ?></span>
        </a>

        <div class="nav-mobile-actions">
            <div class="lang-switch" role="group" aria-label="Language">
                <a href="<?= e(url('/lang/en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>"><?= e__('lang.english') ?></a>
                <a href="<?= e(url('/lang/km')) ?>" class="lang-btn <?= $locale === 'km' ? 'active' : '' ?>"><?= e__('lang.khmer') ?></a>
            </div>
            <a href="<?= e(url('/cart')) ?>" class="cart-link mobile-cart-link" aria-label="<?= e__('nav.cart') ?>">
                <?= e__('nav.cart') ?> <span class="badge"><?= (int) $cartCount ?></span>
            </a>
            <button
                type="button"
                class="nav-toggle"
                aria-label="<?= e__('nav.menu') ?>"
                aria-expanded="false"
                aria-controls="site-nav-panel"
                data-nav-toggle
            >
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                </svg>
            </button>
        </div>

        <div class="nav-panel" id="site-nav-panel">
            <form class="nav-search" action="<?= e(url('/products')) ?>" method="GET">
                <input type="text" name="search" placeholder="<?= e__('nav.search_placeholder') ?>" value="<?= e($search ?? '') ?>">
                <button type="submit"><?= e__('nav.search') ?></button>
            </form>

            <nav class="nav-links">
                <a href="<?= e(url('/products')) ?>"><?= e__('nav.shop') ?></a>
                <a href="<?= e(url('/cart')) ?>" class="cart-link desktop-cart-link">
                    <?= e__('nav.cart') ?> <span class="badge"><?= (int) $cartCount ?></span>
                </a>

                <?php if ($user): ?>
                    <a href="<?= e(url('/orders')) ?>"><?= e__('nav.orders') ?></a>
                    <?php if (is_admin()): ?>
                        <a href="<?= e(url('/admin')) ?>" class="btn-outline"><?= e__('nav.admin') ?></a>
                    <?php endif; ?>
                    <form action="<?= e(url('/logout')) ?>" method="POST" class="inline-form">
                        <?= csrf_field() ?>
                        <button type="submit" class="link-btn"><?= e__('nav.logout_user', ['name' => $user['name']]) ?></button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(url('/login')) ?>"><?= e__('nav.sign_in') ?></a>
                    <a href="<?= e(url('/register')) ?>" class="btn btn-sm"><?= e__('nav.sign_up') ?></a>
                <?php endif; ?>

                <div class="lang-switch desktop-lang-switch" role="group" aria-label="Language">
                    <a href="<?= e(url('/lang/en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>"><?= e__('lang.english') ?></a>
                    <a href="<?= e(url('/lang/km')) ?>" class="lang-btn <?= $locale === 'km' ? 'active' : '' ?>"><?= e__('lang.khmer') ?></a>
                </div>
            </nav>
        </div>
    </div>
</header>

<main class="container main-content">
    <?php if ($successMsg): ?>
        <div class="alert alert-success"><?= e($successMsg) ?></div>
    <?php endif; ?>
    <?php if ($errorMsg): ?>
        <div class="alert alert-error"><?= e($errorMsg) ?></div>
    <?php endif; ?>
