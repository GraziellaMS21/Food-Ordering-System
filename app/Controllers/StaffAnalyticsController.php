<?php

namespace App\Controllers;

use App\Core\Controller;
use App\Core\CsvExporter;
use App\Middleware\AuthMiddleware;
use App\Models\AnalyticsModel;

class StaffAnalyticsController extends Controller
{
    /**
     * Render the Staff Sales & Kitchen Analytics dashboard.
     */
    public function index(): void
    {
        AuthMiddleware::check();

        $presetParam = $_GET['preset'] ?? ($_GET['range'] ?? null);
        $startParam = $_GET['start_date'] ?? null;
        $endParam = $_GET['end_date'] ?? null;

        // If user submitted custom dates without explicitly changing preset, treat as custom
        if ($presetParam === null && (AnalyticsModel::isValidDate($startParam) || AnalyticsModel::isValidDate($endParam))) {
            $presetParam = 'custom';
        }

        $window = AnalyticsModel::resolveDateRange($presetParam ?? 'today', $startParam, $endParam);
        $s = $window['start_date'];
        $e = $window['end_date'];

        $this->render('staff/analytics/index', [
            'title' => 'Sales & Kitchen Analytics',
            'preset' => $window['preset'],
            'startDate' => $s ?? '',
            'endDate' => $e ?? '',
            'isSingleDay' => $window['is_single_day'],
            'kpis' => AnalyticsModel::getKpis($s, $e),
            'revenueTrend' => AnalyticsModel::getRevenueTrend($s, $e, $window['is_single_day']),
            'categories' => AnalyticsModel::getSalesByCategory($s, $e),
            'hourlyVolume' => AnalyticsModel::getHourlyOrderVolume($s, $e),
            'diningRatio' => AnalyticsModel::getDiningRatio($s, $e),
            'statusBreakdown' => AnalyticsModel::getOrderStatusBreakdown($s, $e),
            'topDishes' => AnalyticsModel::getTopSellingDishes($s, $e, 5),
            'slowDishes' => AnalyticsModel::getSlowMovingDishes($s, $e, 5),
            'zReading' => AnalyticsModel::getTodayZReading(),
        ], 'layouts/admin');
    }

    /**
     * Return today's Z-Reading reconciliation totals as JSON (GET /staff/analytics/z-reading).
     */
    public function zReading(): void
    {
        AuthMiddleware::check();
        $this->json([
            'success' => true,
            'z_reading' => AnalyticsModel::getTodayZReading(),
        ]);
    }

