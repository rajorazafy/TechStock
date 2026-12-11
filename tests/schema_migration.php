<?php

declare(strict_types=1);

use App\Utils\DatabaseFactory;
use App\Utils\Config;

require __DIR__ . '/../vendor/autoload.php';

function migrationExpect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$path = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'techstock-migration-' . bin2hex(random_bytes(8)) . '.sqlite';
$legacy = new PDO('sqlite:' . $path);
$legacy->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$legacy->exec(
    "CREATE TABLE users (
        id INTEGER PRIMARY KEY,
        name TEXT NOT NULL,
        email TEXT NOT NULL UNIQUE,
        password_hash TEXT NOT NULL,
        role TEXT NOT NULL,
        is_active INTEGER NOT NULL,
        token_version INTEGER NOT NULL DEFAULT 0,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );
    INSERT INTO users (name, email, password_hash, role, is_active)
    VALUES ('Existing User', 'existing@example.test', 'hash', 'user', 1);
    CREATE TABLE password_resets (
        id INTEGER PRIMARY KEY,
        user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
        token_hash TEXT NOT NULL UNIQUE,
        expires_at TEXT NOT NULL,
        used_at TEXT
    );
    CREATE TABLE audit_log (
        id INTEGER PRIMARY KEY,
        user_id INTEGER REFERENCES users(id) ON DELETE RESTRICT,
        action TEXT NOT NULL,
        entity TEXT NOT NULL,
        entity_id INTEGER,
        created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
    );"
);
unset($legacy);

$environment = array_merge($_ENV, [
    'DB_DRIVER' => 'sqlite',
    'DB_SQLITE_PATH' => $path,
]);
$descriptors = [
    0 => ['pipe', 'r'],
    1 => ['pipe', 'w'],
    2 => ['pipe', 'w'],
];
$process = proc_open(
    [PHP_BINARY, __DIR__ . '/../scripts/apply_schema.php'],
    $descriptors,
    $pipes,
    dirname(__DIR__),
    $environment
);
if (!is_resource($process)) {
    unlink($path);
    throw new RuntimeException('Could not launch the schema migration.');
}
fclose($pipes[0]);
$stdout = stream_get_contents($pipes[1]);
$stderr = stream_get_contents($pipes[2]);
fclose($pipes[1]);
fclose($pipes[2]);
$exitCode = proc_close($process);
if ($exitCode !== 0) {
    unlink($path);
    throw new RuntimeException("Schema migration failed: {$stdout}\n{$stderr}");
}

try {
    $config = new Config([
        'database' => ['driver' => 'sqlite', 'file_path' => $path],
    ]);
    $db = DatabaseFactory::create($config);
    $userColumns = array_column($db->fetchAll('PRAGMA table_info(users)'), 'name');
    migrationExpect(in_array('email_verified_at', $userColumns, true), 'Migration should add email_verified_at.');
    migrationExpect(in_array('pending_email', $userColumns, true), 'Migration should add pending_email.');
    $resetColumns = array_column($db->fetchAll('PRAGMA table_info(password_resets)'), 'name');
    migrationExpect(in_array('created_at', $resetColumns, true), 'Migration should add reset creation time.');
    $auditColumns = array_column($db->fetchAll('PRAGMA table_info(audit_log)'), 'name');
    migrationExpect(in_array('details', $auditColumns, true), 'Migration should add audit details.');
    migrationExpect(
        $db->fetchRow('SELECT email_verified_at FROM users WHERE email = ?', ['existing@example.test'])['email_verified_at'] === null,
        'Existing real accounts must not be marked verified by migration.'
    );
    migrationExpect(
        $db->fetchRow("SELECT name FROM sqlite_master WHERE type = 'table' AND name = 'email_verification_tokens'") !== null,
        'Migration should create the verification-token table.'
    );
    migrationExpect($db->fetchAll('PRAGMA foreign_key_check') === [], 'Migration must preserve valid foreign keys.');
    echo "Schema migration: OK\n";
} finally {
    unset($db);
    unlink($path);
}
