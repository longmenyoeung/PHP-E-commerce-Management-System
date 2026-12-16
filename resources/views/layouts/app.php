<?php
$appName = config('app.name', 'ShopLite E-Commerce');
$cartSummary = (new \App\Services\CartService())->getCartSummary();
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

    <?= $content ?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="brand" href="<?= e(url('/')) ?>">
                    <span class="brand-mark">S</span>
                    <span><?= e($appName) ?></span>
                </a>
                <p class="footer-desc">
                    <?= e__('footer.desc') ?>
                </p>
                <div class="footer-badges">
                    <span class="footer-badge"><?= e__('footer.free_shipping_badge', ['amount' => money(config('app.free_shipping_threshold', 100))]) ?></span>
                    <span class="footer-badge"><?= e__('footer.secure_checkout') ?></span>
                </div>
            </div>

            <div class="footer-col">
                <h4><?= e__('footer.shop') ?></h4>
                <ul>
                    <li><a href="<?= e(url('/')) ?>"><?= e__('footer.home') ?></a></li>
                    <li><a href="<?= e(url('/products')) ?>"><?= e__('footer.all_products') ?></a></li>
                    <li><a href="<?= e(url('/cart')) ?>"><?= e__('footer.shopping_cart_count', ['count' => (int) $cartCount]) ?></a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4><?= e__('footer.account') ?></h4>
                <ul>
                    <?php if ($user): ?>
                        <li><a href="<?= e(url('/orders')) ?>"><?= e__('footer.my_orders') ?></a></li>
                        <li><a href="<?= e(url('/checkout')) ?>"><?= e__('footer.checkout') ?></a></li>
                        <?php if (is_admin()): ?>
                            <li><a href="<?= e(url('/admin')) ?>"><?= e__('footer.admin_dashboard') ?></a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="<?= e(url('/login')) ?>"><?= e__('nav.sign_in') ?></a></li>
                        <li><a href="<?= e(url('/register')) ?>"><?= e__('footer.create_account') ?></a></li>
                        <li><a href="<?= e(url('/orders')) ?>"><?= e__('footer.track_orders') ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="footer-col">
                <h4><?= e__('footer.customer_care') ?></h4>
                <ul class="footer-info">
                    <li><?= e__('footer.standard_shipping', ['amount' => money(config('app.shipping_fee', 9.99))]) ?></li>
                    <li><?= e__('footer.free_shipping_orders', ['amount' => money(config('app.free_shipping_threshold', 100))]) ?></li>
                    <li><?= e__('footer.support_hours') ?></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e($appName) ?>. <?= e__('footer.rights') ?></p>
            <p class="muted"><?= e__('footer.tagline') ?></p>
        </div>
    </div>
</footer>

<script>window.APP_I18N = <?= json_encode($jsI18n, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) $scriptVer ?>"></script>
</body>
</html>
<?php clear_old_input(); ?>
