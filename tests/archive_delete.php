<?php

declare(strict_types=1);

$db = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
]);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec((string) file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->exec((string) file_get_contents(__DIR__ . '/../database/seed.sql'));

$customerId = (int) $db->query("SELECT id FROM customers WHERE phone = '0340000004'")->fetchColumn();
$db->prepare('UPDATE customers SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$customerId]);
$db->prepare('DELETE FROM customers WHERE id = ? AND deleted_at IS NOT NULL')->execute([$customerId]);
if ($db->query("SELECT 1 FROM customers WHERE id = $customerId")->fetchColumn() !== false) {
    throw new RuntimeException('An archived customer without order history should be permanently deletable.');
}

$productId = (int) $db->query("SELECT id FROM products WHERE reference = 'ACC-002'")->fetchColumn();
$db->prepare('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$productId]);
$db->prepare('DELETE FROM products WHERE id = ? AND deleted_at IS NOT NULL')->execute([$productId]);
if ($db->query("SELECT 1 FROM products WHERE id = $productId")->fetchColumn() !== false) {
    throw new RuntimeException('An archived product without order history should be permanently deletable.');
}

$linkedProductId = (int) $db->query("SELECT id FROM products WHERE reference = 'LAP-001'")->fetchColumn();
$db->prepare('UPDATE products SET deleted_at = CURRENT_TIMESTAMP WHERE id = ?')->execute([$linkedProductId]);
try {
    $db->prepare('DELETE FROM products WHERE id = ? AND deleted_at IS NOT NULL')->execute([$linkedProductId]);
    throw new RuntimeException('A product referenced by an order line must not be permanently deleted.');
} catch (PDOException $exception) {
    if (strpos($exception->getMessage(), 'FOREIGN KEY constraint failed') === false) {
        throw $exception;
    }
}
if ($db->query("SELECT 1 FROM products WHERE id = $linkedProductId")->fetchColumn() === false) {
    throw new RuntimeException('A failed permanent deletion must keep the historical product.');
}

echo "Archive deletion constraints: OK\n";
