<?php
$appName = APP_NAME;
$cartSummary = (new Cart())->getSummary();
$cartCount = $cartSummary['item_count'] ?? 0;
$successMsg = getFlash('success');
$errorMsg = getFlash('error');
$user = currentUser();
$locale = currentLang();
$styleVer = @filemtime(rootPath('public/assets/css/style.css')) ?: 1;
$scriptVer = @filemtime(rootPath('public/assets/js/app.js')) ?: 1;
$jsI18n = [
    'show' => lang('auth.show'),
    'hide' => lang('auth.hide'),
];
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? $appName) ?> - <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(assetUrl('css/style.css')) ?>?v=<?= (int) $styleVer ?>">
</head>
<body class="storefront-body lang-<?= e($locale) ?>">
<div class="top-announce">
    <div class="container top-announce-inner">
        <span><?= elang('promo.free_shipping', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></span>
        <span class="top-announce-sep" aria-hidden="true">&bull;</span>
        <span><?= elang('promo.new_arrivals') ?></span>
        <span class="top-announce-sep" aria-hidden="true">&bull;</span>
        <span><?= elang('promo.secure_pay') ?></span>
    </div>
</div>

<header class="site-header">
    <div class="container nav-bar">
        <a class="brand" href="<?= e(siteUrl('/')) ?>">
            <span class="brand-mark">S</span>
            <span><?= e($appName) ?></span>
        </a>

        <div class="nav-mobile-actions">
            <div class="lang-switch" role="group" aria-label="Language">
                <a href="<?= e(siteUrl('/lang/en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>"><?= elang('lang.english') ?></a>
                <a href="<?= e(siteUrl('/lang/km')) ?>" class="lang-btn <?= $locale === 'km' ? 'active' : '' ?>"><?= elang('lang.khmer') ?></a>
            </div>
            <a href="<?= e(siteUrl('/cart')) ?>" class="cart-link mobile-cart-link" aria-label="<?= elang('nav.cart') ?>">
                <?= elang('nav.cart') ?> <span class="badge"><?= (int) $cartCount ?></span>
            </a>
            <button
                type="button"
                class="nav-toggle"
                aria-label="<?= elang('nav.menu') ?>"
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
            <form class="nav-search" action="<?= e(siteUrl('/products')) ?>" method="GET">
                <input type="text" name="search" placeholder="<?= elang('nav.search_placeholder') ?>" value="<?= e($search ?? '') ?>">
                <button type="submit"><?= elang('nav.search') ?></button>
            </form>

            <nav class="nav-links">
                <a href="<?= e(siteUrl('/')) ?>"><?= elang('footer.home') ?></a>
                <a href="<?= e(siteUrl('/products')) ?>"><?= elang('nav.shop') ?></a>
                <a href="<?= e(siteUrl('/cart')) ?>" class="cart-link desktop-cart-link">
                    <?= elang('nav.cart') ?> <span class="badge"><?= (int) $cartCount ?></span>
                </a>

                <?php if ($user): ?>
                    <a href="<?= e(siteUrl('/orders')) ?>"><?= elang('nav.orders') ?></a>
                    <?php if (isAdmin()): ?>
                        <a href="<?= e(siteUrl('/admin')) ?>" class="btn-outline"><?= elang('nav.admin') ?></a>
                    <?php endif; ?>
                    <form action="<?= e(siteUrl('/logout')) ?>" method="POST" class="inline-form">
                        <?= csrfInput() ?>
                        <button type="submit" class="link-btn"><?= elang('nav.logout_user', ['name' => $user['name']]) ?></button>
                    </form>
                <?php else: ?>
                    <a href="<?= e(siteUrl('/login')) ?>"><?= elang('nav.sign_in') ?></a>
                    <a href="<?= e(siteUrl('/register')) ?>" class="btn btn-sm btn-accent"><?= elang('nav.sign_up') ?></a>
                <?php endif; ?>

                <div class="lang-switch desktop-lang-switch" role="group" aria-label="Language">
                    <a href="<?= e(siteUrl('/lang/en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>"><?= elang('lang.english') ?></a>
                    <a href="<?= e(siteUrl('/lang/km')) ?>" class="lang-btn <?= $locale === 'km' ? 'active' : '' ?>"><?= elang('lang.khmer') ?></a>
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
