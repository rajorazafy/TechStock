<?php

/**
 * Applique les ajouts idempotents de database/schema.sql sans supprimer la base.
 * Usage : composer db:schema
 */

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;

$root = dirname(__DIR__);
Env::load($root . '/.env');

$configFile = $root . '/app/config/config.php';
if (!is_file($configFile)) {
    copy($root . '/app/config/config_sample.php', $configFile);
}

$config = new Config(Config::mergeEnv(require $configFile, $_ENV));
if (strtolower((string) $config->get('database.driver')) !== 'sqlite') {
    fwrite(STDERR, "Ce script prévoit SQLite (database.driver = sqlite).\n");
    exit(1);
}

$path = (string) $config->get('database.file_path');
if ($path === '' || !is_file($path)) {
    fwrite(STDERR, "Base SQLite introuvable. Lancer composer db:init avant composer db:schema.\n");
    exit(1);
}

$schema = file_get_contents($root . '/database/schema.sql');
if ($schema === false) {
    throw new \RuntimeException('Impossible de lire database/schema.sql.');
}

$db = DatabaseFactory::create($config);
$db->exec('PRAGMA foreign_keys = ON');

$orderTable = $db->fetchRow(
    "SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'orders'"
);
if ($orderTable !== null
    && strpos((string) $orderTable['sql'], "'pending'") === false) {
    $db->exec('PRAGMA foreign_keys = OFF');
    $db->beginTransaction();
    try {
        foreach ([
            'order_new',
            'order_customer_owner_insert',
            'order_customer_owner_update',
            'customer_soft_delete',
            'line_check',
            'line_no_update',
            'line_delete_check',
            'order_status',
            'order_validate_stock',
            'order_cancel_stock',
            'order_no_delete',
        ] as $trigger) {
            $db->exec('DROP TRIGGER IF EXISTS ' . $trigger);
        }

        $db->exec(
            "CREATE TABLE orders_new (
                id INTEGER PRIMARY KEY,
                customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
                user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE RESTRICT,
                status TEXT NOT NULL DEFAULT 'pending'
                    CHECK (status IN ('pending','paid','cancelled')),
                created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
            )"
        );
        $db->exec(
            "INSERT INTO orders_new (id, customer_id, user_id, status, created_at)
             SELECT id, customer_id, user_id,
                    CASE status
                        WHEN 'draft' THEN 'pending'
                        WHEN 'validated' THEN 'paid'
                        WHEN 'delivered' THEN 'paid'
                        ELSE 'cancelled'
                    END,
                    created_at
             FROM orders"
        );
        $db->exec(
            "UPDATE products
             SET stock = stock - (
                 SELECT COALESCE(SUM(ol.quantity), 0)
                 FROM order_lines ol
                 JOIN orders old_order ON old_order.id = ol.order_id
                 WHERE old_order.status = 'draft' AND ol.product_id = products.id
             )
             WHERE id IN (
                 SELECT ol.product_id
                 FROM order_lines ol
                 JOIN orders old_order ON old_order.id = ol.order_id
                 WHERE old_order.status = 'draft'
             )"
        );
        $db->exec('DROP TABLE orders');
        $db->exec('ALTER TABLE orders_new RENAME TO orders');
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        throw $exception;
    } finally {
        $db->exec('PRAGMA foreign_keys = ON');
    }
}

$existingCustomerTable = $db->fetchRow(
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'customers'"
);
if ($existingCustomerTable !== null) {
    $customerColumns = $db->fetchAll('PRAGMA table_info(customers)');
    $customerColumnNames = array_column($customerColumns, 'name');
    if (!in_array('user_id', $customerColumnNames, true)) {
        $db->exec('ALTER TABLE customers ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE SET NULL');
    }
}

$existingUserTable = $db->fetchRow(
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'users'"
);
if ($existingUserTable !== null) {
    $userColumns = $db->fetchAll('PRAGMA table_info(users)');
    $userColumnNames = array_column($userColumns, 'name');
    if (!in_array('email_verified_at', $userColumnNames, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN email_verified_at TEXT');
    }
    if (!in_array('pending_email', $userColumnNames, true)) {
        $db->exec('ALTER TABLE users ADD COLUMN pending_email TEXT COLLATE NOCASE');
    }
    $db->exec(
        'CREATE UNIQUE INDEX IF NOT EXISTS ux_users_pending_email
         ON users(pending_email) WHERE pending_email IS NOT NULL'
    );
}

$existingResetTable = $db->fetchRow(
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'password_resets'"
);
if ($existingResetTable !== null) {
    $resetColumns = $db->fetchAll('PRAGMA table_info(password_resets)');
    if (!in_array('created_at', array_column($resetColumns, 'name'), true)) {
        $db->exec('ALTER TABLE password_resets ADD COLUMN created_at TEXT');
        $db->exec('UPDATE password_resets SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL');
    }
}

$existingAuditTable = $db->fetchRow(
    "SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'audit_log'"
);
if ($existingAuditTable !== null) {
    $auditColumns = $db->fetchAll('PRAGMA table_info(audit_log)');
    if (!in_array('details', array_column($auditColumns, 'name'), true)) {
        $db->exec("ALTER TABLE audit_log ADD COLUMN details TEXT NOT NULL DEFAULT '{}'");
    }
}

$db->exec($schema);
$db->exec(
    "UPDATE users SET email_verified_at = CURRENT_TIMESTAMP
     WHERE email IN ('admin@techstock.test', 'manager@techstock.test', 'user@techstock.test')
       AND email_verified_at IS NULL"
);

$productColumns = $db->fetchAll('PRAGMA table_info(products)');
$columnNames = array_column($productColumns, 'name');
if (!in_array('description', $columnNames, true)) {
    $db->exec('ALTER TABLE products ADD COLUMN description TEXT');
}
if (!in_array('created_at', $columnNames, true)) {
    $db->exec('ALTER TABLE products ADD COLUMN created_at TEXT');
}
$db->exec('UPDATE products SET created_at = CURRENT_TIMESTAMP WHERE created_at IS NULL');

$customerColumns = $db->fetchAll('PRAGMA table_info(customers)');
$customerColumnNames = array_column($customerColumns, 'name');
if (!in_array('user_id', $customerColumnNames, true)) {
    $db->exec('ALTER TABLE customers ADD COLUMN user_id INTEGER REFERENCES users(id) ON DELETE SET NULL');
}
$db->exec(
    'CREATE UNIQUE INDEX IF NOT EXISTS ux_customers_user_id
     ON customers(user_id) WHERE user_id IS NOT NULL'
);

echo "Schéma appliqué sans supprimer la base : $path\n";
