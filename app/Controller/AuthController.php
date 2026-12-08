<?php

declare(strict_types=1);

namespace App\Controller;

use App\Utils\Config;
use App\Utils\LoginRateLimiter;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;
use RuntimeException;

class AuthController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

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
        Session $session,
        LoginRateLimiter $loginRateLimiter
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->session = $session;
        $this->loginRateLimiter = $loginRateLimiter;
    }

    public function showRegister(): void
    {
        $this->render('auth/register', 'Inscription', [
            'errors' => [],
            'values' => ['name' => '', 'email' => '', 'phone' => ''],
        ]);
    }

    public function register(): void
    {
        $name = trim($this->postValue('name'));
        $email = strtolower(trim($this->postValue('email')));
        $phone = trim($this->postValue('phone'));
        $password = $this->postValue('password');
        $passwordConfirmation = $this->postValue('password_confirmation');
        $values = ['name' => $name, 'email' => $email, 'phone' => $phone];
        $errors = [];

        if ($name === '') {
            $errors['name'] = 'Le nom complet est obligatoire.';
        }
        if (strlen($email) > 254 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        if ($phone === '' || strlen($phone) > 32) {
            $errors['phone'] = 'Saisissez un numéro de téléphone valide (32 caractères maximum).';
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

        $this->db->beginTransaction();

        try {
            if ($this->db->fetchRow('SELECT id FROM users WHERE email = ?', [$email]) !== null) {
                $this->db->rollBack();
                $this->render('auth/register', 'Inscription', [
                    'errors' => ['email' => 'Cette adresse e-mail est déjà utilisée.'],
                    'values' => $values,
                ]);
                return;
            }

            if ($this->db->fetchRow(
                'SELECT id FROM customers WHERE phone = ? AND deleted_at IS NULL',
                [$phone]
            ) !== null) {
                $this->db->rollBack();
                $this->render('auth/register', 'Inscription', [
                    'errors' => ['phone' => 'Ce numéro de téléphone est déjà associé à un client.'],
                    'values' => $values,
                ]);
                return;
            }

            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($passwordHash === false) {
                throw new RuntimeException('Le hachage du mot de passe a échoué.');
            }

            $this->db->runQuery(
                'INSERT INTO users (name, email, password_hash, role, is_active)
                 VALUES (?, ?, ?, ?, ?)',
                [$name, $email, $passwordHash, 'user', 0]
            );
            $userId = (int) $this->db->lastInsertId();
            $this->db->runQuery(
                'INSERT INTO customers (user_id, name, phone) VALUES (?, ?, ?)',
                [$userId, $name, $phone]
            );
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }

            $duplicateField = $this->duplicateField($exception);
            if ($duplicateField === null) {
                throw $exception;
            }

            $errors = $duplicateField === 'email'
                ? ['email' => 'Cette adresse e-mail est déjà utilisée.']
                : ['phone' => 'Ce numéro de téléphone est déjà associé à un client.'];
            $this->render('auth/register', 'Inscription', ['errors' => $errors, 'values' => $values]);
            return;
        }

        $this->session->set(
            'auth_notice',
            'Votre compte a été créé. Il devra être activé avant votre première connexion.'
        );
        $this->redirect('login');
    }

    public function showLogin(): void
    {
        $notice = $this->session->get('auth_notice');
        $this->session->delete('auth_notice');

        $this->render('auth/login', 'Connexion', [
            'error' => null,
            'notice' => is_string($notice) ? $notice : null,
            'email' => '',
        ]);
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
        if (!$adminOnly) {
            $this->session->delete('auth_notice');
        }

        $retryAfter = $this->loginRateLimiter->retryAfter($email, $ipAddress);
        if ($retryAfter > 0) {
            $this->renderRateLimitResponse($view, $title, $email, $retryAfter, $notice);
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
                $this->renderRateLimitResponse($view, $title, $email, $retryAfter, null);
                return;
            }

            $this->render($view, $title, [
                'error' => 'Identifiants invalides ou compte inactif.',
                'notice' => $notice,
                'email' => $email,
            ]);
            return;
        }

        $this->loginRateLimiter->clear($email, $ipAddress);
        $role = (string) $user['role'];
        $this->session->regenerate(true);
        $this->session->set('user_id', (int) $user['id']);
        $this->session->set('role', $role);
        $this->session->set('token_version', (int) $user['token_version']);
        $this->session->set('csrf_token', bin2hex(random_bytes(32)));

        $destination = in_array($role, ['manager', 'admin'], true) ? 'admin/dashboard' : 'home';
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

        $this->redirect('login');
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

    private function renderRateLimitResponse(
        string $view,
        string $title,
        string $email,
        int $retryAfter,
        ?string $notice
    ): void {
        $this->app->response()->status(429);
        $this->app->response()->header('Retry-After', (string) $retryAfter);
        $this->render($view, $title, [
            'error' => 'Trop de tentatives. Veuillez réessayer plus tard.',
            'notice' => $notice,
            'email' => $email,
        ]);
    }

    private function duplicateField(PDOException $exception): ?string
    {
        $message = (string) ($exception->errorInfo[2] ?? $exception->getMessage());
        if (strpos($message, 'UNIQUE constraint failed: users.email') !== false) {
            return 'email';
        }
        if (strpos($message, 'UNIQUE constraint failed: customers.phone') !== false) {
            return 'phone';
        }

        return null;
    }

    private function redirect(string $path): void
    {
        $this->app->redirect($this->config->baseUrl() . $path);
    }
}
