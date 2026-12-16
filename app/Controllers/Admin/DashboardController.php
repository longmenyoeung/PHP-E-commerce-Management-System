<?php

namespace App\Controllers\Admin;

use App\Core\Controller;
use App\Core\Response;
use App\Models\Cart;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;

class DashboardController extends Controller
{
    public function index(): Response
    {
        $orderStats = Order::stats();

        return $this->view('admin/dashboard', [
            'title' => __('admin.dashboard_title'),
            'totalOrders' => $orderStats['total_orders'],
            'totalRevenue' => $orderStats['total_revenue'],
            'totalProducts' => Product::countAll(),
            'totalUsers' => User::countAll(),
            'recentOrders' => Order::recent(5),
            'lowStockProducts' => Product::lowStock(10),
            'chartData' => $this->buildChartData(),
        ], 'layouts/admin');
    }

    /**
     * Build Day, Week, Month, and Year series for Orders, Revenue, and Carts.
     */
    private function buildChartData(): array
    {
        $nowTs = Order::databaseTimestamp();
        $todayStart = strtotime(date('Y-m-d 00:00:00', $nowTs));
        $monthStart = strtotime(date('Y-m-01 00:00:00', $nowTs));

        $periods = [
            'day' => [
                'subtitle' => __('chart.today_hourly'),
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
                'subtitle' => __('chart.last_7_days'),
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
                'subtitle' => __('chart.last_30_days'),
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
                'subtitle' => __('chart.last_12_months'),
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
}
