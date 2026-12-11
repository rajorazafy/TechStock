<?php

declare(strict_types=1);

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec((string) file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec((string) file_get_contents(__DIR__ . '/../database/seed.sql'));

$db->exec(
    "UPDATE orders SET created_at = CASE id
        WHEN 1 THEN '2026-01-11 09:00:00'
        WHEN 2 THEN '2026-01-10 10:00:00'
        WHEN 3 THEN '2026-01-08 10:00:00'
        WHEN 4 THEN '2025-12-20 10:00:00'
     END WHERE id BETWEEN 1 AND 4"
);

$todayCount = $db->query(
    "SELECT COUNT(*) FROM orders
     WHERE created_at >= '2026-01-11 00:00:00' AND created_at < '2026-01-12 00:00:00'"
)->fetchColumn();
if ((int) $todayCount !== 1) {
    throw new RuntimeException('The dashboard must count orders created during the selected local day.');
}

$revenueQuery = $db->prepare(
    "SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0)
     FROM orders o
     JOIN order_lines ol ON ol.order_id = o.id
     WHERE o.status = 'paid' AND o.created_at >= ? AND o.created_at < ?"
);
$revenueQuery->execute(['2026-01-05 00:00:00', '2026-01-12 00:00:00']);
if ((int) $revenueQuery->fetchColumn() !== 1690000) {
    throw new RuntimeException('The seven-day revenue must include only paid orders in the period.');
}

$revenueQuery->execute(['2025-12-13 00:00:00', '2026-01-12 00:00:00']);
if ((int) $revenueQuery->fetchColumn() !== 2070000) {
    throw new RuntimeException('The thirty-day revenue must include all paid orders in the period.');
}

$daily = $db->prepare(
    "SELECT date(o.created_at, '+00:00') AS day, SUM(ol.quantity * ol.unit_price) AS total
     FROM orders o
     JOIN order_lines ol ON ol.order_id = o.id
     WHERE o.status = 'paid' AND o.created_at >= ? AND o.created_at < ?
     GROUP BY date(o.created_at, '+00:00') ORDER BY day"
);
$daily->execute(['2026-01-05 00:00:00', '2026-01-12 00:00:00']);
$rows = $daily->fetchAll();
if (count($rows) !== 1 || $rows[0]['day'] !== '2026-01-10' || (int) $rows[0]['total'] !== 1690000) {
    throw new RuntimeException('The daily chart must group paid revenue by creation date.');
}

echo "Dashboard metrics: OK\n";
