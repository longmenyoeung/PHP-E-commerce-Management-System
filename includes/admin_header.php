<?php
$appName = APP_NAME;
$successMsg = getFlash('success');
$errorMsg = getFlash('error');
$user = currentUser();
$locale = currentLang();

$currentPath = rtrim(requestPath(), '/') ?: '/';
$isNavActive = static function (string $target) use ($currentPath): bool {
    $clean = rtrim($target, '/');
    if ($clean === '/admin') {
        return $currentPath === '/admin';
    }
    return $currentPath === $clean || strpos($currentPath, $clean . '/') === 0;
};

$userName = $user['name'] ?? lang('admin.administrator');
$userInitial = strtoupper(substr($userName, 0, 1));
$openAlert = Order::openAlertSummary();
$openOrderCount = (int) ($openAlert['open_count'] ?? 0);
$latestOpenOrderId = (int) ($openAlert['latest_id'] ?? 0);
$styleVer = @filemtime(rootPath('public/assets/css/style.css')) ?: 1;
$adminVer = @filemtime(rootPath('public/assets/css/admin.css')) ?: 1;
?>
<!DOCTYPE html>
<html lang="<?= e($locale) ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($title ?? lang('admin.panel')) ?> - <?= elang('nav.admin') ?> | <?= e($appName) ?></title>
    <link rel="stylesheet" href="<?= e(assetUrl('css/style.css')) ?>?v=<?= (int) $styleVer ?>">
    <link rel="stylesheet" href="<?= e(assetUrl('css/admin.css')) ?>?v=<?= (int) $adminVer ?>">
