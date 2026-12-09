<?php

declare(strict_types=1);

use App\Model\AuditLog;
use App\Model\Customer;
use App\Utils\Config;
use App\Utils\DatabaseFactory;
use App\Utils\Env;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

require __DIR__ . '/../vendor/autoload.php';

if ($argc !== 4) {
    fwrite(STDERR, "Usage: php scripts/link_customer_account.php <admin-id> <customer-id> <user-id>\n");
    exit(2);
}

$ids = [];
foreach (array_slice($argv, 1) as $argument) {
    $id = filter_var($argument, FILTER_VALIDATE_INT);
    if ($id === false || $id < 1) {
        fwrite(STDERR, "Les identifiants doivent être des entiers positifs.\n");
        exit(2);
    }
    $ids[] = $id;
}
[$adminId, $customerId, $userId] = $ids;

$root = dirname(__DIR__);
Env::load($root . '/.env');
$configFile = $root . '/app/config/config.php';
if (!is_file($configFile)) {
    copy($root . '/app/config/config_sample.php', $configFile);
}
$config = new Config(Config::mergeEnv(require $configFile, $_ENV));
$db = DatabaseFactory::create($config);
$db->exec('PRAGMA foreign_keys = ON');

$admin = $db->fetchRow(
    'SELECT id FROM users WHERE id = ? AND role = ? AND is_active = 1',
    [$adminId, 'admin']
);
$customer = $db->fetchRow(
    'SELECT id, name, phone FROM customers WHERE id = ? AND user_id IS NULL AND deleted_at IS NULL',
    [$customerId]
);
$user = $db->fetchRow(
    'SELECT id, name, email FROM users WHERE id = ? AND role = ?',
    [$userId, 'user']
);
$existingLink = $db->fetchRow('SELECT id FROM customers WHERE user_id = ?', [$userId]);

if ($admin === null || $customer === null || $user === null || $existingLink !== null) {
    throw new \RuntimeException(
        'Association refusée : vérifiez le compte admin, la fiche active et non liée, et le compte user sans fiche.'
    );
}

$confirmation = 'LINK ' . $customerId . ' ' . $userId;
fwrite(STDOUT, 'Fiche client #' . $customerId . ': ' . $customer['name'] . ' / ' . $customer['phone'] . PHP_EOL);
fwrite(STDOUT, 'Compte user #' . $userId . ': ' . $user['name'] . ' / ' . $user['email'] . PHP_EOL);
fwrite(STDOUT, 'Pour confirmer cette association, tapez exactement "' . $confirmation . '": ');
$answer = fgets(STDIN);
if ($answer === false || trim($answer) !== $confirmation) {
    fwrite(STDERR, "Association annulée.\n");
    exit(1);
}

$db->beginTransaction();
try {
    if ($db->fetchRow(
        'SELECT id FROM users WHERE id = ? AND role = ? AND is_active = 1',
        [$adminId, 'admin']
    ) === null) {
        throw new \RuntimeException('Le compte administrateur n’est plus valide.');
    }
    if ($db->fetchRow('SELECT id FROM users WHERE id = ? AND role = ?', [$userId, 'user']) === null) {
        throw new \RuntimeException('Le compte client n’est plus valide.');
    }

    $customerModel = new Customer($db);
    $customerModel->linkToUser($customerId, $userId);
    (new AuditLog($db))->record($adminId, 'customer.linked', 'customer', $customerId);
    $db->commit();
} catch (\Throwable $exception) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    throw $exception;
}

fwrite(STDOUT, "Association effectuée et journalisée.\n");
