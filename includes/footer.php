<?php
$appName = APP_NAME;
$cartSummary = (new Cart())->getSummary();
$cartCount = $cartSummary['item_count'] ?? 0;
$user = currentUser();
$scriptVer = @filemtime(rootPath('public/assets/js/app.js')) ?: 1;
$jsI18n = $jsI18n ?? [
    'show' => lang('auth.show'),
    'hide' => lang('auth.hide'),
];
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <a class="brand" href="<?= e(siteUrl('/')) ?>">
                    <span class="brand-mark">S</span>
                    <span><?= e($appName) ?></span>
                </a>
                <p class="footer-desc">
                    <?= elang('footer.desc') ?>
                </p>
                <div class="footer-badges">
                    <span class="footer-badge"><?= elang('footer.free_shipping_badge', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></span>
                    <span class="footer-badge"><?= elang('footer.secure_checkout') ?></span>
                </div>
            </div>

            <div class="footer-col">
                <h4><?= elang('footer.shop') ?></h4>
                <ul>
                    <li><a href="<?= e(siteUrl('/')) ?>"><?= elang('footer.home') ?></a></li>
                    <li><a href="<?= e(siteUrl('/products')) ?>"><?= elang('footer.all_products') ?></a></li>
                    <li><a href="<?= e(siteUrl('/cart')) ?>"><?= elang('footer.shopping_cart_count', ['count' => (int) $cartCount]) ?></a></li>
                </ul>
            </div>

            <div class="footer-col">
                <h4><?= elang('footer.account') ?></h4>
                <ul>
                    <?php if ($user): ?>
                        <li><a href="<?= e(siteUrl('/orders')) ?>"><?= elang('footer.my_orders') ?></a></li>
                        <li><a href="<?= e(siteUrl('/checkout')) ?>"><?= elang('footer.checkout') ?></a></li>
                        <?php if (isAdmin()): ?>
                            <li><a href="<?= e(siteUrl('/admin')) ?>"><?= elang('footer.admin_dashboard') ?></a></li>
                        <?php endif; ?>
                    <?php else: ?>
                        <li><a href="<?= e(siteUrl('/login')) ?>"><?= elang('nav.sign_in') ?></a></li>
                        <li><a href="<?= e(siteUrl('/register')) ?>"><?= elang('footer.create_account') ?></a></li>
                        <li><a href="<?= e(siteUrl('/orders')) ?>"><?= elang('footer.track_orders') ?></a></li>
                    <?php endif; ?>
                </ul>
            </div>

            <div class="footer-col">
                <h4><?= elang('footer.customer_care') ?></h4>
                <ul class="footer-info">
                    <li><?= elang('footer.standard_shipping', ['amount' => formatMoney(SHIPPING_FEE)]) ?></li>
                    <li><?= elang('footer.free_shipping_orders', ['amount' => formatMoney(FREE_SHIPPING_THRESHOLD)]) ?></li>
                    <li><?= elang('footer.support_hours') ?></li>
                </ul>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <?= e($appName) ?>. <?= elang('footer.rights') ?></p>
            <p class="muted"><?= elang('footer.tagline') ?></p>
        </div>
    </div>
</footer>

<script>window.APP_I18N = <?= json_encode($jsI18n, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(assetUrl('js/app.js')) ?>?v=<?= (int) $scriptVer ?>"></script>
</body>
</html>
<?php clearOldInput(); ?>
