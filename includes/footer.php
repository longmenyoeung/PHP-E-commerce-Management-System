<?php
$appName = setting('app.name', 'ShopLite E-Commerce');
$cartSummary = (new Cart())->getSummary();
$cartCount = $cartSummary['item_count'] ?? 0;
$user = auth_user();
$scriptVer = @filemtime(base_path('public/assets/js/app.js')) ?: 1;
$jsI18n = $jsI18n ?? [
    'show' => __('auth.show'),
    'hide' => __('auth.hide'),
];
?>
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
                    <span class="footer-badge"><?= e__('footer.free_shipping_badge', ['amount' => money(setting('app.free_shipping_threshold', 100))]) ?></span>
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
                    <li><?= e__('footer.standard_shipping', ['amount' => money(setting('app.shipping_fee', 9.99))]) ?></li>
                    <li><?= e__('footer.free_shipping_orders', ['amount' => money(setting('app.free_shipping_threshold', 100))]) ?></li>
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
