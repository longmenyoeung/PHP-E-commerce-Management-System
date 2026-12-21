<?php
if (!Auth::requireAdmin()) {
    return;
}

$incomeService = new IncomeReport();
$filters = $incomeService->resolveFilters($_GET);
$report = $incomeService->generate($filters);

if (!empty($routeParams['exportCsv'])) {
    $csv = $incomeService->toCsv($report);
    $filename = 'income-report-' . $filters['from'] . '-to-' . $filters['to'] . '.csv';
    send_download($csv, $filename);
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
    'cod' => __('checkout.method_cod'),
    'card' => __('checkout.method_card'),
    'bank_transfer' => __('checkout.method_bank'),
];
$unitLabel = __('unit.' . $report['timelineGranularity']);
$title = __('income.title');

require base_path('includes/admin_header.php');
?>

<div class="admin-toolbar income-print-hide">
    <div>
        <p class="muted"><?= e__('income.subtitle') ?></p>
    </div>
    <div class="actions-cell">
        <a href="<?= e(url('/admin/expenses')) ?>" class="btn btn-sm btn-secondary"><?= e__('income.manage_expenses') ?></a>
        <a href="<?= e(url('/admin/stock')) ?>" class="btn btn-sm btn-secondary"><?= e__('income.stock_movements') ?></a>
        <a href="<?= e(url('/admin/income/export?' . $exportQuery)) ?>" class="btn btn-sm btn-secondary"><?= e__('income.export_csv') ?></a>
        <button type="button" class="btn btn-sm" onclick="window.print()"><?= e__('income.print') ?></button>
    </div>
</div>

