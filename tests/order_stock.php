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
    "INSERT INTO users (name, email, password_hash, role, is_active)
     VALUES ('Test client', 'test-client@example.test', 'hash', 'user', 1)"
);
$userId = (int) $db->lastInsertId();
$customer = $db->prepare('INSERT INTO customers (user_id, name, phone) VALUES (?, ?, ?)');
$customer->execute([$userId, 'Test client', '0390000001']);
$customerId = (int) $db->lastInsertId();

$product = $db->query("SELECT id, price, stock FROM products WHERE reference = 'ACC-002'")->fetch();
$productId = (int) $product['id'];
$initialStock = (int) $product['stock'];
$price = (int) $product['price'];

$db->beginTransaction();
$overbooked = $db->prepare(
    "INSERT INTO orders (customer_id, user_id, status) VALUES (?, ?, 'pending')"
);
$overbooked->execute([$customerId, $userId]);
$overbookedOrderId = (int) $db->lastInsertId();
try {
    $db->prepare(
        'INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)'
    )->execute([$overbookedOrderId, $productId, $initialStock + 1, $price]);
    throw new RuntimeException('An order must not reserve more stock than is available.');
} catch (PDOException) {
    $db->rollBack();
}
$stockAfterRejectedOrder = (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
if ($stockAfterRejectedOrder !== $initialStock) {
    throw new RuntimeException('A rejected order must not change stock.');
}

$order = $db->prepare(
    "INSERT INTO orders (customer_id, user_id, status) VALUES (?, ?, 'pending')"
);
$order->execute([$customerId, $userId]);
$orderId = (int) $db->lastInsertId();
$line = $db->prepare('INSERT INTO order_lines (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)');
$line->execute([$orderId, $productId, 2, $price]);
$reservedStock = (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
if ($reservedStock !== $initialStock - 2) {
    throw new RuntimeException('Adding a pending order line must reserve stock once.');
}

$delete = $db->prepare('DELETE FROM order_lines WHERE order_id = ?');
$delete->execute([$orderId]);
$restoredStock = (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
if ($restoredStock !== $initialStock) {
    throw new RuntimeException('Deleting a pending line must restore its stock.');
}

$line->execute([$orderId, $productId, 1, $price]);
$db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$orderId]);
$cancelledStock = (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
if ($cancelledStock !== $initialStock) {
    throw new RuntimeException('Cancelling a pending order must restore reserved stock.');
}

foreach ([
    "UPDATE orders SET status = 'pending' WHERE id = $orderId",
    "INSERT INTO order_lines (order_id, product_id, quantity, unit_price)
     VALUES ($orderId, $productId, 1, $price)",
] as $invalidChange) {
    try {
        $db->exec($invalidChange);
        throw new RuntimeException('A cancelled order must not be reopened or changed.');
    } catch (PDOException) {
        // The database trigger rejects the invalid transition or line insertion.
    }
}

$paidOrder = $db->prepare(
    "INSERT INTO orders (customer_id, user_id, status) VALUES (?, ?, 'pending')"
);
$paidOrder->execute([$customerId, $userId]);
$paidOrderId = (int) $db->lastInsertId();
$line->execute([$paidOrderId, $productId, 1, $price]);
$db->prepare("UPDATE orders SET status = 'paid' WHERE id = ?")->execute([$paidOrderId]);
$paidStock = (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
if ($paidStock !== $initialStock - 1) {
    throw new RuntimeException('Marking an order paid must not reserve stock a second time.');
}

try {
    $db->prepare("UPDATE orders SET status = 'pending' WHERE id = ?")->execute([$paidOrderId]);
    throw new RuntimeException('A paid order must not return to pending.');
} catch (PDOException) {
    // The database trigger rejects reopening a paid order.
}
$db->prepare("UPDATE orders SET status = 'cancelled' WHERE id = ?")->execute([$paidOrderId]);
$paidCancellationStock = (int) $db->query("SELECT stock FROM products WHERE id = $productId")->fetchColumn();
if ($paidCancellationStock !== $initialStock) {
    throw new RuntimeException('Cancelling a paid order must restore its stock once.');
}

$foreignKeyErrors = $db->query('PRAGMA foreign_key_check')->fetchAll();
if ($foreignKeyErrors !== []) {
    throw new RuntimeException('The schema has foreign key violations.');
}

echo "Order stock rules: OK\n";
