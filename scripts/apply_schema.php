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

$db->exec($schema);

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
