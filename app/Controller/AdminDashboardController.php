<?php

declare(strict_types=1);

namespace App\Controller;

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
        $statusCounts = array_fill_keys(['pending', 'paid', 'cancelled'], 0);
        foreach ($this->db->fetchAll('SELECT status, COUNT(*) AS total FROM orders GROUP BY status') as $row) {
            $statusCounts[(string) $row['status']] = (int) $row['total'];
        }

        $revenue = $this->db->fetchRow(
            "SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS total
             FROM orders o
             JOIN order_lines ol ON ol.order_id = o.id
             WHERE o.status = 'paid'
               AND o.created_at >= datetime('now', '-30 days')"
        );
        $lowStock = $this->db->fetchAll(
            'SELECT name, stock FROM products
             WHERE deleted_at IS NULL AND stock <= 5
             ORDER BY stock, name COLLATE NOCASE LIMIT 10'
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
            'revenue' => (int) $revenue['total'],
            'lowStock' => $lowStock,
            'recentOrders' => $recentOrders,
        ], 'body');
        $this->app->render('layout', ['title' => 'Back-office']);
    }
}
