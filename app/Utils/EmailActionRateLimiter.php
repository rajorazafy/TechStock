<?php

declare(strict_types=1);

namespace App\Utils;

use flight\database\SimplePdo;
use InvalidArgumentException;

final class EmailActionRateLimiter
{
    private const MAX_ATTEMPTS = 3;
    private const WINDOW_SECONDS = 3600;

    /** @var SimplePdo */
    private $db;

    public function __construct(SimplePdo $db)
    {
        $this->db = $db;
    }

    /**
     * Count an action against each hashed identifier; raw addresses and IPs are not stored.
     *
     * @param array<int,string> $identifiers
     */
    public function allow(string $action, array $identifiers): bool
    {
        if (!preg_match('/\A[a-z_]{1,40}\z/', $action) || $identifiers === []) {
            throw new InvalidArgumentException('Limite d’action invalide.');
        }

        $now = time();
        $expiredAt = $now - self::WINDOW_SECONDS;
        $this->db->runQuery('DELETE FROM auth_action_limits WHERE window_started_at < ?', [$expiredAt]);

        $allowed = true;
        foreach (array_unique($identifiers) as $identifier) {
            if ($identifier === '') {
                throw new InvalidArgumentException('Identifiant de limite vide.');
            }
            $identifierHash = hash('sha256', $action . "\0" . strtolower(trim($identifier)));
            $this->db->runQuery(
                'INSERT INTO auth_action_limits
                    (action, identifier_hash, attempt_count, window_started_at)
                 VALUES (?, ?, 1, ?)
                 ON CONFLICT(action, identifier_hash) DO UPDATE SET
                    attempt_count = CASE
                        WHEN auth_action_limits.window_started_at <= ? THEN 1
                        WHEN auth_action_limits.attempt_count <= ? THEN auth_action_limits.attempt_count + 1
                        ELSE auth_action_limits.attempt_count
                    END,
                    window_started_at = CASE
                        WHEN auth_action_limits.window_started_at <= ? THEN excluded.window_started_at
                        ELSE auth_action_limits.window_started_at
                    END',
                [$action, $identifierHash, $now, $expiredAt, self::MAX_ATTEMPTS, $expiredAt]
            );
            $row = $this->db->fetchRow(
                'SELECT attempt_count FROM auth_action_limits WHERE action = ? AND identifier_hash = ?',
                [$action, $identifierHash]
            );
            if ($row === null || (int) $row['attempt_count'] > self::MAX_ATTEMPTS) {
                $allowed = false;
            }
        }

        return $allowed;
    }
}
