<?php

/**
 * IncomeReport Class
 *
 * Builds Dashboard chart analytics and reconciled Income / Profit & Loss reports
 * across Daily, Weekly, Monthly, and Yearly intervals.
 */
class IncomeReport
{
    public function buildDashboardChart(): array
    {
        $nowTs = Order::databaseTimestamp();
        $todayStart = strtotime(date('Y-m-d 00:00:00', $nowTs));
        $monthStart = strtotime(date('Y-m-01 00:00:00', $nowTs));

        $periods = [
            'day' => [
                'subtitle' => lang('chart.today_hourly'),
                'sqlFormat' => '%Y-%m-%d %H:00',
                'since' => date('Y-m-d 00:00:00', $nowTs),
                'count' => 24,
                'step' => 'hour',
                'startTs' => $todayStart,
                'keyFormat' => 'Y-m-d H:00',
                'labelFormat' => 'H:00',
                'tooltipFormat' => 'M j, H:00',
            ],
            'week' => [
                'subtitle' => lang('chart.last_7_days'),
                'sqlFormat' => '%Y-%m-%d',
                'since' => date('Y-m-d 00:00:00', strtotime('-6 days', $todayStart)),
                'count' => 7,
                'step' => 'day',
                'startTs' => strtotime('-6 days', $todayStart),
                'keyFormat' => 'Y-m-d',
                'labelFormat' => 'D j',
                'tooltipFormat' => 'D, M j',
            ],
            'month' => [
                'subtitle' => lang('chart.last_30_days'),
                'sqlFormat' => '%Y-%m-%d',
                'since' => date('Y-m-d 00:00:00', strtotime('-29 days', $todayStart)),
                'count' => 30,
                'step' => 'day',
                'startTs' => strtotime('-29 days', $todayStart),
                'keyFormat' => 'Y-m-d',
                'labelFormat' => 'M j',
                'tooltipFormat' => 'M j, Y',
            ],
            'year' => [
                'subtitle' => lang('chart.last_12_months'),
                'sqlFormat' => '%Y-%m',
                'since' => date('Y-m-01 00:00:00', strtotime('-11 months', $monthStart)),
                'count' => 12,
                'step' => 'month',
                'startTs' => strtotime('-11 months', $monthStart),
                'keyFormat' => 'Y-m',
                'labelFormat' => 'M',
                'tooltipFormat' => 'F Y',
            ],
        ];

        $result = [];
        foreach ($periods as $key => $cfg) {
            $ordersMap = Order::seriesSince($cfg['sqlFormat'], $cfg['since']);
            $cartsMap = Cart::seriesSince($cfg['sqlFormat'], $cfg['since']);

            $points = [];
            $sumRevenue = 0.0;
            $sumOrders = 0;
            $sumCarts = 0;

            for ($i = 0; $i < $cfg['count']; $i++) {
                $ts = strtotime('+' . $i . ' ' . $cfg['step'], $cfg['startTs']);
                $bucketKey = date($cfg['keyFormat'], $ts);
                $orders = $ordersMap[$bucketKey]['orders'] ?? 0;
                $revenue = $ordersMap[$bucketKey]['revenue'] ?? 0.0;
                $carts = $cartsMap[$bucketKey] ?? 0;

                $sumRevenue += $revenue;
                $sumOrders += $orders;
                $sumCarts += $carts;

                $points[] = [
                    'label' => date($cfg['labelFormat'], $ts),
                    'tooltip' => date($cfg['tooltipFormat'], $ts),
                    'orders' => $orders,
                    'revenue' => round($revenue, 2),
                    'carts' => $carts,
                ];
            }

            $result[$key] = [
                'subtitle' => $cfg['subtitle'],
                'totals' => [
                    'revenue' => round($sumRevenue, 2),
                    'orders' => $sumOrders,
                    'carts' => $sumCarts,
                ],
                'points' => $points,
            ];
        }

        return $result;
    }

