<?php

declare(strict_types=1);

namespace App\Model;

use App\Utils\Config;
use App\Utils\EmailSender;
use flight\database\SimplePdo;
use PDOException;
use RuntimeException;
use Throwable;

final class EmailVerificationService
{
    private const TOKEN_LIFETIME = 86400;

    /** @var SimplePdo */
    private $db;

    /** @var Config */
    private $config;

    /** @var EmailSender */
    private $emailSender;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(SimplePdo $db, Config $config, EmailSender $emailSender, AuditLog $auditLog)
    {
        $this->db = $db;
        $this->config = $config;
        $this->emailSender = $emailSender;
        $this->auditLog = $auditLog;
    }

    /** Caller owns the transaction when creating the token. */
    public function createToken(int $userId, string $email, string $purpose): string
    {
        if ($userId < 1 || !in_array($purpose, ['verify', 'change'], true)
            || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new RuntimeException('Demande de vérification invalide.');
        }

        $token = bin2hex(random_bytes(32));
        $this->db->runQuery(
            'UPDATE email_verification_tokens
             SET used_at = CURRENT_TIMESTAMP
             WHERE user_id = ? AND purpose = ? AND used_at IS NULL',
            [$userId, $purpose]
        );
        $this->db->runQuery(
            'INSERT INTO email_verification_tokens (user_id, purpose, email, token_hash, expires_at)
             VALUES (?, ?, ?, ?, ?)',
            [
                $userId,
                $purpose,
                strtolower(trim($email)),
                hash('sha256', $token),
                gmdate('Y-m-d H:i:s', time() + self::TOKEN_LIFETIME),
            ]
        );

        return $token;
    }

    public function deliver(string $email, string $purpose, string $token): void
    {
        if (!in_array($purpose, ['verify', 'change'], true)
            || !preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            throw new RuntimeException('Lien de vérification invalide.');
        }

        $url = $this->absoluteUrl('verify-email/' . rawurlencode($token));
        $subject = $purpose === 'change'
            ? 'Confirmer la nouvelle adresse TechStock'
            : 'Vérifier votre adresse TechStock';
        $body = "Pour confirmer votre adresse, ouvrez ce lien dans les prochaines 24 heures :\n{$url}\n";
        $this->emailSender->send($email, $subject, $body);
    }

    /**
     * @return array{status:string,user_id?:int,email_changed?:bool,token_version?:int,is_active?:bool}
     */
    public function confirm(string $token): array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/D', $token)) {
            return ['status' => 'invalid'];
        }

        $tokenHash = hash('sha256', $token);
        $this->db->beginTransaction();
        try {
            $verification = $this->db->fetchRow(
                'SELECT id, user_id, purpose, email
                 FROM email_verification_tokens
                 WHERE token_hash = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP',
                [$tokenHash]
            );
            if ($verification === null) {
                $this->db->rollBack();
                return ['status' => 'invalid'];
            }

            $userId = (int) $verification['user_id'];
            $purpose = (string) $verification['purpose'];
            $email = (string) $verification['email'];
            if ($purpose === 'verify') {
                $user = $this->db->fetchRow(
                    'SELECT is_active FROM users WHERE id = ? AND email = ? AND email_verified_at IS NULL',
                    [$userId, $email]
                );
                if ($user === null) {
                    $this->db->rollBack();
                    return ['status' => 'invalid'];
                }
                $this->db->runQuery(
                    'UPDATE users SET email_verified_at = CURRENT_TIMESTAMP WHERE id = ?',
                    [$userId]
                );
            } else {
                $user = $this->db->fetchRow(
                    'SELECT is_active, token_version FROM users
                     WHERE id = ? AND pending_email = ?',
                    [$userId, $email]
                );
                if ($user === null) {
                    $this->db->rollBack();
                    return ['status' => 'invalid'];
                }
                if ($this->db->fetchRow(
                    'SELECT id FROM users WHERE email = ? AND id <> ?',
                    [$email, $userId]
                ) !== null) {
                    $this->db->runQuery(
                        'UPDATE email_verification_tokens SET used_at = CURRENT_TIMESTAMP WHERE id = ?',
                        [(int) $verification['id']]
                    );
                    $this->db->commit();
                    return ['status' => 'conflict'];
                }
                $this->db->runQuery(
                    'UPDATE users
                     SET email = ?, pending_email = NULL, email_verified_at = CURRENT_TIMESTAMP,
                         token_version = token_version + 1
                     WHERE id = ? AND pending_email = ?',
                    [$email, $userId, $email]
                );
            }

            $this->db->runQuery(
                'UPDATE email_verification_tokens
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND used_at IS NULL',
                [$userId]
            );
            $action = $purpose === 'change' ? 'account.email_changed' : 'user.email_verified';
            $this->auditLog->record($userId, $action, 'user', $userId);
            $updatedUser = $this->db->fetchRow(
                'SELECT token_version, is_active FROM users WHERE id = ?',
                [$userId]
            );
            $this->db->commit();

            return [
                'status' => 'verified',
                'user_id' => $userId,
                'email_changed' => $purpose === 'change',
                'token_version' => (int) $updatedUser['token_version'],
                'is_active' => (int) $updatedUser['is_active'] === 1,
            ];
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: users.email') !== false) {
                return ['status' => 'conflict'];
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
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
