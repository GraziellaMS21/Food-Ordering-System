<?php

namespace App\Models;

use App\Core\Database;
use DateInterval;
use DatePeriod;
use DateTime;
use PDO;

class AnalyticsModel
{
    public const PRESETS = [
        'today' => 'Today',
        'yesterday' => 'Yesterday',
        '7days' => 'Last 7 Days',
        '30days' => 'Last 30 Days',
        'month' => 'This Month',
        'all' => 'All Time',
        'custom' => 'Custom Range',
    ];

    public static function isValidDate(?string $date): bool
    {
        if ($date === null || trim($date) === '') {
            return false;
        }
        $dt = DateTime::createFromFormat('Y-m-d', trim($date));
        return $dt !== false && $dt->format('Y-m-d') === trim($date);
    }

    /**
     * Resolve preset + optional custom start/end dates into a validated date window.
     *
     * @return array{preset: string, start_date: ?string, end_date: ?string, is_single_day: bool}
     */
    public static function resolveDateRange(?string $preset, ?string $startDate, ?string $endDate): array
    {
        $preset = strtolower(trim((string) $preset));
        if (!array_key_exists($preset, self::PRESETS)) {
            $preset = 'today';
        }

        $today = new DateTime('today');

        if ($preset === 'custom' || (self::isValidDate($startDate) && self::isValidDate($endDate) && $preset === '')) {
            $s = self::isValidDate($startDate) ? trim((string) $startDate) : $today->format('Y-m-d');
            $e = self::isValidDate($endDate) ? trim((string) $endDate) : $s;
            if ($s > $e) {
                [$s, $e] = [$e, $s];
            }
            return [
                'preset' => 'custom',
                'start_date' => $s,
                'end_date' => $e,
                'is_single_day' => $s === $e,
            ];
        }

        return match ($preset) {
            'yesterday' => (function () use ($today) {
                $y = (clone $today)->modify('-1 day')->format('Y-m-d');
                return ['preset' => 'yesterday', 'start_date' => $y, 'end_date' => $y, 'is_single_day' => true];
            })(),
            '7days' => [
                'preset' => '7days',
                'start_date' => (clone $today)->modify('-6 days')->format('Y-m-d'),
                'end_date' => $today->format('Y-m-d'),
                'is_single_day' => false,
            ],
            '30days' => [
                'preset' => '30days',
                'start_date' => (clone $today)->modify('-29 days')->format('Y-m-d'),
                'end_date' => $today->format('Y-m-d'),
                'is_single_day' => false,
            ],
            'month' => [
                'preset' => 'month',
                'start_date' => $today->format('Y-m-01'),
                'end_date' => $today->format('Y-m-d'),
                'is_single_day' => $today->format('Y-m-01') === $today->format('Y-m-d'),
            ],
            'all' => [
                'preset' => 'all',
                'start_date' => null,
                'end_date' => null,
                'is_single_day' => false,
            ],
            default => [
                'preset' => 'today',
                'start_date' => $today->format('Y-m-d'),
                'end_date' => $today->format('Y-m-d'),
                'is_single_day' => true,
            ],
        };
    }

    /**
     * Build SQL date condition and PDO params.
     *
     * @return array{sql: string, params: array<string, string>}
     */
    private static function buildDateFilter(?string $startDate, ?string $endDate, string $alias = 'o'): array
    {
        if ($startDate !== null && $endDate !== null) {
            return [
                'sql' => "DATE({$alias}.created_at) BETWEEN :start_date AND :end_date",
                'params' => ['start_date' => $startDate, 'end_date' => $endDate],
            ];
        }

        return ['sql' => '1=1', 'params' => []];
    }