    public function resolveFilters(array $input): array
    {
        $nowTs = Order::databaseTimestamp();
        $today = date('Y-m-d', $nowTs);
        $allowedPeriods = ['day', 'week', 'month', 'year', 'all', 'custom'];
        $rawPeriod = (string) ($input['period'] ?? 'month');
        $period = in_array($rawPeriod, $allowedPeriods, true) ? $rawPeriod : 'month';

        $fromInput = (string) ($input['from'] ?? '');
        $toInput = (string) ($input['to'] ?? '');
        if ($this->isValidDate($fromInput) && $this->isValidDate($toInput) && $rawPeriod === 'custom') {
            $period = 'custom';
        }

        $rangeMap = [
            'day' => [$today, $today, lang('income.today') . ' (' . date('M j, Y', $nowTs) . ')'],
            'week' => [date('Y-m-d', strtotime('-6 days', $nowTs)), $today, lang('income.last_7')],
            'month' => [date('Y-m-d', strtotime('-29 days', $nowTs)), $today, lang('income.last_30')],
            'year' => [date('Y-01-01', $nowTs), $today, lang('income.this_year') . ' (' . date('Y', $nowTs) . ')'],
            'all' => ['2000-01-01', $today, lang('income.all_time')],
        ];

        if ($period === 'custom' && $this->isValidDate($fromInput) && $this->isValidDate($toInput)) {
            if ($fromInput > $toInput) {
                [$fromInput, $toInput] = [$toInput, $fromInput];
            }
            $from = $fromInput;
            $to = $toInput;
            $label = date('M j, Y', strtotime($from)) . ' – ' . date('M j, Y', strtotime($to));
        } else {
            if ($period === 'custom') {
                $period = 'month';
            }
            [$from, $to, $label] = $rangeMap[$period];
        }

        $allowedPayment = ['all', 'paid', 'unpaid', 'refunded'];
        $rawPayment = (string) ($input['payment_status'] ?? 'all');
        $paymentStatus = in_array($rawPayment, $allowedPayment, true) ? $rawPayment : 'all';

        $allowedMethods = ['all', 'cod', 'card', 'bank_transfer'];
        $rawMethod = (string) ($input['payment_method'] ?? 'all');
        $paymentMethod = in_array($rawMethod, $allowedMethods, true) ? $rawMethod : 'all';

        $allowedGroupBy = ['day', 'week', 'month', 'year'];
        $defaultGroup = in_array($period, ['week', 'month', 'year'], true) ? $period : ($period === 'all' ? 'month' : 'day');
        $rawGroup = (string) ($input['groupby'] ?? $defaultGroup);
        $groupBy = in_array($rawGroup, $allowedGroupBy, true) ? $rawGroup : $defaultGroup;

        return [
            'period' => $period,
            'from' => $from,
            'to' => $to,
            'label' => $label,
            'payment_status' => $paymentStatus,
            'payment_method' => $paymentMethod,
            'groupby' => $groupBy,
        ];
    }

