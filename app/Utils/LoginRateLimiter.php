<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;

final class LoginRateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 900;

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    public function retryAfter(string $email, string $ipAddress): int
    {
        $key = $this->key($email, $ipAddress);
        $row = $this->db->fetchRow(
            'SELECT failed_attempts, window_started_at, locked_until
             FROM auth_login_attempts WHERE identifier_hash = ?',
            [$key]
        );

        if ($row === null) {
            return 0;
        }

        $now = time();
        if ($now >= (int) $row['window_started_at'] + self::WINDOW_SECONDS) {
            $this->db->runQuery(
                'DELETE FROM auth_login_attempts WHERE identifier_hash = ?',
                [$key]
            );
            return 0;
        }

        $lockedUntil = $row['locked_until'];
        return $lockedUntil !== null && (int) $lockedUntil > $now
            ? (int) $lockedUntil - $now
            : 0;
    }

    public function recordFailure(string $email, string $ipAddress): int
    {
        $key = $this->key($email, $ipAddress);
        $now = time();
        $expiredAt = $now - self::WINDOW_SECONDS;

        $this->db->runQuery(
            'DELETE FROM auth_login_attempts WHERE window_started_at <= ?',
            [$expiredAt]
        );
        $this->db->runQuery(
            'INSERT INTO auth_login_attempts
                (identifier_hash, failed_attempts, window_started_at, locked_until)
             VALUES (?, 1, ?, NULL)
             ON CONFLICT(identifier_hash) DO UPDATE SET
                failed_attempts = CASE
                    WHEN auth_login_attempts.window_started_at <= ? THEN 1
                    ELSE auth_login_attempts.failed_attempts + 1
                END,
                window_started_at = CASE
                    WHEN auth_login_attempts.window_started_at <= ? THEN excluded.window_started_at
                    ELSE auth_login_attempts.window_started_at
                END,
                locked_until = NULL',
            [$key, $now, $expiredAt, $expiredAt]
        );
        $this->db->runQuery(
            'UPDATE auth_login_attempts
             SET locked_until = CASE
                WHEN failed_attempts >= ? THEN window_started_at + ?
                ELSE NULL
             END
             WHERE identifier_hash = ?',
            [self::MAX_ATTEMPTS, self::WINDOW_SECONDS, $key]
        );

        return $this->retryAfter($email, $ipAddress);
    }

    public function clear(string $email, string $ipAddress): void
    {
        $this->db->runQuery(
            'DELETE FROM auth_login_attempts WHERE identifier_hash = ?',
            [$this->key($email, $ipAddress)]
        );
    }

    private function key(string $email, string $ipAddress): string
    {
        return hash('sha256', strtolower(trim($email)) . "\0" . $ipAddress);
    }
}