    /**
     * Export filtered analytics summary & top dishes as CSV (CSRF-protected).
     */
    public function exportCsv(): void
    {
        AuthMiddleware::check();

        $token = (string) ($_GET['csrf_token'] ?? '');
        if (!verify_csrf_token($token)) {
            http_response_code(403);
            die('403 Forbidden - Invalid or expired CSRF token.');
        }

        $presetParam = $_GET['preset'] ?? ($_GET['range'] ?? 'today');
        $window = AnalyticsModel::resolveDateRange(
            $presetParam,
            $_GET['start_date'] ?? null,
            $_GET['end_date'] ?? null
        );
        $s = $window['start_date'];
        $e = $window['end_date'];

        $allSections = ['kpis', 'daily_trend', 'peak_hours', 'category_dining', 'top_dishes', 'watchlist'];
        $rawSections = $_GET['sections'] ?? $allSections;
        if (!is_array($rawSections)) {
            $rawSections = [$rawSections];
        }
        $selectedSections = array_values(array_intersect($allSections, array_map('strval', $rawSections)));
        if (empty($selectedSections)) {
            $selectedSections = $allSections;
        }

        $startLabel = $s ?? 'all';
        $endLabel = $e ?? date('Y-m-d');
        $filename = "meal_deal_sales_summary_{$startLabel}_to_{$endLabel}.csv";

        $lines = [
            ['Meal & Deal Food Hub - Sales & Kitchen Analytics Report'],
            ['Date Range', ($s && $e) ? "{$s} to {$e}" : 'All Time', 'Generated At', date('Y-m-d H:i:s')],
        ];

        if (in_array('kpis', $selectedSections, true)) {
            $kpis = AnalyticsModel::getKpis($s, $e);
            $lines[] = [];
            $lines[] = ['Section: Top-Level KPI Summary', 'Value'];
            $lines[] = ['Cash Collected (PHP)', number_format($kpis['cash_collected'], 2, '.', '')];
            $lines[] = ['Paid Orders Count', $kpis['paid_orders_count']];
            $lines[] = ['Pending Unpaid Cash (PHP)', number_format($kpis['pending_cash'], 2, '.', '')];
            $lines[] = ['Pending Unpaid Orders', $kpis['pending_orders_count']];
            $lines[] = ['Completed Orders', $kpis['completed_orders']];
            $lines[] = ['Average Order Value (PHP)', number_format($kpis['average_order_value'], 2, '.', '')];
            $lines[] = ['Avg Prep Time (Mins)', $kpis['avg_fulfillment_minutes']];
        }

        if (in_array('daily_trend', $selectedSections, true)) {
            $dailyRows = AnalyticsModel::getDailyRevenueBreakdown($s, $e);
            $lines[] = [];
            $lines[] = ['Section: Daily Sales Revenue Trend'];
            $lines[] = ['Date', 'Completed Orders', 'Paid Revenue (PHP)'];
            foreach ($dailyRows as $dr) {
                $lines[] = [
                    $dr['sale_date'],
                    (int) $dr['completed_orders'],
                    number_format((float) $dr['paid_revenue'], 2, '.', ''),
                ];
            }
        }

        if (in_array('peak_hours', $selectedSections, true)) {
            $hourlyRows = AnalyticsModel::getHourlyOrderVolume($s, $e);
            $lines[] = [];
            $lines[] = ['Section: Peak Canteen Hours (8 AM - 6 PM)'];
            $lines[] = ['Hour', 'Order Count', 'Total Revenue (PHP)'];
            foreach ($hourlyRows as $hr) {
                $lines[] = [
                    $hr['label'],
                    (int) $hr['order_count'],
                    number_format((float) $hr['total_revenue'], 2, '.', ''),
                ];
            }
        }

        if (in_array('category_dining', $selectedSections, true)) {
            $categories = AnalyticsModel::getSalesByCategory($s, $e);
            $diningRatio = AnalyticsModel::getDiningRatio($s, $e);
            $lines[] = [];
            $lines[] = ['Section: Category Revenue Breakdown'];
            $lines[] = ['Category', 'Units Sold', 'Revenue (PHP)', 'Revenue Share %'];
            foreach ($categories as $cat) {
                $lines[] = [
                    $cat['category_name'],
                    (int) $cat['units_sold'],
                    number_format((float) $cat['total_revenue'], 2, '.', ''),
                    $cat['share_percent'] . '%',
                ];
            }
            $lines[] = [];
            $lines[] = ['Dine-In vs. Takeout Split', 'Orders', 'Share %'];
            $lines[] = ['Dine-In', $diningRatio['dine_in_count'], $diningRatio['dine_in_percent'] . '%'];
            $lines[] = ['Takeout', $diningRatio['takeout_count'], $diningRatio['takeout_percent'] . '%'];
        }

        if (in_array('top_dishes', $selectedSections, true)) {
            $topDishes = AnalyticsModel::getTopSellingDishes($s, $e, 5);
            $lines[] = [];
            $lines[] = ['Section: Top 5 Best-Selling Dishes'];
            $lines[] = ['Dish Name', 'Category', 'Units Sold', 'Revenue (PHP)'];
            foreach ($topDishes as $dish) {
                $lines[] = [
                    $dish['dish_name'],
                    $dish['category_name'] ?? 'Canteen',
                    (int) $dish['total_sold'],
                    number_format((float) $dish['total_revenue'], 2, '.', ''),
                ];
            }
        }

        if (in_array('watchlist', $selectedSections, true)) {
            $slowDishes = AnalyticsModel::getSlowMovingDishes($s, $e, 5);
            $kpis = $kpis ?? AnalyticsModel::getKpis($s, $e);
            $lines[] = [];
            $lines[] = ['Section: Low-Demand & Cancellation Watchlist'];
            $lines[] = ['Dish Name', 'Category', 'Units Sold'];
            foreach ($slowDishes as $dish) {
                $lines[] = [
                    $dish['dish_name'],
                    $dish['category_name'] ?? 'Uncategorized',
                    (int) $dish['total_sold'],
                ];
            }
            $lines[] = ['Cancelled Orders Summary', $kpis['cancelled_count'] . ' orders', 'Lost Value: PHP ' . number_format($kpis['cancelled_value'], 2, '.', '')];
        }

        CsvExporter::downloadLines($filename, $lines);
    }
}
