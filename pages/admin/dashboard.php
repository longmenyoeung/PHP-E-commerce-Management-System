<?php
if (!Auth::requireAdmin()) {
    return;
}

$orderStats = Order::stats();
$totalOrders = $orderStats['total_orders'];
$totalRevenue = $orderStats['total_revenue'];
$totalProducts = Product::countAll();
$totalUsers = User::countAll();
$recentOrders = Order::recent(5);
$lowStockProducts = Product::lowStock(10);
$chartData = (new IncomeReport())->buildDashboardChart();
$title = lang('admin.dashboard_title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar">
    <p class="muted"><?= elang('dash.overview') ?></p>
    <div class="actions-cell">
        <a href="<?= e(siteUrl('/admin/income')) ?>" class="btn btn-sm btn-secondary"><?= elang('dash.income_report') ?></a>
        <a href="<?= e(siteUrl('/admin/products?open=create')) ?>" class="btn btn-sm"><?= elang('dash.add_product') ?></a>
        <a href="<?= e(siteUrl('/admin/orders')) ?>" class="btn btn-sm btn-secondary"><?= elang('dash.view_orders') ?></a>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('dash.total_revenue') ?></span>
            <h2><?= e(formatMoney($totalRevenue)) ?></h2>
            <span class="stat-sub"><?= elang('dash.non_cancelled') ?></span>
        </div>
        <span class="stat-icon stat-icon--green" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v.336a2.25 2.25 0 00-.684 4.355l1.618.54a.75.75 0 01-.237 1.469H8.75a.75.75 0 000 1.5h.5v.25a.75.75 0 001.5 0v-.336a2.25 2.25 0 00.684-4.355l-1.618-.54a.75.75 0 01.237-1.469h1.197a.75.75 0 000-1.5h-.5V6.75z"/></svg>
        </span>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('dash.total_orders') ?></span>
            <h2><?= (int) $totalOrders ?></h2>
            <span class="stat-sub"><?= elang('dash.all_time_orders') ?></span>
        </div>
        <span class="stat-icon stat-icon--blue" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M3 1a1 1 0 000 2h1.22l.305 1.222.01.042 1.358 5.43-.893.892C3.74 11.846 4.632 14 6.414 14H15a1 1 0 000-2H6.414l1-1H14a1 1 0 00.894-.553l3-6A1 1 0 0017 3H6.28l-.31-1.243A1 1 0 005 1H3zM16 16.5a1.5 1.5 0 11-3 0 1.5 1.5 0 013 0zM6.5 18a1.5 1.5 0 100-3 1.5 1.5 0 000 3z"/></svg>
        </span>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('dash.products_label') ?></span>
            <h2><?= (int) $totalProducts ?></h2>
            <span class="stat-sub"><?= elang('dash.catalog_items') ?></span>
        </div>
        <span class="stat-icon stat-icon--amber" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 2L3 5.5v9L10 18l7-3.5v-9L10 2zM5 6.95l5 2.5 5-2.5L10 4.45 5 6.95z" clip-rule="evenodd"/></svg>
        </span>
    </div>
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('dash.registered_users') ?></span>
            <h2><?= (int) $totalUsers ?></h2>
            <span class="stat-sub"><?= elang('dash.user_accounts') ?></span>
        </div>
        <span class="stat-icon stat-icon--indigo" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M9 6a3 3 0 11-6 0 3 3 0 016 0zM17 6a3 3 0 11-6 0 3 3 0 016 0zM12.93 17c.046-.327.07-.66.07-1a6.97 6.97 0 00-1.5-4.33A5 5 0 0119 16v1h-6.07zM6 11a5 5 0 015 5v1H1v-1a5 5 0 015-5z"/></svg>
        </span>
    </div>
</div>

<section class="card chart-card" data-currency="<?= e(APP_CURRENCY) ?>">
    <div class="chart-header">
        <div>
            <h3 class="admin-card-title"><?= elang('dash.sales_cart_activity') ?></h3>
            <p class="muted chart-subtitle" data-chart-subtitle><?= elang('chart.last_7_days') ?></p>
        </div>
        <div class="chart-controls">
            <div class="chart-tabs" role="group" aria-label="Chart metric">
                <button type="button" class="chart-tab active" data-chart-metric="activity"><?= elang('dash.orders_and_carts') ?></button>
                <button type="button" class="chart-tab" data-chart-metric="revenue"><?= elang('dash.revenue') ?></button>
            </div>
            <div class="chart-tabs" role="group" aria-label="Time period">
                <button type="button" class="chart-tab" data-chart-period="day"><?= elang('dash.day') ?></button>
                <button type="button" class="chart-tab active" data-chart-period="week"><?= elang('dash.week') ?></button>
                <button type="button" class="chart-tab" data-chart-period="month"><?= elang('dash.month') ?></button>
                <button type="button" class="chart-tab" data-chart-period="year"><?= elang('dash.year') ?></button>
            </div>
        </div>
    </div>

    <div class="chart-summary-strip">
        <div class="chart-summary-item">
            <small><?= elang('dash.period_revenue') ?></small>
            <strong data-chart-total="revenue"><?= e(formatMoney($chartData['week']['totals']['revenue'] ?? 0)) ?></strong>
        </div>
        <div class="chart-summary-item">
            <small><?= elang('admin.orders') ?></small>
            <strong data-chart-total="orders"><?= (int) ($chartData['week']['totals']['orders'] ?? 0) ?></strong>
        </div>
        <div class="chart-summary-item">
            <small><?= elang('dash.shopping_carts') ?></small>
            <strong data-chart-total="carts"><?= (int) ($chartData['week']['totals']['carts'] ?? 0) ?></strong>
        </div>
    </div>

    <div class="chart-stage" id="admin-analytics-chart">
        <div class="chart-tooltip" id="admin-chart-tooltip" hidden></div>
    </div>

    <div class="chart-legend" id="admin-chart-legend">
        <span class="legend-item"><span class="legend-dot legend-dot--orders"></span> <?= elang('admin.orders') ?></span>
        <span class="legend-item"><span class="legend-dot legend-dot--carts"></span> <?= elang('dash.shopping_carts') ?></span>
    </div>

    <script type="application/json" id="admin-chart-data"><?= json_encode($chartData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
</section>

<div class="admin-grid">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('dash.recent_orders') ?></h3>
            <a href="<?= e(siteUrl('/admin/orders')) ?>"><?= elang('home.view_all') ?> &rarr;</a>
        </div>
        <?php if (empty($recentOrders)): ?>
            <p class="muted"><?= elang('dash.no_orders_yet') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= elang('orders.order_num') ?></th>
                        <th><?= elang('dash.customer') ?></th>
                        <th><?= elang('orders.status') ?></th>
                        <th><?= elang('orders.total') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($recentOrders as $order): ?>
                        <tr>
                            <td><a href="<?= e(siteUrl('/admin/orders/' . $order['id'])) ?>"><strong><?= e($order['order_number']) ?></strong></a></td>
                            <td><?= e($order['customer_name']) ?></td>
                            <td><span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span></td>
                            <td><strong><?= e(formatMoney($order['total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('dash.low_stock') ?></h3>
            <a href="<?= e(siteUrl('/admin/products')) ?>"><?= elang('dash.manage') ?> &rarr;</a>
        </div>
        <?php if (empty($lowStockProducts)): ?>
            <p class="muted"><?= elang('dash.well_stocked') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= elang('cart.product') ?></th>
                        <th><?= elang('product.sku') ?></th>
                        <th><?= elang('admin.products.stock') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($lowStockProducts as $item): ?>
                        <tr>
                            <td><a href="<?= e(siteUrl('/admin/products/' . $item['id'] . '/edit')) ?>"><?= e($item['name']) ?></a></td>
                            <td><code><?= e($item['sku']) ?></code></td>
                            <td><span class="tag tag-danger"><?= elang('dash.stock_left', ['count' => (int) $item['stock']]) ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
