<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\Config;
use App\Utils\EmailActionRateLimiter;
use App\Utils\EmailSender;
use flight\database\SimplePdo;
use RuntimeException;
use Throwable;

final class PasswordResetService
{
    private const TOKEN_LIFETIME = 3600;

    /** @var SimplePdo */
    private $db;

    /** @var Config */
    private $config;

    /** @var EmailSender */
    private $emailSender;

    /** @var EmailActionRateLimiter */
    private $rateLimiter;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(
        SimplePdo $db,
        Config $config,
        EmailSender $emailSender,
        EmailActionRateLimiter $rateLimiter,
        AuditLog $auditLog
    ) {
        $this->db = $db;
        $this->config = $config;
        $this->emailSender = $emailSender;
        $this->rateLimiter = $rateLimiter;
        $this->auditLog = $auditLog;
    }

    public function request(string $email, string $ipAddress): void
    {
        $email = strtolower(trim($email));
        $limitedEmail = substr($email, 0, 254);
        if (!$this->rateLimiter->allow('password_reset', ['email:' . $limitedEmail, 'ip:' . $ipAddress])
            || strlen($email) > 254
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            return;
        }

        $user = $this->db->fetchRow('SELECT id FROM users WHERE email = ?', [$email]);
        if ($user === null) {
            return;
        }

        $userId = (int) $user['id'];
        $token = bin2hex(random_bytes(32));
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'UPDATE password_resets
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND used_at IS NULL',
                [$userId]
            );
            $this->db->runQuery(
                'INSERT INTO password_resets (user_id, token_hash, expires_at)
                 VALUES (?, ?, ?)',
                [$userId, hash('sha256', $token), gmdate('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME)]
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $url = $this->absoluteUrl('reset-password/' . rawurlencode($token));
        $this->emailSender->send(
            $email,
            'Réinitialisation du mot de passe TechStock',
            "Pour choisir un nouveau mot de passe, ouvrez ce lien dans l’heure :\n{$url}\n"
        );
    }

    public function isValid(string $token): bool
    {
        return $this->findValid($token) !== null;
    }

    public function complete(string $token, string $password): bool
    {
        $reset = $this->findValid($token);
        if ($reset === null) {
            return false;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Le hachage du mot de passe a échoué.');
        }

        $this->db->beginTransaction();
        try {
            $reset = $this->findValid($token);
            if ($reset === null) {
                $this->db->rollBack();
                return false;
            }

            $used = $this->db->runQuery(
                'UPDATE password_resets
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP',
                [(int) $reset['id']]
            );
            if ($used->rowCount() !== 1) {
                $this->db->rollBack();
                return false;
            }

            $userId = (int) $reset['user_id'];
            $this->db->runQuery(
                'UPDATE users
                 SET password_hash = ?, token_version = token_version + 1
                 WHERE id = ?',
                [$passwordHash, $userId]
            );
            $this->db->runQuery(
                'UPDATE password_resets
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND used_at IS NULL',
                [$userId]
            );
            $this->auditLog->record($userId, 'user.password_reset', 'user', $userId);
            $this->db->commit();
            return true;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
    }

    private function findValid(string $token)
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            return null;
        }

        return $this->db->fetchRow(
            'SELECT id, user_id
             FROM password_resets
             WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP',
            [hash('sha256', $token)]
        );
    }

    private function absoluteUrl(string $path): string
    {
        $publicUrl = rtrim((string) $this->config->get('app.public_url', ''), '/');
        if ($publicUrl === '' && $this->config->env() === 'development') {
            $publicUrl = 'http://localhost:8000';
        }
        $scheme = strtolower((string) parse_url($publicUrl, PHP_URL_SCHEME));
        if (filter_var($publicUrl, FILTER_VALIDATE_URL) === false
            || !in_array($scheme, ['http', 'https'], true)) {
            throw new RuntimeException('APP_URL doit contenir une URL HTTP ou HTTPS valide.');
        }

        return $publicUrl . $this->config->baseUrl() . ltrim($path, '/');
    }
}
