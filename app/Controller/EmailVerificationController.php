<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Model\EmailVerificationService;
use App\Utils\Config;
use App\Utils\EmailActionRateLimiter;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;
use Throwable;

final class EmailVerificationController
{
    private const GENERIC_NOTICE = 'Si une vérification est nécessaire pour cette adresse, un courriel vient d’être envoyé.';

    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /** @var Session */
    private $session;

    /** @var EmailVerificationService */
    private $emailVerifications;

    /** @var EmailActionRateLimiter */
    private $rateLimiter;

    /** @var AuditLog */
    private $auditLog;

    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        Session $session,
        EmailVerificationService $emailVerifications,
        EmailActionRateLimiter $rateLimiter,
        AuditLog $auditLog
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
        $this->emailVerifications = $emailVerifications;
        $this->rateLimiter = $rateLimiter;
        $this->auditLog = $auditLog;
    }

    public function verify(string $token): void
    {
        $this->setSensitiveHeaders();
        $result = $this->emailVerifications->confirm($token);
        if ($result['status'] === 'verified') {
            $currentUserId = filter_var($this->session->get('user_id'), FILTER_VALIDATE_INT);
            if ($currentUserId === $result['user_id']) {
                $this->session->set('email_verified', true);
                if ($result['email_changed']) {
                    $this->session->set('token_version', $result['token_version']);
                    $this->session->regenerate(true);
                    $this->session->set('csrf_token', bin2hex(random_bytes(32)));
                }
            }
        } else {
            $this->app->response()->status($result['status'] === 'conflict' ? 409 : 400);
        }

        $this->app->render('auth/email_verification', [
            'status' => $result['status'],
            'isActive' => $result['is_active'] ?? false,
        ], 'body');
        $this->app->render('layout', ['title' => 'Vérification de l’adresse e-mail']);
    }

    public function resend(): void
    {
        $userId = filter_var($this->session->get('user_id'), FILTER_VALIDATE_INT);
        $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        if ($userId !== false && $userId > 0) {
            $user = $this->db->fetchRow(
                'SELECT email, email_verified_at, pending_email, role, is_active, token_version
                 FROM users WHERE id = ?',
                [$userId]
            );
            if ($user !== null
                && (string) $user['role'] === 'user'
                && (int) $user['is_active'] === 1
                && (int) $user['token_version'] === (int) $this->session->get('token_version')) {
                $pendingEmail = $user['pending_email'];
                $purpose = $pendingEmail !== null ? 'change' : 'verify';
                $email = $pendingEmail !== null ? (string) $pendingEmail : (string) $user['email'];
                $isNeeded = $pendingEmail !== null || $user['email_verified_at'] === null;
                if ($isNeeded && $this->rateLimiter->allow('email_verification', [
                    'user:' . $userId,
                    'email:' . $email,
                    'ip:' . $ipAddress,
                ])) {
                    $this->createAndSend((int) $userId, $email, $purpose, (int) $userId);
                }
            }
            $this->flashAndRedirect('success', self::GENERIC_NOTICE, 'account');
            return;
        }

        $email = strtolower(trim($this->postValue('email')));
        $limitedEmail = substr($email, 0, 254);
        if ($this->rateLimiter->allow('email_verification', [
            'email:' . $limitedEmail,
            'ip:' . $ipAddress,
        ]) && strlen($email) <= 254 && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->db->fetchRow(
                'SELECT id FROM users WHERE email = ? AND email_verified_at IS NULL',
                [$email]
            );
            if ($user !== null) {
                $this->createAndSend((int) $user['id'], $email, 'verify', null);
            }
        }
        $this->session->set('auth_notice', self::GENERIC_NOTICE);
        $this->app->redirect($this->config->baseUrl() . 'login');
    }

    public function requestChange(): void
    {
        $userId = filter_var($this->session->get('user_id'), FILTER_VALIDATE_INT);
        if ($userId === false || $userId < 1) {
            $this->app->redirect($this->config->baseUrl() . 'login');
            return;
        }

        if (!$this->rateLimiter->allow('email_change', [
            'user:' . $userId,
            'ip:' . (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown'),
        ])) {
            $this->flashAndRedirect('error', 'Trop de demandes. Réessayez plus tard.', 'account');
            return;
        }

        $email = strtolower(trim($this->postValue('email')));
        $password = $this->postValue('current_password');
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->flashAndRedirect('error', 'Saisissez une adresse e-mail valide.', 'account');
            return;
        }

        $user = $this->db->fetchRow(
            'SELECT email, password_hash, pending_email FROM users WHERE id = ?',
            [$userId]
        );
        if ($user === null) {
            $this->app->notFound();
            return;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            $this->flashAndRedirect('error', 'Le mot de passe actuel est incorrect.', 'account');
            return;
        }
        if ($email === strtolower((string) $user['email'])) {
            $this->flashAndRedirect('error', 'Cette adresse est déjà votre adresse actuelle.', 'account');
            return;
        }
        if ($this->db->fetchRow(
            'SELECT id FROM users WHERE id <> ? AND (email = ? OR pending_email = ?)',
            [$userId, $email, $email]
        ) !== null) {
            $this->flashAndRedirect('error', 'Cette adresse est déjà utilisée ou en attente de confirmation.', 'account');
            return;
        }
        $this->db->beginTransaction();
        try {
            $this->db->runQuery('UPDATE users SET pending_email = ? WHERE id = ?', [$email, $userId]);
            $token = $this->emailVerifications->createToken($userId, $email, 'change');
            $this->auditLog->record($userId, 'account.email_change_requested', 'user', $userId);
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: users.pending_email') !== false) {
                $this->flashAndRedirect('error', 'Cette adresse est déjà en attente de confirmation.', 'account');
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->emailVerifications->deliver($email, 'change', $token);
        $this->flashAndRedirect(
            'success',
            'Un lien de confirmation a été envoyé. Votre adresse actuelle reste active jusqu’à confirmation.',
            'account'
        );
    }

    private function createAndSend(int $userId, string $email, string $purpose, ?int $actorId): void
    {
        $this->db->beginTransaction();
        try {
            $token = $this->emailVerifications->createToken($userId, $email, $purpose);
            $this->auditLog->record($actorId, 'user.email_verification_requested', 'user', $userId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }
        $this->emailVerifications->deliver($email, $purpose, $token);
    }

    private function setSensitiveHeaders(): void
    {
        $this->app->response()->header('Cache-Control', 'no-store');
        $this->app->response()->header('Referrer-Policy', 'no-referrer');
    }

    private function postValue(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function flashAndRedirect(string $type, string $message, string $path): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
