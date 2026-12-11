<?php

declare(strict_types=1);

use App\Model\AuditLog;
use App\Model\EmailVerificationService;
use App\Model\PasswordResetService;
use App\Utils\Config;
use App\Utils\EmailActionRateLimiter;
use App\Utils\EmailSender;
use flight\database\SimplePdo;

require __DIR__ . '/../vendor/autoload.php';

function expect(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$outbox = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'techstock-mail-' . bin2hex(random_bytes(8));
$db = new SimplePdo('sqlite::memory:');
$db->exec('PRAGMA foreign_keys = ON');
$db->exec((string) file_get_contents(__DIR__ . '/../database/schema.sql'));
$db->runQuery(
    "INSERT INTO users (name, email, password_hash, role, is_active)
     VALUES (?, ?, ?, 'user', 1)",
    ['Security test', 'security-test@example.test', password_hash('old-password', PASSWORD_DEFAULT)]
);
$userId = (int) $db->lastInsertId();

$config = new Config([
    'app' => [
        'env' => 'development',
        'debug' => true,
        'base_url' => '/',
        'public_url' => 'http://localhost:8000',
    ],
]);
$auditLog = new AuditLog($db);
$limiter = new EmailActionRateLimiter($db);
$emailSender = new EmailSender($config, $outbox);
$passwordResets = new PasswordResetService($db, $config, $emailSender, $limiter, $auditLog);
$emailVerifications = new EmailVerificationService($db, $config, $emailSender, $auditLog);

try {
    $passwordResets->request('security-test@example.test', '198.51.100.1');
    $messages = glob($outbox . DIRECTORY_SEPARATOR . '*.eml') ?: [];
    expect(count($messages) === 1, 'A reset request should write one local simulated email.');
    $message = (string) file_get_contents($messages[0]);
    expect(preg_match('~/reset-password/([a-f0-9]{64})~', $message, $matches) === 1, 'Reset link must contain a random token.');
    $resetToken = $matches[1];
    $storedReset = $db->fetchRow(
        'SELECT token_hash, expires_at, created_at FROM password_resets WHERE user_id = ?',
        [$userId]
    );
    expect($storedReset !== null, 'Reset token should be stored.');
    expect(hash_equals((string) $storedReset['token_hash'], hash('sha256', $resetToken)), 'Only the reset-token hash should be stored.');
    expect((string) $storedReset['token_hash'] !== $resetToken, 'The reset token must not be stored in plain text.');
    expect($storedReset['created_at'] !== null, 'Reset requests should retain their creation time.');
    expect($passwordResets->isValid($resetToken), 'A newly issued reset token should be valid.');

    $passwordResets->request('unknown@example.test', '198.51.100.2');
    expect(count(glob($outbox . DIRECTORY_SEPARATOR . '*.eml') ?: []) === 1, 'Unknown addresses should not receive a reset email.');
    expect($passwordResets->complete($resetToken, 'replacement-password'), 'A valid reset token should change the password.');
    expect(!$passwordResets->complete($resetToken, 'another-password'), 'A reset token must be single-use.');
    $updatedUser = $db->fetchRow('SELECT password_hash, token_version FROM users WHERE id = ?', [$userId]);
    expect(password_verify('replacement-password', (string) $updatedUser['password_hash']), 'New password should be hashed and usable.');
    expect((int) $updatedUser['token_version'] === 1, 'Reset should invalidate existing sessions.');

    for ($attempt = 0; $attempt < 3; $attempt++) {
        $passwordResets->request('security-test@example.test', '198.51.100.1');
    }
    $resetCount = $db->fetchRow('SELECT COUNT(*) AS total FROM password_resets')['total'];
    expect((int) $resetCount === 3, 'Reset requests should be capped at three per address/IP window.');
    expect(count(glob($outbox . DIRECTORY_SEPARATOR . '*.eml') ?: []) === 3, 'Rate-limited reset requests should not send additional mail.');

    $verificationToken = $emailVerifications->createToken($userId, 'security-test@example.test', 'verify');
    $emailVerifications->deliver('security-test@example.test', 'verify', $verificationToken);
    $verificationRow = $db->fetchRow(
        'SELECT token_hash FROM email_verification_tokens WHERE user_id = ? AND purpose = ?',
        [$userId, 'verify']
    );
    expect(hash_equals((string) $verificationRow['token_hash'], hash('sha256', $verificationToken)), 'Verification tokens should be stored as hashes.');
    $verification = $emailVerifications->confirm($verificationToken);
    expect($verification['status'] === 'verified', 'A valid verification token should confirm the address.');
    expect($verification['is_active'] === true, 'Verification result should preserve account activation state.');
    expect($emailVerifications->confirm($verificationToken)['status'] === 'invalid', 'A verification token must be single-use.');
    expect($db->fetchRow('SELECT email_verified_at FROM users WHERE id = ?', [$userId])['email_verified_at'] !== null, 'Successful verification should be timestamped.');

    $expiredToken = $emailVerifications->createToken($userId, 'security-test@example.test', 'verify');
    $db->runQuery(
        "UPDATE email_verification_tokens SET expires_at = '2000-01-01 00:00:00' WHERE token_hash = ?",
        [hash('sha256', $expiredToken)]
    );
    expect($emailVerifications->confirm($expiredToken)['status'] === 'invalid', 'Expired verification tokens should be rejected.');

    $db->runQuery('UPDATE users SET pending_email = ? WHERE id = ?', ['new-address@example.test', $userId]);
    $changeToken = $emailVerifications->createToken($userId, 'new-address@example.test', 'change');
    expect(
        $db->fetchRow('SELECT email FROM users WHERE id = ?', [$userId])['email'] === 'security-test@example.test',
        'The old email should remain active before confirmation.'
    );
    $changed = $emailVerifications->confirm($changeToken);
    expect($changed['status'] === 'verified' && $changed['email_changed'] === true, 'Confirmation should apply a pending email change.');
    $finalUser = $db->fetchRow('SELECT email, pending_email, token_version FROM users WHERE id = ?', [$userId]);
    expect($finalUser['email'] === 'new-address@example.test' && $finalUser['pending_email'] === null, 'Confirmation should replace the email and clear the pending value.');
    expect((int) $finalUser['token_version'] === 2, 'Email change should invalidate existing sessions.');

    $auditLog->record($userId, 'test.role_changed', 'user', $userId, [
        'role_from' => 'user',
        'role_to' => 'manager',
    ]);
    try {
        $auditLog->record($userId, 'test.sensitive', 'user', $userId, ['email' => 'private@example.test']);
        throw new RuntimeException('Sensitive audit fields must be rejected.');
    } catch (InvalidArgumentException $exception) {
        expect($exception->getMessage() === 'Détail d’audit invalide ou sensible.', 'Unexpected audit validation error.');
    }
    $entries = $auditLog->browse([
        'action' => 'test.role_changed',
        'user_id' => $userId,
        'created_from' => '',
        'created_before' => '',
    ], 1, 1);
    expect($entries['total'] === 1 && count($entries['entries']) === 1, 'Audit journal should filter by action and user and paginate.');

    echo "Account security flows: OK\n";
} finally {
    foreach (glob($outbox . DIRECTORY_SEPARATOR . '*.eml') ?: [] as $messagePath) {
        unlink($messagePath);
    }
    if (is_dir($outbox)) {
        rmdir($outbox);
    }
}