    public static function getKpis(?string $startDate, ?string $endDate): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                COALESCE(SUM(CASE WHEN o.payment_status = 'paid' AND o.order_status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS cash_collected,
                SUM(CASE WHEN o.payment_status = 'paid' AND o.order_status != 'cancelled' THEN 1 ELSE 0 END) AS paid_orders_count,
                COALESCE(SUM(CASE WHEN o.payment_status = 'unpaid' AND o.order_status IN ('pending', 'confirmed', 'preparing', 'ready') THEN o.total_amount ELSE 0 END), 0) AS pending_cash,
                SUM(CASE WHEN o.payment_status = 'unpaid' AND o.order_status IN ('pending', 'confirmed', 'preparing', 'ready') THEN 1 ELSE 0 END) AS pending_orders_count,
                SUM(CASE WHEN o.order_status = 'completed' THEN 1 ELSE 0 END) AS completed_orders,
                SUM(CASE WHEN o.order_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                COALESCE(SUM(CASE WHEN o.order_status = 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS cancelled_value,
                AVG(CASE WHEN o.order_status IN ('ready', 'completed') THEN GREATEST(0, TIMESTAMPDIFF(MINUTE, o.created_at, o.updated_at)) ELSE NULL END) AS avg_fulfillment_minutes
            FROM orders o
            WHERE {$filter['sql']}
        ");
        $stmt->execute($filter['params']);
        $row = $stmt->fetch() ?: [];

        $cashCollected = (float) ($row['cash_collected'] ?? 0);
        $paidOrdersCount = (int) ($row['paid_orders_count'] ?? 0);
        $completedOrders = (int) ($row['completed_orders'] ?? 0);
        $aovDenom = $paidOrdersCount > 0 ? $paidOrdersCount : $completedOrders;
        $aov = $aovDenom > 0 ? ($cashCollected / $aovDenom) : 0.0;

        return [
            'cash_collected' => $cashCollected,
            'paid_orders_count' => $paidOrdersCount,
            'pending_cash' => (float) ($row['pending_cash'] ?? 0),
            'pending_orders_count' => (int) ($row['pending_orders_count'] ?? 0),
            'completed_orders' => $completedOrders,
            'average_order_value' => $aov,
            'cancelled_count' => (int) ($row['cancelled_count'] ?? 0),
            'cancelled_value' => (float) ($row['cancelled_value'] ?? 0),
            'avg_fulfillment_minutes' => $row['avg_fulfillment_minutes'] !== null ? round((float) $row['avg_fulfillment_minutes'], 1) : 0.0,
        ];
    }

    /**
     * Revenue & Order Trend: hourly buckets for single day, daily buckets for multi-day/all.
     *
     * @return array{granularity: string, labels: string[], revenue: float[], orders: int[]}
     */
    public static function getRevenueTrend(?string $startDate, ?string $endDate, bool $isSingleDay): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        if ($isSingleDay) {
            $stmt = $pdo->prepare("
                SELECT
                    HOUR(o.created_at) AS bucket,
                    COUNT(o.id) AS order_count,
                    COALESCE(SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END), 0) AS paid_revenue
                FROM orders o
                WHERE o.order_status != 'cancelled'
                  AND {$filter['sql']}
                GROUP BY HOUR(o.created_at)
                ORDER BY bucket ASC
            ");
            $stmt->execute($filter['params']);
            $byHour = [];
            foreach ($stmt->fetchAll() as $r) {
                $byHour[(int) $r['bucket']] = [
                    'orders' => (int) $r['order_count'],
                    'revenue' => (float) $r['paid_revenue'],
                ];
            }

            $labels = [];
            $revenue = [];
            $orders = [];
            for ($h = 8; $h <= 18; $h++) {
                $labels[] = date('g A', mktime($h, 0, 0));
                $revenue[] = round($byHour[$h]['revenue'] ?? 0.0, 2);
                $orders[] = $byHour[$h]['orders'] ?? 0;
            }

            return [
                'granularity' => 'hourly',
                'labels' => $labels,
                'revenue' => $revenue,
                'orders' => $orders,
            ];
        }

        $stmt = $pdo->prepare("
            SELECT
                DATE(o.created_at) AS bucket,
                COUNT(o.id) AS order_count,
                COALESCE(SUM(CASE WHEN o.payment_status = 'paid' THEN o.total_amount ELSE 0 END), 0) AS paid_revenue
            FROM orders o
            WHERE o.order_status != 'cancelled'
              AND {$filter['sql']}
            GROUP BY DATE(o.created_at)
            ORDER BY bucket ASC
        ");
        $stmt->execute($filter['params']);
        $rows = $stmt->fetchAll();

        $byDate = [];
        foreach ($rows as $r) {
            $byDate[$r['bucket']] = [
                'orders' => (int) $r['order_count'],
                'revenue' => (float) $r['paid_revenue'],
            ];
        }

        $labels = [];
        $revenue = [];
        $orders = [];

        if ($startDate !== null && $endDate !== null) {
            $startDt = new DateTime($startDate);
            $endDt = new DateTime($endDate);
            $daysDiff = (int) $startDt->diff($endDt)->days;

            if ($daysDiff <= 62) {
                $period = new DatePeriod($startDt, new DateInterval('P1D'), (clone $endDt)->modify('+1 day'));
                foreach ($period as $dt) {
                    $key = $dt->format('Y-m-d');
                    $labels[] = $dt->format('M j');
                    $revenue[] = round($byDate[$key]['revenue'] ?? 0.0, 2);
                    $orders[] = $byDate[$key]['orders'] ?? 0;
                }
                return [
                    'granularity' => 'daily',
                    'labels' => $labels,
                    'revenue' => $revenue,
                    'orders' => $orders,
                ];
            }
        }

        foreach ($byDate as $dateStr => $vals) {
            $labels[] = date('M j', strtotime($dateStr));
            $revenue[] = round($vals['revenue'], 2);
            $orders[] = $vals['orders'];
        }

        return [
            'granularity' => 'daily',
            'labels' => $labels,
            'revenue' => $revenue,
            'orders' => $orders,
        ];
    }

    public static function getSalesByCategory(?string $startDate, ?string $endDate): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                COALESCE(c.name, 'Uncategorized') AS category_name,
                COALESCE(SUM(oi.quantity), 0) AS units_sold,
                COALESCE(SUM(oi.subtotal), 0) AS total_revenue
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            LEFT JOIN products p ON p.id = oi.product_id
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE o.order_status != 'cancelled'
              AND {$filter['sql']}
            GROUP BY c.id, c.name
            ORDER BY total_revenue DESC
        ");
        $stmt->execute($filter['params']);
        $rows = $stmt->fetchAll();

        $grandTotal = array_sum(array_map(fn($r) => (float) $r['total_revenue'], $rows));
        foreach ($rows as &$row) {
            $rev = (float) $row['total_revenue'];
            $row['units_sold'] = (int) $row['units_sold'];
            $row['total_revenue'] = round($rev, 2);
            $row['share_percent'] = $grandTotal > 0 ? round(($rev / $grandTotal) * 100, 1) : 0.0;
        }

        return $rows;
    }

    public static function getHourlyOrderVolume(?string $startDate, ?string $endDate): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                HOUR(o.created_at) AS order_hour,
                COUNT(o.id) AS order_count,
                COALESCE(SUM(o.total_amount), 0) AS total_revenue
            FROM orders o
            WHERE o.order_status != 'cancelled'
              AND {$filter['sql']}
            GROUP BY HOUR(o.created_at)
            ORDER BY order_hour ASC
        ");
        $stmt->execute($filter['params']);
        $byHour = [];
        foreach ($stmt->fetchAll() as $r) {
            $byHour[(int) $r['order_hour']] = [
                'order_count' => (int) $r['order_count'],
                'total_revenue' => (float) $r['total_revenue'],
            ];
        }

        $hours = [];
        for ($h = 8; $h <= 18; $h++) {
            $hours[] = [
                'hour' => $h,
                'label' => date('g A', mktime($h, 0, 0)),
                'order_count' => $byHour[$h]['order_count'] ?? 0,
                'total_revenue' => round($byHour[$h]['total_revenue'] ?? 0.0, 2),
            ];
        }

        return $hours;
    }

    public static function getDiningRatio(?string $startDate, ?string $endDate): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT o.dining_type, COUNT(o.id) AS order_count
            FROM orders o
            WHERE o.order_status != 'cancelled'
              AND {$filter['sql']}
            GROUP BY o.dining_type
        ");
        $stmt->execute($filter['params']);

        $dineIn = 0;
        $takeout = 0;
        foreach ($stmt->fetchAll() as $r) {
            if (($r['dining_type'] ?? '') === 'dine_in') {
                $dineIn += (int) $r['order_count'];
            } else {
                $takeout += (int) $r['order_count'];
            }
        }

        $total = $dineIn + $takeout;
        return [
            'dine_in_count' => $dineIn,
            'takeout_count' => $takeout,
            'total_count' => $total,
            'dine_in_percent' => $total > 0 ? round(($dineIn / $total) * 100, 1) : 0.0,
            'takeout_percent' => $total > 0 ? round(($takeout / $total) * 100, 1) : 0.0,
        ];
    }

    /**
     * Order Status & Payment Collection Breakdown for Chart.js.
     */
    public static function getOrderStatusBreakdown(?string $startDate, ?string $endDate): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                SUM(CASE WHEN o.payment_status = 'paid' AND o.order_status != 'cancelled' THEN 1 ELSE 0 END) AS paid_count,
                SUM(CASE WHEN o.payment_status = 'unpaid' AND o.order_status IN ('pending', 'confirmed', 'preparing', 'ready') THEN 1 ELSE 0 END) AS unpaid_active_count,
                SUM(CASE WHEN o.order_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count
            FROM orders o
            WHERE {$filter['sql']}
        ");
        $stmt->execute($filter['params']);
        $row = $stmt->fetch() ?: [];

        return [
            'paid_count' => (int) ($row['paid_count'] ?? 0),
            'unpaid_active_count' => (int) ($row['unpaid_active_count'] ?? 0),
            'cancelled_count' => (int) ($row['cancelled_count'] ?? 0),
        ];
    }

    /**
     * Daily revenue breakdown for CSV export.
     */
    public static function getDailyRevenueBreakdown(?string $startDate, ?string $endDate): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                DATE(o.created_at) AS sale_date,
                SUM(CASE WHEN o.order_status = 'completed' THEN 1 ELSE 0 END) AS completed_orders,
                COALESCE(SUM(CASE WHEN o.payment_status = 'paid' AND o.order_status != 'cancelled' THEN o.total_amount ELSE 0 END), 0) AS paid_revenue
            FROM orders o
            WHERE {$filter['sql']}
            GROUP BY DATE(o.created_at)
            ORDER BY sale_date ASC
        ");
        $stmt->execute($filter['params']);

        return $stmt->fetchAll();
    }

