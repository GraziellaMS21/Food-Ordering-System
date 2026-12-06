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

        $kpis = AnalyticsModel::getKpis($s, $e);
        $dailyRows = AnalyticsModel::getDailyRevenueBreakdown($s, $e);
        $categories = AnalyticsModel::getSalesByCategory($s, $e);
        $topDishes = AnalyticsModel::getTopSellingDishes($s, $e, 5);

        $startLabel = $s ?? 'all';
        $endLabel = $e ?? date('Y-m-d');
        $filename = "meal_deal_sales_summary_{$startLabel}_to_{$endLabel}.csv";

        $lines = [
            ['Meal & Deal Food Hub - Sales Summary Report'],
            ['Date Range', ($s && $e) ? "{$s} to {$e}" : 'All Time', 'Generated At', date('Y-m-d H:i:s')],
            [],
            ['Section 1: KPI Summary', 'Value'],
            ['Cash Collected (PHP)', number_format($kpis['cash_collected'], 2, '.', '')],
            ['Pending Unpaid Cash (PHP)', number_format($kpis['pending_cash'], 2, '.', '')],
            ['Completed Orders', $kpis['completed_orders']],
            ['Average Order Value (PHP)', number_format($kpis['average_order_value'], 2, '.', '')],
            ['Avg Prep Time (Mins)', $kpis['avg_fulfillment_minutes']],
            [],
            ['Section 2: Daily Revenue Breakdown'],
            ['Date', 'Completed Orders', 'Paid Revenue (PHP)'],
        ];

        foreach ($dailyRows as $dr) {
            $lines[] = [
                $dr['sale_date'],
                (int) $dr['completed_orders'],
                number_format((float) $dr['paid_revenue'], 2, '.', ''),
            ];
        }

        $lines[] = [];
        $lines[] = ['Section 3: Category Performance'];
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
        $lines[] = ['Section 4: Best-Selling Dishes'];
        $lines[] = ['Dish Name', 'Units Sold', 'Revenue (PHP)'];
        foreach ($topDishes as $dish) {
            $lines[] = [
                $dish['dish_name'],
                (int) $dish['total_sold'],
                number_format((float) $dish['total_revenue'], 2, '.', ''),
            ];
        }

        CsvExporter::downloadLines($filename, $lines);
    }
}
