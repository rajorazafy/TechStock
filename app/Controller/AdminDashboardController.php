<?php

declare(strict_types=1);

namespace App\Controller;

use DateTimeImmutable;
use DateTimeZone;
use flight\Engine;
use flight\database\SimplePdo;

class AdminDashboardController
{
    /** @var Engine<object> */
    private $app;

    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, SimplePdo $db)
    {
        $this->app = $app;
        $this->db = $db;
    }

    public function index(): void
    {
        $periodValue = filter_var($_GET['period'] ?? '30', FILTER_VALIDATE_INT);
        $period = in_array($periodValue, [7, 30, 90], true) ? $periodValue : 30;
        $timezone = new DateTimeZone(date_default_timezone_get());
        $utc = new DateTimeZone('UTC');
        $today = new DateTimeImmutable('today', $timezone);
        $periodStart = $today->modify('-' . ($period - 1) . ' days');
        $periodEnd = $today->modify('+1 day');
        $todayStartUtc = $today->setTimezone($utc)->format('Y-m-d H:i:s');
        $todayEndUtc = $periodEnd->setTimezone($utc)->format('Y-m-d H:i:s');
        $periodStartUtc = $periodStart->setTimezone($utc)->format('Y-m-d H:i:s');
        $periodEndUtc = $periodEnd->setTimezone($utc)->format('Y-m-d H:i:s');
        $offsets = [];
        for ($day = $periodStart; $day < $periodEnd; $day = $day->modify('+1 day')) {
            $offsets[$day->format('P')] = true;
        }
        $chartUsesLocalTimezone = count($offsets) === 1;
        $chartOffset = $chartUsesLocalTimezone ? (string) array_key_first($offsets) : '+00:00';

        $statusCounts = array_fill_keys(['pending', 'paid', 'cancelled'], 0);
        foreach ($this->db->fetchAll('SELECT status, COUNT(*) AS total FROM orders GROUP BY status') as $row) {
            $statusCounts[(string) $row['status']] = (int) $row['total'];
        }

        $todayOrders = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM orders WHERE created_at >= ? AND created_at < ?',
            [$todayStartUtc, $todayEndUtc]
        );
        $revenue = $this->db->fetchRow(
            "SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS total
             FROM orders o
             JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.status = 'paid'
               AND o.created_at >= ? AND o.created_at < ?",
            [$periodStartUtc, $periodEndUtc]
        );
        $dailyRows = $this->db->fetchAll(
            "SELECT date(o.created_at, ?) AS day, SUM(ol.quantity * ol.unit_price) AS total
             FROM orders o
             JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.status = 'paid'
               AND o.created_at >= ? AND o.created_at < ?
             GROUP BY date(o.created_at, ?)
             ORDER BY day",
            [$chartOffset, $periodStartUtc, $periodEndUtc, $chartOffset]
        );
        $dailyTotals = [];
        foreach ($dailyRows as $row) {
            $dailyTotals[(string) $row['day']] = (int) $row['total'];
        }
        if ($chartUsesLocalTimezone) {
            $chartStart = new DateTimeImmutable($periodStart->format('Y-m-d'), $timezone);
            $chartEnd = new DateTimeImmutable($periodEnd->format('Y-m-d'), $timezone);
        } else {
            $chartStart = (new DateTimeImmutable($periodStartUtc, $utc))->setTime(0, 0);
            $chartEnd = (new DateTimeImmutable($periodEndUtc, $utc))->setTime(0, 0);
            if ($chartEnd->format('Y-m-d H:i:s') < $periodEndUtc) {
                $chartEnd = $chartEnd->modify('+1 day');
            }
        }
        $dailyRevenue = [];
        for ($day = $chartStart; $day < $chartEnd; $day = $day->modify('+1 day')) {
            $date = $day->format('Y-m-d');
            $dailyRevenue[] = ['date' => $date, 'total' => $dailyTotals[$date] ?? 0];
        }
        $maximumDailyRevenue = max(array_column($dailyRevenue, 'total') ?: [0]);
        foreach ($dailyRevenue as &$day) {
            $day['barWidth'] = $maximumDailyRevenue > 0
                ? (int) round($day['total'] / $maximumDailyRevenue * 100)
                : 0;
        }
        unset($day);

        $lowStock = $this->db->fetchAll(
            'SELECT name, stock FROM products
             WHERE deleted_at IS NULL AND stock <= 5
             ORDER BY stock, name COLLATE NOCASE LIMIT 10'
        );
        $lowStockCount = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM products WHERE deleted_at IS NULL AND stock <= 5'
        );
        $productCount = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM products WHERE deleted_at IS NULL'
        );
        $customerCount = $this->db->fetchRow(
            'SELECT COUNT(*) AS total FROM customers WHERE deleted_at IS NULL'
        );
        $orderCount = $this->db->fetchRow('SELECT COUNT(*) AS total FROM orders');
        $bestSellers = $this->db->fetchAll(
            "SELECT p.name, SUM(ol.quantity) AS units
             FROM order_lines ol
             JOIN orders o ON o.id = ol.order_id
             JOIN products p ON p.id = ol.product_id
             WHERE o.status = 'paid'
             GROUP BY p.id
             ORDER BY units DESC, p.name COLLATE NOCASE
             LIMIT 5"
        );
        $categoryCounts = $this->db->fetchAll(
            'SELECT c.name, COUNT(p.id) AS products
             FROM categories c
             LEFT JOIN products p ON p.category_id = c.id AND p.deleted_at IS NULL
             GROUP BY c.id
             ORDER BY products DESC, c.name COLLATE NOCASE
             LIMIT 5'
        );
        $recentOrders = $this->db->fetchAll(
            'SELECT o.id, o.status, c.name AS customer,
                    COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS total_amount
             FROM orders o
             JOIN customers c ON c.id = o.customer_id
             LEFT JOIN order_lines ol ON ol.order_id = o.id
             GROUP BY o.id
             ORDER BY o.created_at DESC, o.id DESC LIMIT 5'
        );

        $this->app->render('admin/dashboard', [
            'statusCounts' => $statusCounts,
            'statusLabels' => ['pending' => 'En attente', 'paid' => 'Payée', 'cancelled' => 'Annulée'],
            'todayOrderCount' => (int) $todayOrders['total'],
            'period' => $period,
            'periodOptions' => [7, 30, 90],
            'revenue' => (int) $revenue['total'],
            'dailyRevenue' => $dailyRevenue,
            'chartTimezoneLabel' => $chartUsesLocalTimezone ? date_default_timezone_get() : 'UTC',
            'lowStock' => $lowStock,
            'lowStockCount' => (int) $lowStockCount['total'],
            'productCount' => (int) $productCount['total'],
            'customerCount' => (int) $customerCount['total'],
            'orderCount' => (int) $orderCount['total'],
            'bestSellers' => $bestSellers,
            'categoryCounts' => $categoryCounts,
            'recentOrders' => $recentOrders,
        ], 'body');
        $this->app->render('layout', ['title' => 'Back-office']);
    }
}
