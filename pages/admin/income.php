<?php
if (!Auth::requireAdmin()) {
    return;
}

$incomeService = new IncomeReport();
$filters = $incomeService->resolveFilters($_GET);
$report = $incomeService->generate($filters);

if (!empty($pageParams['exportCsv'])) {
    $csv = $incomeService->toCsv($report);
    $filename = 'income-report-' . $filters['from'] . '-to-' . $filters['to'] . '.csv';
    downloadCsv($csv, $filename);
    return;
}

$f = $report['filters'];
$s = $report['summary'];
$byMethod = $report['byMethod'];
$expensesByCategory = $report['expensesByCategory'];
$timeline = $report['timeline'];
$topProducts = $report['topProducts'];
$orders = $report['orders'];

$exportQuery = http_build_query([
    'period' => $f['period'],
    'from' => $f['from'],
    'to' => $f['to'],
    'payment_status' => $f['payment_status'],
    'payment_method' => $f['payment_method'],
    'groupby' => $f['groupby'],
]);

$methodLabels = [
    'cod' => lang('checkout.method_cod'),
    'card' => lang('checkout.method_card'),
    'bank_transfer' => lang('checkout.method_bank'),
];
$unitLabel = lang('unit.' . $report['timelineGranularity']);
$title = lang('income.title');

require rootPath('includes/admin_header.php');
?>

<div class="admin-toolbar income-print-hide">
    <div>
        <p class="muted"><?= elang('income.subtitle') ?></p>
    </div>
    <div class="actions-cell">
        <a href="<?= e(siteUrl('/admin/expenses')) ?>" class="btn btn-sm btn-secondary"><?= elang('income.manage_expenses') ?></a>
        <a href="<?= e(siteUrl('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= elang('income.stock_movements') ?></a>
        <a href="<?= e(siteUrl('/admin/income/export?' . $exportQuery)) ?>" class="btn btn-sm btn-secondary"><?= elang('income.export_csv') ?></a>
        <button type="button" class="btn btn-sm" onclick="window.print()"><?= elang('income.print') ?></button>
    </div>
</div>