<div class="card income-filter-card income-print-hide">
    <div class="income-presets" role="group" aria-label="Report period presets">
        <?php
        $presets = [
            'day' => ['label' => __('income.today'), 'group' => 'day'],
            'week' => ['label' => __('income.last_7'), 'group' => 'week'],
            'month' => ['label' => __('income.last_30'), 'group' => 'month'],
            'year' => ['label' => __('income.this_year'), 'group' => 'year'],
            'all' => ['label' => __('income.all_time'), 'group' => 'month'],
        ];
        foreach ($presets as $pKey => $meta):
            $q = http_build_query([
                'period' => $pKey,
                'groupby' => $meta['group'],
                'payment_status' => $f['payment_status'],
                'payment_method' => $f['payment_method'],
            ]);
        ?>
            <a href="<?= e(url('/admin/income?' . $q)) ?>" class="chart-tab <?= $f['period'] === $pKey ? 'active' : '' ?>">
                <?= e($meta['label']) ?>
            </a>
        <?php endforeach; ?>
    </div>

    <form action="<?= e(url('/admin/income')) ?>" method="GET" class="income-filter-form">
        <input type="hidden" name="period" value="custom">
        <div class="income-filter-field">
            <label for="from"><?= e__('admin.stock.from') ?></label>
            <input id="from" type="date" name="from" value="<?= e($f['from']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="to"><?= e__('admin.stock.to') ?></label>
            <input id="to" type="date" name="to" value="<?= e($f['to']) ?>">
        </div>
        <div class="income-filter-field">
            <label for="groupby"><?= e__('income.breakdown_by') ?></label>
            <select id="groupby" name="groupby">
                <option value="day" <?= $f['groupby'] === 'day' ? 'selected' : '' ?>><?= e__('income.every_day') ?></option>
                <option value="week" <?= $f['groupby'] === 'week' ? 'selected' : '' ?>><?= e__('income.every_week') ?></option>
                <option value="month" <?= $f['groupby'] === 'month' ? 'selected' : '' ?>><?= e__('income.every_month') ?></option>
                <option value="year" <?= $f['groupby'] === 'year' ? 'selected' : '' ?>><?= e__('income.every_year') ?></option>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="payment_status"><?= e__('admin.orders.payment_status') ?></label>
            <select id="payment_status" name="payment_status">
                <option value="all" <?= $f['payment_status'] === 'all' ? 'selected' : '' ?>><?= e__('income.all_statuses') ?></option>
                <option value="paid" <?= $f['payment_status'] === 'paid' ? 'selected' : '' ?>><?= e__('status.paid') ?></option>
                <option value="unpaid" <?= $f['payment_status'] === 'unpaid' ? 'selected' : '' ?>><?= e__('status.unpaid') ?></option>
                <option value="refunded" <?= $f['payment_status'] === 'refunded' ? 'selected' : '' ?>><?= e__('status.refunded') ?></option>
            </select>
        </div>
        <div class="income-filter-field">
            <label for="payment_method"><?= e__('checkout.payment_method') ?></label>
            <select id="payment_method" name="payment_method">
                <option value="all" <?= $f['payment_method'] === 'all' ? 'selected' : '' ?>><?= e__('income.all_methods') ?></option>
                <option value="cod" <?= $f['payment_method'] === 'cod' ? 'selected' : '' ?>>COD</option>
                <option value="card" <?= $f['payment_method'] === 'card' ? 'selected' : '' ?>><?= e__('checkout.method_card') ?></option>
                <option value="bank_transfer" <?= $f['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>><?= e__('checkout.method_bank') ?></option>
            </select>
        </div>
        <div class="income-filter-actions">
            <button type="submit" class="btn btn-sm"><?= e__('income.apply') ?></button>
            <a href="<?= e(url('/admin/income')) ?>" class="btn btn-sm btn-secondary"><?= e__('income.reset') ?></a>
        </div>
    </form>
</div>

<div class="income-report-banner card">
    <div>
        <strong><?= e__('income.period') ?>: <?= e($f['label']) ?></strong>
        <span class="muted">
            (<?= e($f['from']) ?> &ndash; <?= e($f['to']) ?> &middot;
            <?= (int) $s['total_orders'] ?> <?= e__('admin.orders') ?>)
        </span>
    </div>
    <div class="muted">
        <?= e__('income.gross_margin') ?>: <strong><?= number_format((float) $s['gross_margin'], 1) ?>%</strong> &middot;
        <?= e__('income.net_margin') ?>: <strong><?= number_format((float) $s['net_margin'], 1) ?>%</strong> &middot;
        <?= e__('income.collection_rate') ?>: <strong><?= number_format((float) $s['collection_rate'], 1) ?>%</strong>
    </div>
</div>

<div class="stats-grid">
    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('income.product_sales_ex_tax') ?></span>
            <h2><?= e(money($s['active_subtotal'])) ?></h2>
            <span class="stat-sub"><?= e__('income.cogs') ?>: <?= e(money($s['cogs'])) ?></span>
        </div>
        <span class="stat-icon stat-icon--blue" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-11.25a.75.75 0 00-1.5 0v.336a2.25 2.25 0 00-.684 4.355l1.618.54a.75.75 0 01-.237 1.469H8.75a.75.75 0 000 1.5h.5v.25a.75.75 0 001.5 0v-.336a2.25 2.25 0 00.684-4.355l-1.618-.54a.75.75 0 01.237-1.469h1.197a.75.75 0 000-1.5h-.5V6.75z"/></svg>
        </span>
    </div>

    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('income.gross_profit') ?></span>
            <h2><?= e(money($s['gross_profit'])) ?></h2>
            <span class="stat-sub"><?= number_format((float) $s['gross_margin'], 1) ?>%</span>
        </div>
        <span class="stat-icon stat-icon--indigo" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M2 10a8 8 0 018-8v8h8a8 8 0 11-16 0z"/></svg>
        </span>
    </div>

    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('income.operating_expenses') ?></span>
            <h2><?= e(money($s['operating_expenses'])) ?></h2>
            <span class="stat-sub"><?= (int) $s['expense_count'] ?> &middot; <?= e(money($s['stock_purchased'])) ?></span>
        </div>
        <span class="stat-icon stat-icon--amber" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd"/></svg>
        </span>
    </div>

    <div class="stat-card card">
        <div>
            <span class="stat-label"><?= e__('income.exact_net_profit') ?></span>
            <h2><?= e(money($s['net_profit'])) ?></h2>
            <span class="stat-sub"><?= e__('income.paid_collected', ['amount' => money($s['paid_income'])]) ?></span>
        </div>
        <span class="stat-icon <?= $s['net_profit'] >= 0 ? 'stat-icon--green' : 'stat-icon--red' ?>" aria-hidden="true">
            <svg viewBox="0 0 20 20" fill="currentColor"><path d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z"/></svg>
        </span>
    </div>
</div>

<div class="admin-grid income-two-col">
    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('income.pnl_title') ?></h3>
            <span class="muted"><?= e__('income.reconciled') ?></span>
        </div>
        <div class="table-wrap">
            <table class="table">
                <tbody>
                <tr>
                    <td><?= e__('income.product_sales_subtotal') ?></td>
                    <td class="num-col"><strong><?= e(money($s['active_subtotal'])) ?></strong></td>
                </tr>
                <tr>
                    <td><?= e__('income.cogs_line') ?></td>
                    <td class="num-col"><?= e(money($s['cogs'])) ?></td>
                </tr>
                <tr class="reconcile-total-row">
                    <td><strong><?= e__('income.gross_profit_line', ['rate' => number_format((float) $s['gross_margin'], 1)]) ?></strong></td>
                    <td class="num-col"><strong><?= e(money($s['gross_profit'])) ?></strong></td>
                </tr>
                <tr>
                    <td><?= e__('income.shipping_line') ?></td>
                    <td class="num-col"><?= e(money($s['active_shipping'])) ?></td>
                </tr>
                <tr>
                    <td><?= e__('income.expenses_line') ?></td>
                    <td class="num-col"><?= e(money($s['operating_expenses'])) ?></td>
                </tr>
                <tr class="reconcile-net-row">
                    <td><strong><?= e__('income.net_profit_line', ['rate' => number_format((float) $s['net_margin'], 1)]) ?></strong></td>
                    <td class="num-col"><strong><?= e(money($s['net_profit'])) ?></strong></td>
                </tr>
                <tr>
                    <td class="muted"><?= e__('income.paid_unpaid_line') ?></td>
                    <td class="num-col muted"><?= e(money($s['paid_income'])) ?> / <?= e(money($s['unpaid_income'])) ?></td>
                </tr>
                <tr>
                    <td class="muted"><?= e__('income.tax_restock_line') ?></td>
                    <td class="num-col muted"><?= e(money($s['active_tax'])) ?> &middot; <?= e(money($s['stock_purchased'])) ?></td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('income.expenses_and_methods') ?></h3>
        </div>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('income.expense_category') ?></th>
                    <th class="num-col"><?= e__('income.entries') ?></th>
                    <th class="num-col"><?= e__('admin.expenses.amount') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php if (empty($expensesByCategory)): ?>
                    <tr><td colspan="3" class="muted"><?= e__('income.no_expenses_period') ?></td></tr>
                <?php else: ?>
                    <?php foreach ($expensesByCategory as $ec): ?>
                        <tr>
                            <td><strong><?= e($ec['category']) ?></strong></td>
                            <td class="num-col"><?= (int) $ec['item_count'] ?></td>
                            <td class="num-col"><strong><?= e(money($ec['total_amount'])) ?></strong></td>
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
                        <th><?= e__('income.payment_method') ?></th>
                        <th class="num-col"><?= e__('admin.orders') ?></th>
                        <th class="num-col"><?= e__('status.paid') ?></th>
                        <th class="num-col"><?= e__('income.gross_active') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($byMethod as $row): ?>
                        <tr>
                            <td><?= e($methodLabels[$row['payment_method']] ?? strtoupper($row['payment_method'])) ?></td>
                            <td class="num-col"><?= (int) $row['order_count'] ?></td>
                            <td class="num-col"><?= e(money($row['paid_total'])) ?></td>
                            <td class="num-col"><strong><?= e(money($row['active_gross'])) ?></strong></td>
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
            <h3 class="admin-card-title"><?= e__('income.breakdown_heading', ['unit' => $unitLabel]) ?></h3>
            <p class="muted" style="margin: 2px 0 0; font-size: 0.84rem;"><?= e__('income.breakdown_sub', ['unit' => $unitLabel]) ?></p>
        </div>
        <div class="chart-tabs income-print-hide" role="group" aria-label="Breakdown granularity">
            <?php foreach (['day' => __('income.every_day'), 'week' => __('income.every_week'), 'month' => __('income.every_month'), 'year' => __('income.every_year')] as $gKey => $gLabel):
                $gQuery = http_build_query([
                    'period' => $f['period'],
                    'from' => $f['from'],
                    'to' => $f['to'],
                    'payment_status' => $f['payment_status'],
                    'payment_method' => $f['payment_method'],
                    'groupby' => $gKey,
                ]);
            ?>
                <a href="<?= e(url('/admin/income?' . $gQuery)) ?>" class="chart-tab <?= $f['groupby'] === $gKey ? 'active' : '' ?>">
                    <?= e($gLabel) ?>
                </a>
            <?php endforeach; ?>
        </div>
    </div>

    <?php if (empty($timeline)): ?>
        <p class="muted"><?= e__('income.no_activity_period') ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table">
                <thead>
                <tr>
                    <th><?= e__('income.period') ?></th>
                    <th class="num-col"><?= e__('admin.orders') ?></th>
                    <th class="num-col"><?= e__('income.product_sales') ?></th>
                    <th class="num-col"><?= e__('income.cogs') ?></th>
                    <th class="num-col"><?= e__('income.gross_profit') ?></th>
                    <th class="num-col"><?= e__('cart.shipping') ?></th>
                    <th class="num-col"><?= e__('admin.expenses') ?></th>
                    <th class="num-col"><?= e__('income.net_profit') ?></th>
                    <th class="num-col"><?= e__('income.margin') ?></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($timeline as $t): ?>
                    <tr>
                        <td><strong><?= e($t['period_label']) ?></strong></td>
                        <td class="num-col"><?= (int) $t['total_orders'] ?></td>
                        <td class="num-col"><?= e(money($t['subtotal'])) ?></td>
                        <td class="num-col"><?= e(money($t['cogs'])) ?></td>
                        <td class="num-col"><?= e(money($t['gross_profit'])) ?></td>
                        <td class="num-col"><?= e(money($t['shipping_fee'])) ?></td>
                        <td class="num-col"><?= e(money($t['expenses'])) ?></td>
                        <td class="num-col">
                            <strong class="<?= $t['net_profit'] >= 0 ? 'profit-pos' : 'profit-neg' ?>">
                                <?= e(money($t['net_profit'])) ?>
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
            <h3 class="admin-card-title"><?= e__('income.top_products') ?></h3>
            <span class="muted"><?= e__('income.active_orders') ?></span>
        </div>
        <?php if (empty($topProducts)): ?>
            <p class="muted"><?= e__('income.no_product_sales') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= e__('cart.product') ?></th>
                        <th class="num-col"><?= e__('income.units') ?></th>
                        <th class="num-col"><?= e__('income.sales') ?></th>
                        <th class="num-col"><?= e__('income.cogs') ?></th>
                        <th class="num-col"><?= e__('income.profit') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($topProducts as $prod): ?>
                        <?php $pProfit = (float) $prod['product_revenue'] - (float) $prod['product_cogs']; ?>
                        <tr>
                            <td><strong><?= e($prod['product_name']) ?></strong></td>
                            <td class="num-col"><?= (int) $prod['units_sold'] ?></td>
                            <td class="num-col"><?= e(money($prod['product_revenue'])) ?></td>
                            <td class="num-col"><?= e(money($prod['product_cogs'])) ?></td>
                            <td class="num-col"><strong><?= e(money($pProfit)) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>

    <section class="card">
        <div class="section-header">
            <h3 class="admin-card-title"><?= e__('income.ledger') ?></h3>
            <span class="muted"><?= count($orders) ?></span>
        </div>
        <?php if (empty($orders)): ?>
            <p class="muted"><?= e__('income.no_matching_orders') ?></p>
        <?php else: ?>
            <div class="table-wrap">
                <table class="table">
                    <thead>
                    <tr>
                        <th><?= e__('orders.order_num') ?></th>
                        <th><?= e__('orders.date') ?></th>
                        <th><?= e__('orders.status') ?></th>
                        <th><?= e__('orders.payment') ?></th>
                        <th class="num-col"><?= e__('orders.total') ?></th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a href="<?= e(url('/admin/orders/' . $order['id'])) ?>"><strong><?= e($order['order_number']) ?></strong></a></td>
                            <td><?= e($order['created_at']) ?></td>
                            <td><span class="tag <?= e(status_badge_class($order['status'])) ?>"><?= e(translate_status($order['status'])) ?></span></td>
                            <td><span class="tag <?= e(status_badge_class($order['payment_status'])) ?>"><?= e(translate_status($order['payment_status'])) ?></span></td>
                            <td class="num-col"><strong><?= e(money($order['total'])) ?></strong></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </section>
</div>

<?php require base_path('includes/admin_footer.php'); ?>
