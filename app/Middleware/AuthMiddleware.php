<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;

class AuthMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, SimplePdo $db, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): bool
    {
        $userId = filter_var($this->session->get('user_id'), FILTER_VALIDATE_INT);
        $sessionRole = $this->session->get('role');
        $sessionVersion = filter_var($this->session->get('token_version'), FILTER_VALIDATE_INT);
        $sessionCustomerId = $this->session->get('customer_id');

        if ($userId === false || $userId < 1 || !is_string($sessionRole) || $sessionVersion === false) {
            return $this->rejectSession();
        }
        if ($sessionCustomerId !== null
            && filter_var($sessionCustomerId, FILTER_VALIDATE_INT) === false) {
            return $this->rejectSession();
        }

        $user = $this->db->fetchRow(
            'SELECT u.role, u.is_active, u.token_version, u.email_verified_at, c.id AS customer_id
             FROM users u
             LEFT JOIN customers c ON c.user_id = u.id AND c.deleted_at IS NULL
             WHERE u.id = ?',
            [$userId]
        );
        $customerId = $user !== null && $user['customer_id'] !== null
            ? (int) $user['customer_id']
            : null;
        $sessionCustomerId = $sessionCustomerId === null ? null : (int) $sessionCustomerId;

        if (
            $user === null
            || (int) $user['is_active'] !== 1
            || !hash_equals((string) $user['role'], $sessionRole)
            || (int) $user['token_version'] !== $sessionVersion
            || $customerId !== $sessionCustomerId
        ) {
            return $this->rejectSession();
        }

        $this->session->set('email_verified', $user['email_verified_at'] !== null);
        return true;
    }

    private function rejectSession(): bool
    {
        $this->session->clear();
        $this->session->regenerate(true);
        $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        $this->app->redirect($this->config->baseUrl() . 'login');

        return false;
    }
}
