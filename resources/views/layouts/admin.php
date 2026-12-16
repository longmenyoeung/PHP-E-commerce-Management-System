<?php
$appName = config('app.name', 'ShopLite E-Commerce');
$successMsg = flash('success');
$errorMsg = flash('error');
$user = auth_user();
$locale = current_locale();

$currentPath = rtrim((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH), '/');
$adminBase = rtrim(url('/admin'), '/');
$isNavActive = static function (string $target) use ($currentPath, $adminBase): bool {
    $full = rtrim(url($target), '/');
    if ($full === $adminBase) {
        return $currentPath === $adminBase;
    }
    return $currentPath === $full || strpos($currentPath, $full . '/') === 0;
};

$userName = $user['name'] ?? __('admin.administrator');
$userInitial = strtoupper(substr($userName, 0, 1));
$styleVer = @filemtime(base_path('public/assets/css/style.css')) ?: 1;
$adminVer = @filemtime(base_path('public/assets/css/admin.css')) ?: 1;
$scriptVer = @filemtime(base_path('public/assets/js/app.js')) ?: 1;

$jsI18n = [
    'show' => __('auth.show'),
    'hide' => __('auth.hide'),
    'revenue' => __('dash.revenue'),
    'orders' => __('admin.orders'),
    'shoppingCarts' => __('dash.shopping_carts'),
    'noActivity' => __('chart.no_activity'),
];
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? __('admin.panel')) ?> - <?= e__('nav.admin') ?> | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>?v=<?= (int) $styleVer ?>">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>?v=<?= (int) $adminVer ?>">
</head>
<body class="admin-body lang-<?= e($locale) ?>">
<div class="admin-shell">
    <div class="admin-backdrop" data-admin-close aria-hidden="true"></div>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin sidebar">
        <div class="admin-brand-row">
            <a href="<?= e(url('/admin')) ?>" class="admin-brand">
                <span class="brand-mark">S</span>
                <div>
                    <span class="admin-brand-title"><?= e__('admin.panel') ?></span>
                    <small><?= e($appName) ?></small>
                </div>
            </a>
            <button type="button" class="admin-close-btn" data-admin-close aria-label="Close sidebar">&times;</button>
        </div>

        <div class="admin-nav-label"><?= e__('admin.management') ?></div>
        <nav class="admin-nav" aria-label="Admin navigation">
            <a href="<?= e(url('/admin')) ?>" class="<?= $isNavActive('/admin') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/></svg>
                <span><?= e__('admin.dashboard') ?></span>
            </a>
            <a href="<?= e(url('/admin/products')) ?>" class="<?= $isNavActive('/admin/products') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 2L3 5.5v9L10 18l7-3.5v-9L10 2zM5 6.95l5 2.5 5-2.5L10 4.45 5 6.95z" clip-rule="evenodd"/></svg>
                <span><?= e__('admin.products') ?></span>
            </a>
            <a href="<?= e(url('/admin/stock')) ?>" class="<?= $isNavActive('/admin/stock') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 01-9.201 2.466l-.312-.311h2.433a.75.75 0 000-1.5H3.989a.75.75 0 00-.75.75v4.242a.75.75 0 001.5 0v-2.43l.31.31a7 7 0 0011.712-3.138.75.75 0 00-1.449-.39zm1.23-3.723a.75.75 0 00.219-.53V2.929a.75.75 0 00-1.5 0V5.36l-.31-.31A7 7 0 003.239 8.188a.75.75 0 101.448.389A5.5 5.5 0 0113.89 6.11l.311.31h-2.432a.75.75 0 000 1.5h4.243a.75.75 0 00.53-.219z" clip-rule="evenodd"/></svg>
                <span><?= e__('admin.stock') ?></span>
            </a>
            <a href="<?= e(url('/admin/suppliers')) ?>" class="<?= $isNavActive('/admin/suppliers') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.5 3c-1.051 0-2.093.04-3.125.117A1.49 1.49 0 002 4.607V10.5h9V4.606c0-.771-.59-1.43-1.375-1.489A41.568 41.568 0 006.5 3zM2 12v2.5A1.5 1.5 0 003.5 16h.041a3 3 0 015.918 0h1.082a3 3 0 015.918 0h.041a1.5 1.5 0 001.5-1.5V12H2z"/><path d="M12.5 5.5A1.5 1.5 0 0114 4h1.19a1.5 1.5 0 011.341.83l1.309 2.617c.106.212.16.446.16.683V10.5h-5.5v-5zM8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/></svg>
                <span><?= e__('admin.suppliers') ?></span>
            </a>
            <a href="<?= e(url('/admin/categories')) ?>" class="<?= $isNavActive('/admin/categories') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span><?= e__('admin.categories') ?></span>
            </a>
            <a href="<?= e(url('/admin/orders')) ?>" class="<?= $isNavActive('/admin/orders') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/></svg>
                <span><?= e__('admin.orders') ?></span>
            </a>
            <a href="<?= e(url('/admin/expenses')) ?>" class="<?= $isNavActive('/admin/expenses') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 003 3.5v13A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5V7.621a1.5 1.5 0 00-.44-1.06l-4.12-4.122A1.5 1.5 0 0011.378 2H4.5zm2.25 8.5a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5zm0 3a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z" clip-rule="evenodd"/></svg>
                <span><?= e__('admin.expenses') ?></span>
            </a>
            <a href="<?= e(url('/admin/income')) ?>" class="<?= $isNavActive('/admin/income') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"/><path d="M12 2.252A8.014 8.014 0 0117.748 8H12V2.252z"/></svg>
                <span><?= e__('admin.income') ?></span>
            </a>
            <a href="<?= e(url('/admin/users')) ?>" class="<?= $isNavActive('/admin/users') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>
                <span><?= e__('admin.users') ?></span>
            </a>

            <hr>

            <a href="<?= e(url('/')) ?>" class="admin-nav-store">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 00-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 00.75-.75v-4a.75.75 0 011.5 0v4A2.25 2.25 0 0112.75 17h-8.5A2.25 2.25 0 012 14.75v-8.5A2.25 2.25 0 014.25 4h5a.75.75 0 010 1.5h-5z" clip-rule="evenodd"/><path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 001.06.053L16.5 4.44v2.81a.75.75 0 001.5 0v-4.5a.75.75 0 00-.75-.75h-4.5a.75.75 0 000 1.5h2.553l-9.056 8.194a.75.75 0 00-.053 1.06z" clip-rule="evenodd"/></svg>
                <span><?= e__('admin.view_storefront') ?></span>
            </a>
        </nav>
    </aside>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="admin-topbar-title">
                <button
                    type="button"
                    class="admin-menu-btn"
                    data-admin-open
                    aria-label="<?= e__('nav.menu') ?>"
                    aria-controls="admin-sidebar"
                    aria-expanded="false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h1><?= e($title ?? __('admin.dashboard')) ?></h1>
            </div>
            <div class="admin-user">
                <div class="lang-switch" role="group" aria-label="Language">
                    <a href="<?= e(url('/lang/en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>"><?= e__('lang.english') ?></a>
                    <a href="<?= e(url('/lang/km')) ?>" class="lang-btn <?= $locale === 'km' ? 'active' : '' ?>"><?= e__('lang.khmer') ?></a>
                </div>
                <div class="admin-user-pill">
                    <span class="admin-avatar"><?= e($userInitial) ?></span>
                    <div class="admin-user-meta">
                        <strong><?= e($userName) ?></strong>
                        <small><?= e__('admin.administrator') ?></small>
                    </div>
                </div>
                <form action="<?= e(url('/logout')) ?>" method="POST" class="inline-form">
                    <?= csrf_field() ?>
                    <button type="submit" class="btn btn-sm btn-secondary"><?= e__('nav.logout') ?></button>
                </form>
            </div>
        </header>

        <div class="admin-content">
            <?php if ($successMsg): ?>
                <div class="alert alert-success"><?= e($successMsg) ?></div>
            <?php endif; ?>
            <?php if ($errorMsg): ?>
                <div class="alert alert-error"><?= e($errorMsg) ?></div>
            <?php endif; ?>

            <?= $content ?>
        </div>
    </div>
</div>
<script>window.APP_I18N = <?= json_encode($jsI18n, JSON_UNESCAPED_UNICODE) ?>;</script>
<script src="<?= e(asset('js/app.js')) ?>?v=<?= (int) $scriptVer ?>"></script>
</body>
</html>
<?php clear_old_input(); ?>
