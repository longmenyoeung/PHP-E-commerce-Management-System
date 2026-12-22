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
                <svg class="mobile-cart-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2 5h12M9 21a1 1 0 100-2 1 1 0 000 2zm8 0a1 1 0 100-2 1 1 0 000 2z"/></svg>
                <span class="mobile-cart-label"><?= elang('nav.cart') ?></span>
                <span class="badge"><?= (int) $cartCount ?></span>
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
                <input type="text" name="search" placeholder="<?= elang('nav.search_placeholder') ?>" value="<?= e($search ?? '') ?>" aria-label="<?= elang('nav.search') ?>">
                <button type="submit" aria-label="<?= elang('nav.search') ?>" title="<?= elang('nav.search') ?>">
                    <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                        <path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/>
                    </svg>
                </button>
            </form>

            <nav class="nav-links">
                <a href="<?= e(siteUrl('/')) ?>"><?= elang('footer.home') ?></a>
                <a href="<?= e(siteUrl('/products')) ?>"><?= elang('nav.shop') ?></a>
                <a href="<?= e(siteUrl('/cart')) ?>" class="cart-link desktop-cart-link">
                    <?= elang('nav.cart') ?> <span class="badge"><?= (int) $cartCount ?></span>
                </a>

                <?php if ($user): ?>
                    <div class="nav-account" data-account-menu>
                        <button type="button" class="nav-account-btn" data-account-toggle aria-expanded="false" aria-haspopup="true">
                            <span class="nav-account-avatar"><?= e(strtoupper(substr($user['name'], 0, 1))) ?></span>
                            <span class="nav-account-name"><?= e($user['name']) ?></span>
                            <svg class="nav-account-caret" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd"/>
                            </svg>
                        </button>
                        <div class="nav-account-dropdown" hidden>
                            <div class="nav-account-header">
                                <strong><?= e($user['name']) ?></strong>
                                <small class="muted"><?= e($user['email']) ?></small>
                            </div>
                            <a href="<?= e(siteUrl('/orders')) ?>" class="nav-account-item"><?= elang('nav.orders') ?></a>
                            <?php if (isAdmin()): ?>
                                <a href="<?= e(siteUrl('/admin')) ?>" class="nav-account-item nav-account-item--admin"><?= elang('footer.admin_dashboard') ?></a>
                            <?php endif; ?>
                            <form action="<?= e(siteUrl('/logout')) ?>" method="POST">
                                <?= csrfInput() ?>
                                <button type="submit" class="nav-account-item nav-account-item--logout"><?= elang('nav.logout') ?></button>
                            </form>
                        </div>
                    </div>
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
