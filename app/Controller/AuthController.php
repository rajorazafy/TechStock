<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\Customer;
use App\Model\AuditLog;
use App\Utils\Config;
use App\Utils\LoginRateLimiter;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use flight\util\Collection;
use PDOException;
use RuntimeException;
use Throwable;

class AuthController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /** @var Customer */
    private $customers;

    /** @var AuditLog */
    private $auditLog;

    /** @var Session */
    private $session;

    /** @var LoginRateLimiter */
    private $loginRateLimiter;

    /**
     * @param Engine<object> $app
     */
    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        Customer $customers,
        AuditLog $auditLog,
        Session $session,
        LoginRateLimiter $loginRateLimiter
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->customers = $customers;
        $this->auditLog = $auditLog;
        $this->session = $session;
        $this->loginRateLimiter = $loginRateLimiter;
    }

    public function showRegister(): void
    {
        $this->render('auth/register', 'Inscription', [
            'errors' => [],
            'values' => ['name' => '', 'email' => ''],
        ]);
    }

    public function register(): void
    {
        $name = trim($this->postValue('name'));
        $email = strtolower(trim($this->postValue('email')));
        $phone = str_replace(' ', '', trim($this->postValue('phone')));
        $password = $this->postValue('password');
        $passwordConfirmation = $this->postValue('password_confirmation');
        $values = ['name' => $name, 'email' => $email, 'phone' => $phone];
        $errors = [];

        if (!preg_match('/\A.{1,100}\z/u', $name)) {
            $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if (!preg_match('/\A\+?[0-9]{7,15}\z/', $phone)) {
            $errors['phone'] = 'Le téléphone doit contenir de 7 à 15 chiffres.';
        }
        if (strlen($password) < 8 || strlen($password) > 4096) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->render('auth/register', 'Inscription', ['errors' => $errors, 'values' => $values]);
            return;
        }

        // Le rôle et l'état sont fixés par le serveur, jamais par le formulaire.
        // Le compte et sa fiche client sont créés ensemble ou pas du tout.
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'INSERT INTO users (name, email, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, ?)',
                [$name, $email, password_hash($password, PASSWORD_DEFAULT), 'user', 0]
            );
            $userId = (int) $this->db->lastInsertId();
            $this->customers->createForUser($userId, $name, $phone);
            $this->auditLog->record($userId, 'user.registered', 'user', $userId);
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if ($exception instanceof PDOException
                && strpos($exception->getMessage(), 'UNIQUE constraint failed: users.email') !== false) {
                $errors = ['email' => 'Cette adresse e-mail est déjà utilisée.'];
            } elseif ($exception instanceof PDOException
                && strpos($exception->getMessage(), 'UNIQUE constraint failed: customers.phone') !== false) {
                $errors = ['phone' => 'Ce téléphone appartient déjà à un autre client.'];
            } else {
                throw $exception;
            }
            $this->render('auth/register', 'Inscription', ['errors' => $errors, 'values' => $values]);
            return;
        }

        $this->session->set(
            'auth_notice',
            'Votre compte a été créé. Un administrateur doit l’activer avant votre première connexion.'
        );
        $this->redirect('login');
    }

    public function showLogin(): void
    {
        $notice = $this->session->get('auth_notice');
        $this->session->delete('auth_notice');
        if ($notice === null && isset($_GET['logout'])) {
            $notice = 'Vous êtes déconnecté.';
        }

        $this->render('auth/login', 'Connexion', [
            'error' => null,
            'notice' => is_string($notice) ? $notice : null,
            'email' => '',
            'next' => $this->safeNext($this->queryValue('next')),
        ]);
    }

    public function showForgotPassword(): void
    {
        $this->render('auth/forgot_password', 'Mot de passe oublié', [
            'notice' => null,
            'email' => '',
            'reset_url' => null,
        ]);
    }

    public function requestPasswordReset(): void
    {
        $email = strtolower(trim($this->postValue('email')));
        $resetUrl = null;
        $developmentOnly = $this->canExposeResetLink();

        if ($developmentOnly && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
            $user = $this->db->fetchRow('SELECT id FROM users WHERE email = ?', [$email]);
            if ($user !== null) {
                $token = bin2hex(random_bytes(32));
                $this->db->beginTransaction();

                try {
                    $this->db->runQuery(
                        'UPDATE password_resets
                         SET used_at = CURRENT_TIMESTAMP
                         WHERE user_id = ? AND used_at IS NULL',
                        [(int) $user['id']]
                    );
                    $this->db->runQuery(
                        'INSERT INTO password_resets (user_id, token_hash, expires_at)
                         VALUES (?, ?, ?)',
                        [
                            (int) $user['id'],
                            hash('sha256', $token),
                            gmdate('Y-m-d H:i:s', time() + 3600),
                        ]
                    );
                    $this->db->commit();
                } catch (PDOException $exception) {
                    if ($this->db->inTransaction()) {
                        $this->db->rollBack();
                    }
                    throw $exception;
                }

                $resetUrl = $this->config->baseUrl()
                    . 'reset-password?token=' . rawurlencode($token);
            }
        }

        $this->setSensitiveResponseHeaders();
        $this->render('auth/forgot_password', 'Mot de passe oublié', [
            'notice' => $developmentOnly
                ? 'Aucun e-mail n’est envoyé. En développement, un lien apparaît ci-dessous si le compte existe.'
                : 'La récupération par e-mail n’est pas configurée pour cet environnement.',
            'email' => '',
            'reset_url' => $resetUrl,
        ]);
    }

    public function showResetPassword(): void
    {
        $token = $this->queryValue('token');
        $isValid = $this->findValidReset($token) !== null;
        $this->setSensitiveResponseHeaders();
        if (!$isValid) {
            $this->app->response()->status(400);
        }

        $this->render('auth/reset_password', 'Réinitialiser le mot de passe', [
            'token' => $isValid ? $token : '',
            'valid' => $isValid,
            'errors' => [],
        ]);
    }

    public function resetPassword(): void
    {
        $token = $this->postValue('token');
        $reset = $this->findValidReset($token);
        if ($reset === null) {
            $this->renderInvalidResetLink();
            return;
        }

        $password = $this->postValue('password');
        $passwordConfirmation = $this->postValue('password_confirmation');
        $errors = [];
        if (strlen($password) < 8 || strlen($password) > 4096) {
            $errors['password'] = 'Le mot de passe doit contenir au moins 8 caractères.';
        }
        if ($password !== $passwordConfirmation) {
            $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
        }

        if ($errors !== []) {
            $this->setSensitiveResponseHeaders();
            $this->render('auth/reset_password', 'Réinitialiser le mot de passe', [
                'token' => $token,
                'valid' => true,
                'errors' => $errors,
            ]);
            return;
        }

        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Le hachage du mot de passe a échoué.');
        }

        $this->db->beginTransaction();
        try {
            $reset = $this->findValidReset($token);
            if ($reset === null) {
                $this->db->rollBack();
                $this->renderInvalidResetLink();
                return;
            }

            $statement = $this->db->runQuery(
                'UPDATE password_resets
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE id = ? AND used_at IS NULL AND expires_at > CURRENT_TIMESTAMP',
                [(int) $reset['id']]
            );
            if ($statement->rowCount() !== 1) {
                $this->db->rollBack();
                $this->renderInvalidResetLink();
                return;
            }

            $this->db->runQuery(
                'UPDATE users
                 SET password_hash = ?, token_version = token_version + 1
                 WHERE id = ?',
                [$passwordHash, (int) $reset['user_id']]
            );
            $this->db->runQuery(
                'UPDATE password_resets
                 SET used_at = CURRENT_TIMESTAMP
                 WHERE user_id = ? AND used_at IS NULL',
                [(int) $reset['user_id']]
            );
            $this->auditLog->record(
                (int) $reset['user_id'],
                'user.password_reset',
                'user',
                (int) $reset['user_id']
            );
            $this->db->commit();
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        $this->session->set('auth_notice', 'Votre mot de passe a été modifié. Vous pouvez vous connecter.');
        $this->redirect('login');
    }

    public function showAdminLogin(): void
    {
        $this->render('auth/admin_login', 'Connexion administrateur', [
            'error' => null,
            'email' => '',
        ]);
    }

    public function login(): void
    {
        $this->attemptLogin(false);
    }

    public function adminLogin(): void
    {
        $this->attemptLogin(true);
    }

    private function attemptLogin(bool $adminOnly): void
    {
        $email = strtolower(trim($this->postValue('email')));
        $password = $this->postValue('password');
        $ipAddress = (string) ($_SERVER['REMOTE_ADDR'] ?? 'unknown');
        $view = $adminOnly ? 'auth/admin_login' : 'auth/login';
        $title = $adminOnly ? 'Connexion administrateur' : 'Connexion';
        $noticeValue = $adminOnly ? null : $this->session->get('auth_notice');
        $notice = is_string($noticeValue) ? $noticeValue : null;
        $next = $adminOnly ? '' : $this->safeNext($this->postValue('next'));
        if (!$adminOnly) {
            $this->session->delete('auth_notice');
        }

        $retryAfter = $this->loginRateLimiter->retryAfter($email, $ipAddress);
        if ($retryAfter > 0) {
            $this->renderRateLimitResponse($view, $title, $email, $retryAfter, $notice, $next);
            return;
        }

        $user = null;
        if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false && $password !== '') {
            $user = $this->db->fetchRow(
                'SELECT id, password_hash, role, is_active, token_version
                 FROM users WHERE email = ?',
                [$email]
            );
        }

        if (
            $user === null
            || !password_verify($password, (string) $user['password_hash'])
            || (int) $user['is_active'] !== 1
            || ($adminOnly && (string) $user['role'] !== 'admin')
        ) {
            $retryAfter = $this->loginRateLimiter->recordFailure($email, $ipAddress);
            if ($retryAfter > 0) {
                $this->renderRateLimitResponse($view, $title, $email, $retryAfter, null, $next);
                return;
            }

            $this->render($view, $title, [
                'error' => 'Identifiants invalides ou compte inactif.',
                'notice' => $notice,
                'email' => $email,
                'next' => $next,
            ]);
            return;
        }

        $this->loginRateLimiter->clear($email, $ipAddress);
        $role = (string) $user['role'];
        $customer = $this->customers->findActiveByUserId((int) $user['id']);
        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('role', $role);
        $this->session->set('customer_id', $customer === null ? null : (int) $customer['id']);
        $this->session->set('token_version', (int) $user['token_version']);
        $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        $this->session->set('flash', [
            'type' => $role === 'user' && $customer === null ? 'error' : 'success',
            'message' => $role === 'user' && $customer === null
                ? 'Votre compte n’est associé à aucune fiche client. Contactez un administrateur.'
                : 'Connexion réussie.',
        ]);

        $destination = $role === 'user' && $next !== ''
            ? $next
            : (in_array($role, ['manager', 'admin'], true) ? 'admin/dashboard' : '');
        $this->redirect($destination);
    }

    public function logout(): void
    {
        $sessionId = $this->session->id();
        $this->session->clear();
        if ($sessionId !== null) {
            $this->session->destroy($sessionId);
        }

        $cookie = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 3600,
            'path' => $cookie['path'],
            'domain' => $cookie['domain'],
            'secure' => $cookie['secure'],
            'httponly' => $cookie['httponly'],
            'samesite' => $cookie['samesite'],
        ]);

        $this->redirect('login?logout=1');
    }

    /**
     * @param array<string,mixed> $data
     */
    private function render(string $view, string $title, array $data): void
    {
        $this->app->render($view, $data, 'body');
        $this->app->render('layout', ['title' => $title]);
    }

    private function postValue(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function queryValue(string $key): string
    {
        $value = $_GET[$key] ?? '';
        return is_string($value) ? $value : '';
    }

    private function findValidReset(string $token): ?Collection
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

    private function canExposeResetLink(): bool
    {
        return $this->config->env() === 'development' && $this->config->isDebug();
    }

    private function setSensitiveResponseHeaders(): void
    {
        $this->app->response()->header('Cache-Control', 'no-store');
        $this->app->response()->header('Referrer-Policy', 'no-referrer');
    }

    private function renderInvalidResetLink(): void
    {
        $this->setSensitiveResponseHeaders();
        $this->app->response()->status(400);
        $this->render('auth/reset_password', 'Réinitialiser le mot de passe', [
            'token' => '',
            'valid' => false,
            'errors' => [],
        ]);
    }

    private function renderRateLimitResponse(
        string $view,
        string $title,
        string $email,
        int $retryAfter,
        ?string $notice,
        string $next = ''
    ): void {
        $this->app->response()->status(429);
        $this->app->response()->header('Retry-After', (string) $retryAfter);
        $this->render($view, $title, [
            'error' => 'Trop de tentatives. Veuillez réessayer plus tard.',
            'notice' => $notice,
            'email' => $email,
            'next' => $next,
        ]);
    }

    private function safeNext(string $path): string
    {
        return preg_match('/\Aproducts\/[1-9][0-9]*\z/D', $path) === 1 ? $path : '';
    }

    private function redirect(string $path): void
    {
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