    public function generate(array $filters): array
    {
        [$whereSql, $params] = $this->buildWhere($filters, 'o');

        $summaryRow = Database::fetch(
            "SELECT
                COUNT(*) AS total_orders,
                COALESCE(SUM(o.total), 0) AS all_orders_total,

                SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'paid' THEN 1 ELSE 0 END) AS paid_count,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'paid' THEN o.total ELSE 0 END), 0) AS paid_income,

                SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'unpaid' THEN 1 ELSE 0 END) AS unpaid_count,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'unpaid' THEN o.total ELSE 0 END), 0) AS unpaid_income,

                SUM(CASE WHEN o.payment_status = 'refunded' THEN 1 ELSE 0 END) AS refunded_count,
                COALESCE(SUM(CASE WHEN o.payment_status = 'refunded' THEN o.total ELSE 0 END), 0) AS refunded_total,

                SUM(CASE WHEN o.status = 'cancelled' AND o.payment_status != 'refunded' THEN 1 ELSE 0 END) AS cancelled_count,
                COALESCE(SUM(CASE WHEN o.status = 'cancelled' AND o.payment_status != 'refunded' THEN o.total ELSE 0 END), 0) AS cancelled_total,

                SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN 1 ELSE 0 END) AS active_count,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.subtotal ELSE 0 END), 0) AS active_subtotal,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.tax ELSE 0 END), 0) AS active_tax,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.shipping_fee ELSE 0 END), 0) AS active_shipping,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.total ELSE 0 END), 0) AS active_gross
             FROM orders o
             WHERE {$whereSql}",
            $params
        ) ?: [];

        $cogsRow = Database::fetch(
            "SELECT COALESCE(SUM(
                        oi.quantity * (CASE WHEN oi.unit_cost > 0 THEN oi.unit_cost ELSE COALESCE(p.cost_price, 0) END)
                    ), 0) AS total_cogs
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE {$whereSql}
               AND o.status != 'cancelled'
               AND o.payment_status != 'refunded'",
            $params
        ) ?: [];

        $expenseRow = Database::fetch(
            'SELECT COALESCE(SUM(amount), 0) AS total_expenses, COUNT(*) AS expense_count
             FROM expenses
             WHERE expense_date >= ? AND expense_date <= ?',
            [$filters['from'], $filters['to']]
        ) ?: [];

        $stockPurchaseRow = Database::fetch(
            "SELECT COALESCE(SUM(total_cost), 0) AS stock_purchased,
                    COALESCE(SUM(quantity_change), 0) AS units_purchased
             FROM stock_movements
             WHERE type = 'purchase' AND created_at >= ? AND created_at <= ?",
            [$filters['from'] . ' 00:00:00', $filters['to'] . ' 23:59:59']
        ) ?: [];

        $activeCount = (int) ($summaryRow['active_count'] ?? 0);
        $activeSubtotal = round((float) ($summaryRow['active_subtotal'] ?? 0), 2);
        $activeShipping = round((float) ($summaryRow['active_shipping'] ?? 0), 2);
        $activeGross = round((float) ($summaryRow['active_gross'] ?? 0), 2);
        $paidIncome = round((float) ($summaryRow['paid_income'] ?? 0), 2);
        $unpaidIncome = round((float) ($summaryRow['unpaid_income'] ?? 0), 2);
        $refundedTotal = round((float) ($summaryRow['refunded_total'] ?? 0), 2);
        $cancelledTotal = round((float) ($summaryRow['cancelled_total'] ?? 0), 2);

        $cogs = round((float) ($cogsRow['total_cogs'] ?? 0), 2);
        $grossProfit = round($activeSubtotal - $cogs, 2);
        $operatingExpenses = round((float) ($expenseRow['total_expenses'] ?? 0), 2);
        $netProfit = round($grossProfit + $activeShipping - $operatingExpenses, 2);
        $netRevenueExTax = round($activeSubtotal + $activeShipping, 2);

        $summary = [
            'total_orders' => (int) ($summaryRow['total_orders'] ?? 0),
            'all_orders_total' => round((float) ($summaryRow['all_orders_total'] ?? 0), 2),
            'paid_count' => (int) ($summaryRow['paid_count'] ?? 0),
            'paid_income' => $paidIncome,
            'unpaid_count' => (int) ($summaryRow['unpaid_count'] ?? 0),
            'unpaid_income' => $unpaidIncome,
            'refunded_count' => (int) ($summaryRow['refunded_count'] ?? 0),
            'refunded_total' => $refundedTotal,
            'cancelled_count' => (int) ($summaryRow['cancelled_count'] ?? 0),
            'cancelled_total' => $cancelledTotal,
            'active_count' => $activeCount,
            'active_subtotal' => $activeSubtotal,
            'active_tax' => round((float) ($summaryRow['active_tax'] ?? 0), 2),
            'active_shipping' => $activeShipping,
            'active_gross' => $activeGross,
            'cogs' => $cogs,
            'gross_profit' => $grossProfit,
            'gross_margin' => $activeSubtotal > 0 ? round(($grossProfit / $activeSubtotal) * 100, 1) : 0.0,
            'operating_expenses' => $operatingExpenses,
            'expense_count' => (int) ($expenseRow['expense_count'] ?? 0),
            'net_profit' => $netProfit,
            'net_margin' => $netRevenueExTax > 0 ? round(($netProfit / $netRevenueExTax) * 100, 1) : 0.0,
            'stock_purchased' => round((float) ($stockPurchaseRow['stock_purchased'] ?? 0), 2),
            'units_purchased' => (int) ($stockPurchaseRow['units_purchased'] ?? 0),
            'avg_order_value' => $activeCount > 0 ? round($activeGross / $activeCount, 2) : 0.0,
            'collection_rate' => $activeGross > 0 ? round(($paidIncome / $activeGross) * 100, 1) : 0.0,
        ];

        $byMethod = Database::fetchAll(
            "SELECT
                o.payment_method,
                COUNT(*) AS order_count,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'paid' THEN o.total ELSE 0 END), 0) AS paid_total,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'unpaid' THEN o.total ELSE 0 END), 0) AS unpaid_total,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.total ELSE 0 END), 0) AS active_gross
             FROM orders o
             WHERE {$whereSql}
             GROUP BY o.payment_method
             ORDER BY active_gross DESC",
            $params
        );

        $expensesByCategory = Database::fetchAll(
            'SELECT category, COUNT(*) AS item_count, COALESCE(SUM(amount), 0) AS total_amount
             FROM expenses
             WHERE expense_date >= ? AND expense_date <= ?
             GROUP BY category
             ORDER BY total_amount DESC',
            [$filters['from'], $filters['to']]
        );

        $timeline = $this->buildProfitTimeline($filters, $whereSql, $params);

        $topProducts = Database::fetchAll(
            "SELECT
                oi.product_name,
                SUM(oi.quantity) AS units_sold,
                COALESCE(SUM(oi.line_total), 0) AS product_revenue,
                COALESCE(SUM(oi.quantity * (CASE WHEN oi.unit_cost > 0 THEN oi.unit_cost ELSE COALESCE(p.cost_price, 0) END)), 0) AS product_cogs
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE {$whereSql}
               AND o.status != 'cancelled'
               AND o.payment_status != 'refunded'
             GROUP BY oi.product_id, oi.product_name
             ORDER BY product_revenue DESC
             LIMIT 10",
            $params
        );

        $orders = Database::fetchAll(
            "SELECT
                o.*,
                u.name AS customer_name,
                u.email AS customer_email
             FROM orders o
             INNER JOIN users u ON u.id = o.user_id
             WHERE {$whereSql}
             ORDER BY o.created_at DESC, o.id DESC",
            $params
        );

        return [
            'filters' => $filters,
            'summary' => $summary,
            'byMethod' => $byMethod,
            'expensesByCategory' => $expensesByCategory,
            'timeline' => $timeline,
            'timelineGranularity' => $filters['groupby'],
            'topProducts' => $topProducts,
            'orders' => $orders,
        ];
    }

    public function toCsv(array $report): string
    {
        $handle = fopen('php://temp', 'r+');
        fwrite($handle, "\xEF\xBB\xBF");

        $f = $report['filters'];
        $s = $report['summary'];

        fputcsv($handle, ['ShopLite Exact Income & Profit Report']);
        fputcsv($handle, ['Period', $f['label'] . ' (' . $f['from'] . ' to ' . $f['to'] . ')']);
        fputcsv($handle, ['Breakdown Granularity', ucfirst($f['groupby'])]);
        fputcsv($handle, ['Payment Status Filter', ucfirst($f['payment_status'])]);
        fputcsv($handle, ['Payment Method Filter', strtoupper($f['payment_method'])]);
        fputcsv($handle, []);

        fputcsv($handle, ['Profit & Loss Metric', 'Amount', 'Details / Count']);
        fputcsv($handle, ['Product Sales (Subtotal)', number_format($s['active_subtotal'], 2, '.', ''), $s['active_count'] . ' active orders']);
        fputcsv($handle, ['Cost of Goods Sold (COGS)', number_format($s['cogs'], 2, '.', ''), '']);
        fputcsv($handle, ['Gross Profit (Sales - COGS)', number_format($s['gross_profit'], 2, '.', ''), $s['gross_margin'] . '% margin']);
        fputcsv($handle, ['Shipping Fees Collected', number_format($s['active_shipping'], 2, '.', ''), '']);
        fputcsv($handle, ['Operating Expenses', number_format($s['operating_expenses'], 2, '.', ''), $s['expense_count'] . ' expense entries']);
        fputcsv($handle, ['Exact Net Profit', number_format($s['net_profit'], 2, '.', ''), $s['net_margin'] . '% net margin']);
        fputcsv($handle, ['Tax Collected (Pass-through)', number_format($s['active_tax'], 2, '.', ''), '']);
        fputcsv($handle, ['Gross Active Sales (Subtotal + Tax + Shipping)', number_format($s['active_gross'], 2, '.', ''), '']);
        fputcsv($handle, ['Collected Income (Paid)', number_format($s['paid_income'], 2, '.', ''), $s['paid_count'] . ' orders']);
        fputcsv($handle, ['Pending Receivables (Unpaid)', number_format($s['unpaid_income'], 2, '.', ''), $s['unpaid_count'] . ' orders']);
        fputcsv($handle, ['Stock Restocked from Suppliers', number_format($s['stock_purchased'], 2, '.', ''), $s['units_purchased'] . ' units']);
        fputcsv($handle, []);

        fputcsv($handle, ['Period Breakdown (' . ucfirst($f['groupby']) . ')', 'Orders', 'Subtotal', 'COGS', 'Gross Profit', 'Shipping', 'Expenses', 'Net Profit', 'Margin %']);
        foreach ($report['timeline'] as $row) {
            fputcsv($handle, [
                $row['period_label'],
                $row['total_orders'],
                number_format($row['subtotal'], 2, '.', ''),
                number_format($row['cogs'], 2, '.', ''),
                number_format($row['gross_profit'], 2, '.', ''),
                number_format($row['shipping_fee'], 2, '.', ''),
                number_format($row['expenses'], 2, '.', ''),
                number_format($row['net_profit'], 2, '.', ''),
                number_format($row['net_margin'], 1, '.', '') . '%',
            ]);
        }
        fputcsv($handle, []);

        fputcsv($handle, [
            'Order #', 'Date', 'Customer', 'Email', 'Method', 'Order Status',
            'Payment Status', 'Subtotal', 'Tax', 'Shipping', 'Total'
        ]);
        foreach ($report['orders'] as $order) {
            fputcsv($handle, [
                $this->safeCsvCell($order['order_number']),
                $this->safeCsvCell($order['created_at']),
                $this->safeCsvCell($order['customer_name']),
                $this->safeCsvCell($order['customer_email']),
                $this->safeCsvCell(strtoupper($order['payment_method'])),
                $this->safeCsvCell(ucfirst($order['status'])),
                $this->safeCsvCell(ucfirst($order['payment_status'])),
                number_format((float) $order['subtotal'], 2, '.', ''),
                number_format((float) $order['tax'], 2, '.', ''),
                number_format((float) $order['shipping_fee'], 2, '.', ''),
                number_format((float) $order['total'], 2, '.', ''),
            ]);
        }

        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return (string) $csv;
    }

    /**
     * Prevents spreadsheet CSV formula injection (=, +, -, @, tab, CR) on untrusted strings.
     */
    private function safeCsvCell($value): string
    {
        $str = (string) ($value ?? '');
        if ($str !== '' && preg_match('/^[=+\-@\t\r]/', $str) && !is_numeric($str)) {
            return "'" . $str;
        }
        return $str;
    }

    private function buildProfitTimeline(array $filters, string $whereSql, array $params): array
    {
        $formats = [
            'day' => ['order' => '%Y-%m-%d', 'expense' => '%Y-%m-%d'],
            'week' => ['order' => '%x-W%v', 'expense' => '%x-W%v'],
            'month' => ['order' => '%Y-%m', 'expense' => '%Y-%m'],
            'year' => ['order' => '%Y', 'expense' => '%Y'],
        ];
        $cfg = $formats[$filters['groupby']] ?? $formats['month'];
        $orderFmt = $cfg['order'];
        $expFmt = $cfg['expense'];

        $orderRows = Database::fetchAll(
            "SELECT
                DATE_FORMAT(o.created_at, '{$orderFmt}') AS period_key,
                COUNT(*) AS total_orders,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.subtotal ELSE 0 END), 0) AS subtotal,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.tax ELSE 0 END), 0) AS tax,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.shipping_fee ELSE 0 END), 0) AS shipping_fee,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status = 'paid' THEN o.total ELSE 0 END), 0) AS paid_income,
                COALESCE(SUM(CASE WHEN o.status != 'cancelled' AND o.payment_status != 'refunded' THEN o.total ELSE 0 END), 0) AS active_gross
             FROM orders o
             WHERE {$whereSql}
             GROUP BY DATE_FORMAT(o.created_at, '{$orderFmt}')",
            $params
        );

        $cogsRows = Database::fetchAll(
            "SELECT
                DATE_FORMAT(o.created_at, '{$orderFmt}') AS period_key,
                COALESCE(SUM(oi.quantity * (CASE WHEN oi.unit_cost > 0 THEN oi.unit_cost ELSE COALESCE(p.cost_price, 0) END)), 0) AS cogs
             FROM order_items oi
             INNER JOIN orders o ON o.id = oi.order_id
             LEFT JOIN products p ON p.id = oi.product_id
             WHERE {$whereSql}
               AND o.status != 'cancelled'
               AND o.payment_status != 'refunded'
             GROUP BY DATE_FORMAT(o.created_at, '{$orderFmt}')",
            $params
        );

        $expenseRows = Database::fetchAll(
            "SELECT
                DATE_FORMAT(expense_date, '{$expFmt}') AS period_key,
                COALESCE(SUM(amount), 0) AS expenses
             FROM expenses
             WHERE expense_date >= ? AND expense_date <= ?
             GROUP BY DATE_FORMAT(expense_date, '{$expFmt}')",
            [$filters['from'], $filters['to']]
        );

        $buckets = [];
        foreach ($orderRows as $row) {
            $k = $row['period_key'];
            $buckets[$k] = [
                'period_key' => $k,
                'period_label' => $this->formatPeriodLabel($k, $filters['groupby']),
                'total_orders' => (int) $row['total_orders'],
                'subtotal' => round((float) $row['subtotal'], 2),
                'tax' => round((float) $row['tax'], 2),
                'shipping_fee' => round((float) $row['shipping_fee'], 2),
                'paid_income' => round((float) $row['paid_income'], 2),
                'active_gross' => round((float) $row['active_gross'], 2),
                'cogs' => 0.0,
                'expenses' => 0.0,
            ];
        }

        foreach ($cogsRows as $row) {
            $k = $row['period_key'];
            if (isset($buckets[$k])) {
                $buckets[$k]['cogs'] = round((float) $row['cogs'], 2);
            }
        }

        foreach ($expenseRows as $row) {
            $k = $row['period_key'];
            if (!isset($buckets[$k])) {
                $buckets[$k] = [
                    'period_key' => $k,
                    'period_label' => $this->formatPeriodLabel($k, $filters['groupby']),
                    'total_orders' => 0,
                    'subtotal' => 0.0,
                    'tax' => 0.0,
                    'shipping_fee' => 0.0,
                    'paid_income' => 0.0,
                    'active_gross' => 0.0,
                    'cogs' => 0.0,
                    'expenses' => 0.0,
                ];
            }
            $buckets[$k]['expenses'] = round((float) $row['expenses'], 2);
        }

        krsort($buckets);

        foreach ($buckets as &$b) {
            $b['gross_profit'] = round($b['subtotal'] - $b['cogs'], 2);
            $b['net_profit'] = round($b['gross_profit'] + $b['shipping_fee'] - $b['expenses'], 2);
            $revBase = $b['subtotal'] + $b['shipping_fee'];
            $b['net_margin'] = $revBase > 0 ? round(($b['net_profit'] / $revBase) * 100, 1) : 0.0;
        }
        unset($b);

        return array_values($buckets);
    }

    private function formatPeriodLabel(string $key, string $groupBy): string
    {
        if ($groupBy === 'week' && preg_match('/^(\d{4})-W(\d{2})$/', $key, $m)) {
            $dt = (new DateTimeImmutable())->setISODate((int) $m[1], (int) $m[2]);
            $end = $dt->modify('+6 days');
            return $key . ' (' . $dt->format('M j') . '–' . $end->format('M j') . ')';
        }
        if ($groupBy === 'month' && preg_match('/^\d{4}-\d{2}$/', $key)) {
            return date('F Y', strtotime($key . '-01'));
        }
        return $key;
    }

    private function buildWhere(array $filters, string $alias): array
    {
        $clauses = ["{$alias}.created_at >= ?", "{$alias}.created_at <= ?"];
        $params = [
            $filters['from'] . ' 00:00:00',
            $filters['to'] . ' 23:59:59',
        ];

        if ($filters['payment_status'] !== 'all') {
            $clauses[] = "{$alias}.payment_status = ?";
            $params[] = $filters['payment_status'];
        }

        if ($filters['payment_method'] !== 'all') {
            $clauses[] = "{$alias}.payment_method = ?";
            $params[] = $filters['payment_method'];
        }

        return [implode(' AND ', $clauses), $params];
    }

    private function isValidDate(string $date): bool
    {
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $parts = explode('-', $date);
        return checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0]);
    }
}
