<?php

/**
 * Crée la base SQLite depuis database/schema.sql et database/seed.sql.
 * Usage : composer db:init   (ou : php scripts/init_db.php)
 *
 * Attention : supprime la base existante.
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

if ((string) $config->get('database.driver') !== 'sqlite') {
    fwrite(STDERR, "Ce script prévoit SQLite (database.driver = sqlite).\n");
    exit(1);
}

$path = (string) $config->get('database.file_path');
if (is_file($path)) {
    unlink($path);
}

$db = DatabaseFactory::create($config);
$db->exec('PRAGMA foreign_keys = ON');
$db->exec((string) file_get_contents($root . '/database/schema.sql'));
$db->exec((string) file_get_contents($root . '/database/seed.sql'));

// Comptes de démonstration (mot de passe : demo1234), déjà actifs.
$accounts = [
    ['Administrateur', 'admin@techstock.test', 'admin'],
    ['Gestionnaire', 'manager@techstock.test', 'manager'],
    ['Employé', 'user@techstock.test', 'user'],
];
foreach ($accounts as [$name, $email, $role]) {
    if ($db->fetchRow('SELECT id FROM users WHERE email = ?', [$email]) !== null) {
        continue;
    }

    $db->insert('users', [
        'name' => $name,
        'email' => $email,
        'password_hash' => password_hash('demo1234', PASSWORD_DEFAULT),
        'role' => $role,
        'is_active' => 1,
        'email_verified_at' => gmdate('Y-m-d H:i:s'),
    ]);
}

$demoUser = $db->fetchRow('SELECT id FROM users WHERE email = ? AND role = ?', [
    'user@techstock.test',
    'user',
]);
if ($demoUser !== null
    && $db->fetchRow('SELECT id FROM customers WHERE user_id = ?', [(int) $demoUser['id']]) === null) {
    $demoPhone = '0340000005';
    if ($db->fetchRow('SELECT id FROM customers WHERE phone = ?', [$demoPhone]) !== null) {
        throw new RuntimeException('Le téléphone réservé au client de démonstration est déjà utilisé.');
    }

    $db->runQuery(
        'INSERT INTO customers (user_id, name, phone, address) VALUES (?, ?, ?, ?)',
        [(int) $demoUser['id'], 'Utilisateur démo', $demoPhone, 'Antananarivo']
    );
}

echo "Base créée : $path\n";