</head>
<body class="admin-body lang-<?= e($locale) ?>">
<div class="admin-shell">
    <div class="admin-backdrop" data-admin-close aria-hidden="true"></div>
    <aside class="admin-sidebar" id="admin-sidebar" aria-label="Admin sidebar">
        <div class="admin-brand-row">
            <a href="<?= e(siteUrl('/admin')) ?>" class="admin-brand">
                <span class="brand-mark">S</span>
                <div>
                    <span class="admin-brand-title"><?= elang('admin.panel') ?></span>
                    <small><?= e($appName) ?></small>
                </div>
            </a>
            <button type="button" class="admin-close-btn" data-admin-close aria-label="Close sidebar">&times;</button>
        </div>

        <div class="admin-nav-label"><?= elang('admin.management') ?></div>
        <nav class="admin-nav" aria-label="Admin navigation">
            <a href="<?= e(siteUrl('/admin')) ?>" class="<?= $isNavActive('/admin') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/></svg>
                <span><?= elang('admin.dashboard') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/products')) ?>" class="<?= $isNavActive('/admin/products') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M10 2L3 5.5v9L10 18l7-3.5v-9L10 2zM5 6.95l5 2.5 5-2.5L10 4.45 5 6.95z" clip-rule="evenodd"/></svg>
                <span><?= elang('admin.products') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/stock')) ?>" class="<?= $isNavActive('/admin/stock') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M15.312 11.424a5.5 5.5 0 01-9.201 2.466l-.312-.311h2.433a.75.75 0 000-1.5H3.989a.75.75 0 00-.75.75v4.242a.75.75 0 001.5 0v-2.43l.31.31a7 7 0 0011.712-3.138.75.75 0 00-1.449-.39zm1.23-3.723a.75.75 0 00.219-.53V2.929a.75.75 0 00-1.5 0V5.36l-.31-.31A7 7 0 003.239 8.188a.75.75 0 101.448.389A5.5 5.5 0 0113.89 6.11l.311.31h-2.432a.75.75 0 000 1.5h4.243a.75.75 0 00.53-.219z" clip-rule="evenodd"/></svg>
                <span><?= elang('admin.stock') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/suppliers')) ?>" class="<?= $isNavActive('/admin/suppliers') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M6.5 3c-1.051 0-2.093.04-3.125.117A1.49 1.49 0 002 4.607V10.5h9V4.606c0-.771-.59-1.43-1.375-1.489A41.568 41.568 0 006.5 3zM2 12v2.5A1.5 1.5 0 003.5 16h.041a3 3 0 015.918 0h1.082a3 3 0 015.918 0h.041a1.5 1.5 0 001.5-1.5V12H2z"/><path d="M12.5 5.5A1.5 1.5 0 0114 4h1.19a1.5 1.5 0 011.341.83l1.309 2.617c.106.212.16.446.16.683V10.5h-5.5v-5zM8 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM15 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0z"/></svg>
                <span><?= elang('admin.suppliers') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/categories')) ?>" class="<?= $isNavActive('/admin/categories') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 3a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2V5a2 2 0 00-2-2H5zM5 11a2 2 0 00-2 2v2a2 2 0 002 2h2a2 2 0 002-2v-2a2 2 0 00-2-2H5zM11 5a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V5zM11 13a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z"/></svg>
                <span><?= elang('admin.categories') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/orders')) ?>" class="<?= $isNavActive('/admin/orders') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M3 1a1 1 0 000 2h1.22l.305 1.222a.997.997 0 00.01.042l1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/></svg>
                <span><?= elang('admin.orders') ?></span>
                <span class="admin-nav-badge" id="admin-orders-badge" data-latest-order-id="<?= $latestOpenOrderId ?>" <?= $openOrderCount > 0 ? '' : 'hidden' ?>><?= $openOrderCount ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/expenses')) ?>" class="<?= $isNavActive('/admin/expenses') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.5 2A1.5 1.5 0 003 3.5v13A1.5 1.5 0 004.5 18h11a1.5 1.5 0 001.5-1.5V7.621a1.5 1.5 0 00-.44-1.06l-4.12-4.122A1.5 1.5 0 0011.378 2H4.5zm2.25 8.5a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5zm0 3a.75.75 0 000 1.5h6.5a.75.75 0 000-1.5h-6.5z" clip-rule="evenodd"/></svg>
                <span><?= elang('admin.expenses') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/income')) ?>" class="<?= $isNavActive('/admin/income') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"/><path d="M12 2.252A8.014 8.014 0 0117.748 8H12V2.252z"/></svg>
                <span><?= elang('admin.income') ?></span>
            </a>
            <a href="<?= e(siteUrl('/admin/users')) ?>" class="<?= $isNavActive('/admin/users') ? 'active' : '' ?>">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>
                <span><?= elang('admin.users') ?></span>
            </a>

            <hr>

            <a href="<?= e(siteUrl('/')) ?>" class="admin-nav-store">
                <svg viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M4.25 5.5a.75.75 0 00-.75.75v8.5c0 .414.336.75.75.75h8.5a.75.75 0 00.75-.75v-4a.75.75 0 011.5 0v4A2.25 2.25 0 0112.75 17h-8.5A2.25 2.25 0 012 14.75v-8.5A2.25 2.25 0 014.25 4h5a.75.75 0 010 1.5h-5z" clip-rule="evenodd"/><path fill-rule="evenodd" d="M6.194 12.753a.75.75 0 001.06.053L16.5 4.44v2.81a.75.75 0 001.5 0v-4.5a.75.75 0 00-.75-.75h-4.5a.75.75 0 000 1.5h2.553l-9.056 8.194a.75.75 0 00-.053 1.06z" clip-rule="evenodd"/></svg>
                <span><?= elang('admin.view_storefront') ?></span>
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
                    aria-label="<?= elang('nav.menu') ?>"
                    aria-controls="admin-sidebar"
                    aria-expanded="false"
                >
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                    <span class="admin-menu-dot" id="admin-menu-dot" <?= $openOrderCount > 0 ? '' : 'hidden' ?>></span>
                </button>
                <h1><?= e($title ?? lang('admin.dashboard')) ?></h1>
            </div>
            <div class="admin-user">
                <button
                    type="button"
                    class="admin-sound-btn"
                    id="admin-sound-toggle"
                    title="<?= elang('admin.sound_on') ?>"
                    aria-label="<?= elang('admin.sound_on') ?>"
                    aria-pressed="true"
                >
                    <svg class="sound-icon-on" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M9.383 3.076A1 1 0 0110 4v12a1 1 0 01-1.707.707L4.586 13H2a1 1 0 01-1-1V8a1 1 0 011-1h2.586l3.707-3.707a1 1 0 011.09-.217zM14.657 2.929a1 1 0 011.414 0A9.972 9.972 0 0119 10a9.972 9.972 0 01-2.929 7.071 1 1 0 01-1.414-1.414A7.971 7.971 0 0017 10c0-2.21-.894-4.208-2.343-5.657a1 1 0 010-1.414zm-2.829 2.828a1 1 0 011.415 0A5.983 5.983 0 0115 10a5.984 5.984 0 01-1.757 4.243 1 1 0 01-1.415-1.415A3.984 3.984 0 0013 10a3.983 3.983 0 00-1.172-2.828 1 1 0 010-1.415z"/></svg>
                    <svg class="sound-icon-off" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true" hidden><path fill-rule="evenodd" d="M9.383 3.076A1 1 0 0110 4v12a1 1 0 01-1.707.707L4.586 13H2a1 1 0 01-1-1V8a1 1 0 011-1h2.586l3.707-3.707a1 1 0 011.09-.217zM12.293 7.293a1 1 0 011.414 0L15 8.586l1.293-1.293a1 1 0 111.414 1.414L16.414 10l1.293 1.293a1 1 0 01-1.414 1.414L15 11.414l-1.293 1.293a1 1 0 01-1.414-1.414L13.586 10l-1.293-1.293a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                </button>
                <div class="lang-switch" role="group" aria-label="Language">
                    <a href="<?= e(siteUrl('/lang/en')) ?>" class="lang-btn <?= $locale === 'en' ? 'active' : '' ?>"><?= elang('lang.english') ?></a>
                    <a href="<?= e(siteUrl('/lang/km')) ?>" class="lang-btn <?= $locale === 'km' ? 'active' : '' ?>"><?= elang('lang.khmer') ?></a>
                </div>
                <div class="admin-user-pill">
                    <span class="admin-avatar"><?= e($userInitial) ?></span>
                    <div class="admin-user-meta">
                        <strong><?= e($userName) ?></strong>
                        <small><?= elang('admin.administrator') ?></small>
                    </div>
                </div>
                <form action="<?= e(siteUrl('/logout')) ?>" method="POST" class="inline-form">
                    <?= csrfInput() ?>
                    <button type="submit" class="btn btn-sm btn-secondary"><?= elang('nav.logout') ?></button>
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