<div class="card income-filter-card income-print-hide">
    <div class="income-presets" role="group" aria-label="Report period presets">
        <?php
        $presets = [
            'day' => ['label' => lang('income.today'), 'group' => 'day'],
            'week' => ['label' => lang('income.last_7'), 'group' => 'week'],
            'month' => ['label' => lang('income.last_30'), 'group' => 'month'],
            'year' => ['label' => lang('income.this_year'), 'group' => 'year'],
            'all' => ['label' => lang('income.all_time'), 'group' => 'month'],
        ];
        foreach ($presets as $pKey => $meta):
            $q = http_build_query([
                'period' => $pKey,
                'groupby' => $meta['group'],
                'payment_status' => $f['payment_status'],
                'payment_method' => $f['payment_method'],
            ]);
        ?>
            <a href="<?= e(siteUrl('/admin/income?' . $q)) ?>" class="chart-tab <?= $f['period'] === $pKey ? 'active' : '' ?>">
                <?= e($meta['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form action="<?= e(siteUrl('/admin/income')) ?>" method="GET" class="income-filter-form">
        <input type="hidden" name="period" value="custom">
        <div class="income-filter-field">
            <label for="from"><?= elang('admin.stock.from') ?></label>
            <input id="from" type="date" name="from" value="<?= e($f['from']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="to"><?= elang('admin.stock.to') ?></label>
            <input id="to" type="date" name="to" value="<?= e($f['to']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="groupby"><?= elang('income.breakdown_by') ?></label>
            <select id="groupby" name="groupby">
                <option value="day" <?= $f['groupby'] === 'day' ? 'selected' : '' ?>><?= elang('income.every_day') ?></option>
                <option value="week" <?= $f['groupby'] === 'week' ? 'selected' : '' ?>><?= elang('income.every_week') ?></option>
                <option value="month" <?= $f['groupby'] === 'month' ? 'selected' : '' ?>><?= elang('income.every_month') ?></option>
                <option value="year" <?= $f['groupby'] === 'year' ? 'selected' : '' ?>><?= elang('income.every_year') ?></option>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="payment_status"><?= elang('admin.orders.payment_status') ?></label>
            <select id="payment_status" name="payment_status">
                <option value="all" <?= $f['payment_status'] === 'all' ? 'selected' : '' ?>><?= elang('income.all_statuses') ?></option>
                <option value="paid" <?= $f['payment_status'] === 'paid' ? 'selected' : '' ?>><?= elang('status.paid') ?></option>
                <option value="unpaid" <?= $f['payment_status'] === 'unpaid' ? 'selected' : '' ?>><?= elang('status.unpaid') ?></option>
                <option value="refunded" <?= $f['payment_status'] === 'refunded' ? 'selected' : '' ?>><?= elang('status.refunded') ?></option>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="payment_method"><?= elang('checkout.payment_method') ?></label>
            <select id="payment_method" name="payment_method">
                <option value="all" <?= $f['payment_method'] === 'all' ? 'selected' : '' ?>><?= elang('income.all_methods') ?></option>
                <option value="cod" <?= $f['payment_method'] === 'cod' ? 'selected' : '' ?>>COD</option>
                <option value="card" <?= $f['payment_method'] === 'card' ? 'selected' : '' ?>><?= elang('checkout.method_card') ?></option>
                <option value="bank_transfer" <?= $f['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>><?= elang('checkout.method_bank') ?></option>
            </select>
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= elang('income.apply') ?></button>
            <a href="<?= e(siteUrl('/admin/income')) ?>" class="btn btn-sm btn-secondary"><?= elang('income.reset') ?></a>
        </div>
    </form>
</div>

<div class="income-report-banner card">
    <div>
        <strong><?= elang('income.period') ?>: <?= e($f['label']) ?></strong>
        <span class="muted">
            (<?= e($f['from']) ?> &ndash; <?= e($f['to']) ?> &middot;
            <?= (int) $s['total_orders'] ?> <?= elang('admin.orders') ?>)
        </span>
    </div>
    <div class="muted">
        <?= elang('income.gross_margin') ?>: <strong><?= number_format((float) $s['gross_margin'], 1) ?>%</strong> &middot;
        <?= elang('income.net_margin') ?>: <strong><?= number_format((float) $s['net_margin'], 1) ?>%</strong> &middot;
        <?= elang('income.collection_rate') ?>: <strong><?= number_format((float) $s['collection_rate'], 1) ?>%</strong>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('income.product_sales_ex_tax') ?></span>
            <h2><?= e(formatMoney($s['active_subtotal'])) ?></h2>
            <span class="stat-sub"><?= elang('income.cogs') ?>: <?= e(formatMoney($s['cogs'])) ?></span>
        </div>
        <span class="stat-icon stat-icon--blue" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v.336a2.25 2.25 0 00-.684 4.355l1.618.54a.75.75 0 01-.237 1.469H8.75a.75.75 0 000 1.5h.5v.25a.75.75 0 001.5 0v-.336a2.25 2.25 0 00.684-4.355l-1.618-.54a.75.75 0 01.237-1.469h1.197a.75.75 0 000-1.5h-.5V6.75z"/></svg>
        </span>
    </div>

    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('income.gross_profit') ?></span>
            <h2><?= e(formatMoney($s['gross_profit'])) ?></h2>
            <span class="stat-sub"><?= number_format((float) $s['gross_margin'], 1) ?>%</span>
        </div>
        <span class="stat-icon stat-icon--indigo" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"/></svg>
        </span>
    </div>

    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('income.operating_expenses') ?></span>
            <h2><?= e(formatMoney($s['operating_expenses'])) ?></h2>
            <span class="stat-sub"><?= (int) $s['expense_count'] ?> &middot; <?= e(formatMoney($s['stock_purchased'])) ?></span>
        </div>
        <span class="stat-icon stat-icon--amber" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/></svg>
        </span>
    </div>

    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= elang('income.exact_net_profit') ?></span>
            <h2><?= e(formatMoney($s['net_profit'])) ?></h2>
            <span class="stat-sub"><?= elang('income.paid_collected', ['amount' => formatMoney($s['paid_income'])]) ?></span>
        </div>
        <span class="stat-icon <?= $s['net_profit'] >= 0 ? 'stat-icon--green' : 'stat-icon--red' ?>" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"/></svg>
        </span>
    </div>
</div>

<div class="admin-grid income-two-col">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('income.pnl_title') ?></h3>
            <span class="muted"><?= elang('income.reconciled') ?></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <tr>
                    <td><?= elang('income.product_sales_subtotal') ?></td>
                    <td class="num-col"><strong><?= e(formatMoney($s['active_subtotal'])) ?></strong></td>
                </tr>
                <tr>
                    <td><?= elang('income.cogs_line') ?></td>
                    <td class="num-col"><?= e(formatMoney($s['cogs'])) ?></td>
                </tr>
                <tr class="reconcile-total-row">
                    <td><strong><?= elang('income.gross_profit_line', ['rate' => number_format((float) $s['gross_margin'], 1)]) ?></strong></td>
                    <td class="num-col"><strong><?= e(formatMoney($s['gross_profit'])) ?></strong></td>
                </tr>
                <tr>
                    <td><?= elang('income.shipping_line') ?></td>
                    <td class="num-col"><?= e(formatMoney($s['active_shipping'])) ?></td>
                </tr>
                <tr>
                    <td><?= elang('income.expenses_line') ?></td>
                    <td class="num-col"><?= e(formatMoney($s['operating_expenses'])) ?></td>
                </tr>
                <tr class="reconcile-net-row">
                    <td><strong><?= elang('income.net_profit_line', ['rate' => number_format((float) $s['net_margin'], 1)]) ?></strong></td>
                    <td class="num-col"><strong><?= e(formatMoney($s['net_profit'])) ?></strong></td>
                </tr>
                <tr>
                    <td class="muted"><?= elang('income.paid_unpaid_line') ?></td>
                    <td class="num-col muted"><?= e(formatMoney($s['paid_income'])) ?> / <?= e(formatMoney($s['unpaid_income'])) ?></td>
                </tr>
                <tr>
                    <td class="muted"><?= elang('income.tax_restock_line') ?></td>
                    <td class="num-col muted"><?= e(formatMoney($s['active_tax'])) ?> &middot; <?= e(formatMoney($s['stock_purchased'])) ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('income.expenses_and_methods') ?></h3>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('income.expense_category') ?></th>
                    <th class="num-col"><?= elang('income.entries') ?></th>
                    <th class="num-col"><?= elang('admin.expenses.amount') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($expensesByCategory)): ?>
                    <tr><td colspan="3" class="muted"><?= elang('income.no_expenses_period') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($expensesByCategory as $ec): ?>
                        <tr>
                            <td><strong><?= e($ec['category']) ?></strong></td>
                            <td class="num-col"><?= (int) $ec['item_count'] ?></td>
                            <td class="num-col"><strong><?= e(formatMoney($ec['total_amount'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if (!empty($byMethod)): ?>
            <div class="table-wrap" style="margin-top: 14px;">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= elang('income.payment_method') ?></th>
                        <th class="num-col"><?= elang('admin.orders') ?></th>
                        <th class="num-col"><?= elang('status.paid') ?></th>
                        <th class="num-col"><?= elang('income.gross_active') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($byMethod as $row): ?>
                        <tr>
                            <td><?= e($methodLabels[$row['payment_method']] ?? strtoupper($row['payment_method'])) ?></td>
                            <td class="num-col"><?= (int) $row['order_count'] ?></td>
                            <td class="num-col"><?= e(formatMoney($row['paid_total'])) ?></td>
                            <td class="num-col"><strong><?= e(formatMoney($row['active_gross'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<section class="card income-ledger-card">
    <div class="section-header">
        <div>
            <h3 class="admin-card-title"><?= elang('income.breakdown_heading', ['unit' => $unitLabel]) ?></h3>
            <p class="muted" style="margin: 2px 0 0; font-size: 0.84rem;"><?= elang('income.breakdown_sub', ['unit' => $unitLabel]) ?></p>
        </div>
        <div class="chart-tabs income-print-hide" role="group" aria-label="Breakdown granularity">
            <?php foreach (['day' => lang('income.every_day'), 'week' => lang('income.every_week'), 'month' => lang('income.every_month'), 'year' => lang('income.every_year')] as $gKey => $gLabel):
                $gQuery = http_build_query([
                    'period' => $f['period'],
                    'from' => $f['from'],
                    'to' => $f['to'],
                    'payment_status' => $f['payment_status'],
                    'payment_method' => $f['payment_method'],
                    'groupby' => $gKey,
                ]);
            ?>
                <a href="<?= e(siteUrl('/admin/income?' . $gQuery)) ?>" class="chart-tab <?= $f['groupby'] === $gKey ? 'active' : '' ?>">
                    <?= e($gLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($timeline)): ?>
        <p class="muted"><?= elang('income.no_activity_period') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= elang('income.period') ?></th>
                    <th class="num-col"><?= elang('admin.orders') ?></th>
                    <th class="num-col"><?= elang('income.product_sales') ?></th>
                    <th class="num-col"><?= elang('income.cogs') ?></th>
                    <th class="num-col"><?= elang('income.gross_profit') ?></th>
                    <th class="num-col"><?= elang('cart.shipping') ?></th>
                    <th class="num-col"><?= elang('admin.expenses') ?></th>
                    <th class="num-col"><?= elang('income.net_profit') ?></th>
                    <th class="num-col"><?= elang('income.margin') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($timeline as $t): ?>
                    <tr>
                        <td><strong><?= e($t['period_label']) ?></strong></td>
                        <td class="num-col"><?= (int) $t['total_orders'] ?></td>
                        <td class="num-col"><?= e(formatMoney($t['subtotal'])) ?></td>
                        <td class="num-col"><?= e(formatMoney($t['cogs'])) ?></td>
                        <td class="num-col"><?= e(formatMoney($t['gross_profit'])) ?></td>
                        <td class="num-col"><?= e(formatMoney($t['shipping_fee'])) ?></td>
                        <td class="num-col"><?= e(formatMoney($t['expenses'])) ?></td>
                        <td class="num-col">
                            <strong class="<?= $t['net_profit'] >= 0 ? 'profit-pos' : 'profit-neg' ?>">
                                <?= e(formatMoney($t['net_profit'])) ?>
                            </strong>
                        </td>
                        <td class="num-col"><?= number_format((float) $t['net_margin'], 1) ?>%</td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<div class="admin-grid income-two-col">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('income.top_products') ?></h3>
            <span class="muted"><?= elang('income.active_orders') ?></span>
        </div>
        <?php if (empty($topProducts)): ?>
            <p class="muted"><?= elang('income.no_product_sales') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= elang('cart.product') ?></th>
                        <th class="num-col"><?= elang('income.units') ?></th>
                        <th class="num-col"><?= elang('income.sales') ?></th>
                        <th class="num-col"><?= elang('income.cogs') ?></th>
                        <th class="num-col"><?= elang('income.profit') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($topProducts as $prod): ?>
                        <?php $pProfit = (float) $prod['product_revenue'] - (float) $prod['product_cogs']; ?>
                        <tr>
                            <td><strong><?= e($prod['product_name']) ?></strong></td>
                            <td class="num-col"><?= (int) $prod['units_sold'] ?></td>
                            <td class="num-col"><?= e(formatMoney($prod['product_revenue'])) ?></td>
                            <td class="num-col"><?= e(formatMoney($prod['product_cogs'])) ?></td>
                            <td class="num-col"><strong><?= e(formatMoney($pProfit)) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= elang('income.ledger') ?></h3>
            <span class="muted"><?= count($orders) ?></span>
        </div>
        <?php if (empty($orders)): ?>
            <p class="muted"><?= elang('income.no_matching_orders') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= elang('orders.order_num') ?></th>
                        <th><?= elang('orders.date') ?></th>
                        <th><?= elang('orders.status') ?></th>
                        <th><?= elang('orders.payment') ?></th>
                        <th class="num-col"><?= elang('orders.total') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a href="<?= e(siteUrl('/admin/orders/' . $order['id'])) ?>"><strong><?= e($order['order_number']) ?></strong></a></td>
                            <td><?= e($order['created_at']) ?></td>
                            <td><span class="tag <?= e(statusBadgeClass($order['status'])) ?>"><?= e(statusText($order['status'])) ?></span></td>
                            <td><span class="tag <?= e(statusBadgeClass($order['payment_status'])) ?>"><?= e(statusText($order['payment_status'])) ?></span></td>
                            <td class="num-col"><strong><?= e(formatMoney($order['total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require rootPath('includes/admin_footer.php'); ?>