    public static function getTopSellingDishes(?string $startDate, ?string $endDate, int $limit = 5): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                oi.product_name AS dish_name,
                COALESCE(c.name, 'Canteen') AS category_name,
                COALESCE(SUM(oi.quantity), 0) AS total_sold,
                COALESCE(SUM(oi.subtotal), 0) AS total_revenue
            FROM order_items oi
            INNER JOIN orders o ON o.id = oi.order_id
            LEFT JOIN products p ON p.id = oi.product_id
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE o.order_status != 'cancelled'
              AND {$filter['sql']}
            GROUP BY oi.product_name, c.name
            ORDER BY total_sold DESC, total_revenue DESC
            LIMIT :lim
        ");
        foreach ($filter['params'] as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    public static function getSlowMovingDishes(?string $startDate, ?string $endDate, int $limit = 5): array
    {
        $pdo = Database::connection();
        $filter = self::buildDateFilter($startDate, $endDate, 'o');

        $stmt = $pdo->prepare("
            SELECT
                p.id,
                p.name AS dish_name,
                c.name AS category_name,
                COALESCE(SUM(oi.quantity), 0) AS total_sold
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            LEFT JOIN order_items oi ON oi.product_id = p.id
            LEFT JOIN orders o ON o.id = oi.order_id
                AND o.order_status != 'cancelled'
                AND {$filter['sql']}
            WHERE p.is_available = 1
            GROUP BY p.id, p.name, c.name
            ORDER BY total_sold ASC, p.name ASC
            LIMIT :lim
        ");
        foreach ($filter['params'] as $k => $v) {
            $stmt->bindValue(':' . $k, $v);
        }
        $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll();
    }

    /**
     * Today's live Z-Reading cash drawer reconciliation summary.
     */
    public static function getTodayZReading(): array
    {
        $pdo = Database::connection();
        $stmt = $pdo->query("
            SELECT
                SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN 1 ELSE 0 END) AS paid_orders_count,
                COALESCE(SUM(CASE WHEN payment_status = 'paid' AND order_status != 'cancelled' THEN total_amount ELSE 0 END), 0) AS collected_cash,
                SUM(CASE WHEN payment_status = 'unpaid' AND order_status IN ('pending','confirmed','preparing','ready') THEN 1 ELSE 0 END) AS unpaid_active_count,
                COALESCE(SUM(CASE WHEN payment_status = 'unpaid' AND order_status IN ('pending','confirmed','preparing','ready') THEN total_amount ELSE 0 END), 0) AS unpaid_active_value,
                SUM(CASE WHEN order_status = 'cancelled' THEN 1 ELSE 0 END) AS cancelled_count,
                COALESCE(SUM(CASE WHEN order_status = 'cancelled' THEN total_amount ELSE 0 END), 0) AS cancelled_value
            FROM orders
            WHERE DATE(created_at) = CURDATE()
        ");
        $row = $stmt->fetch() ?: [];

        return [
            'date' => date('Y-m-d'),
            'paid_orders_count' => (int) ($row['paid_orders_count'] ?? 0),
            'collected_cash' => round((float) ($row['collected_cash'] ?? 0), 2),
            'unpaid_active_count' => (int) ($row['unpaid_active_count'] ?? 0),
            'unpaid_active_value' => round((float) ($row['unpaid_active_value'] ?? 0), 2),
            'cancelled_count' => (int) ($row['cancelled_count'] ?? 0),
            'cancelled_value' => round((float) ($row['cancelled_value'] ?? 0), 2),
        ];
    }
}
