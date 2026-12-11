<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\AuditLog;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use flight\Session;
use PDOException;
use Throwable;

class AccountController
{
    private $app;

    private $config;

    private $db;

    private $auditLog;

    private $session;

    public function __construct(
        Engine $app,
        Config $config,
        SimplePdo $db,
        AuditLog $auditLog,
        Session $session
    ) {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
        $this->auditLog = $auditLog;
        $this->session = $session;
    }

    public function show(): void
    {
        $account = $this->account();
        if ($account === null) {
            $this->app->notFound();
            return;
        }
        $this->form($account, []);
    }

    public function update(): void
    {
        $account = $this->account();
        if ($account === null) {
            $this->app->notFound();
            return;
        }

        $values = [
            'name' => trim($this->postValue('name')),
            'email' => strtolower(trim($this->postValue('email'))),
            'phone' => str_replace(' ', '', trim($this->postValue('phone'))),
            'address' => trim($this->postValue('address')),
        ];
        $errors = [];
        if (!preg_match('/\A.{1,100}\z/u', $values['name'])) {
            $errors['name'] = 'Le nom est obligatoire (100 caractères maximum).';
        }
        if (!preg_match('/\A\+?[0-9]{7,15}\z/', $values['phone'])) {
            $errors['phone'] = 'Le téléphone doit contenir de 7 à 15 chiffres.';
        }
        if (!preg_match('/\A.{0,200}\z/su', $values['address'])) {
            $errors['address'] = 'L’adresse est limitée à 200 caractères.';
        }
        if (strlen($values['email']) > 254 || filter_var($values['email'], FILTER_VALIDATE_EMAIL) === false) {
            $errors['email'] = 'Saisissez une adresse e-mail valide.';
        }
        $emailChanged = $values['email'] !== strtolower((string) $account['email']);
        if ($emailChanged && $this->db->fetchRow(
            'SELECT id FROM users WHERE email = ? AND id <> ?',
            [$values['email'], (int) $this->session->get('user_id')]
        ) !== null) {
            $errors['email'] = 'Cette adresse e-mail est déjà utilisée.';
        }

        $currentPassword = $this->postValue('current_password');
        $newPassword = $this->postValue('new_password');
        $confirmation = $this->postValue('password_confirmation');
        $passwordChanged = $newPassword !== '';
        if ($passwordChanged || $emailChanged) {
            if (!password_verify($currentPassword, (string) $account['password_hash'])) {
                $errors['current_password'] = 'Le mot de passe actuel est incorrect.';
            }
        } elseif ($currentPassword !== '') {
            $errors['current_password'] = 'Le mot de passe actuel ne sert que pour un changement de compte.';
        }
        if ($passwordChanged) {
            if (strlen($newPassword) < 8 || strlen($newPassword) > 4096) {
                $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
            }
            if ($newPassword !== $confirmation) {
                $errors['password_confirmation'] = 'Les mots de passe ne correspondent pas.';
            }
        } elseif ($confirmation !== '') {
            $errors['new_password'] = 'Saisissez un nouveau mot de passe pour le modifier.';
        }

        if ($errors !== []) {
            $this->form(array_merge($account, $values), $errors);
            return;
        }

        $userId = (int) $this->session->get('user_id');
        $customerId = (int) $account['customer_id'];
        $this->db->beginTransaction();
        try {
            $this->db->runQuery(
                'UPDATE customers SET name = ?, phone = ?, address = ? WHERE id = ?',
                [$values['name'], $values['phone'], $values['address'], $customerId]
            );
            if ($passwordChanged) {
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                if ($passwordHash === false) {
                    throw new \RuntimeException('Le hachage du mot de passe a échoué.');
                }
                $this->db->runQuery(
                    'UPDATE users
                     SET name = ?, email = ?, password_hash = ?, token_version = token_version + 1
                     WHERE id = ?',
                    [$values['name'], $values['email'], $passwordHash, $userId]
                );
            } elseif ($emailChanged) {
                $this->db->runQuery(
                    'UPDATE users SET name = ?, email = ?, token_version = token_version + 1 WHERE id = ?',
                    [$values['name'], $values['email'], $userId]
                );
            } else {
                $this->db->runQuery('UPDATE users SET name = ? WHERE id = ?', [$values['name'], $userId]);
            }
            if ($emailChanged) {
                $this->auditLog->record($userId, 'account.email_changed', 'user', $userId);
            }
            $this->auditLog->record($userId, 'account.updated', 'customer', $customerId);
            $this->db->commit();
        } catch (PDOException $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: users.email') !== false) {
                $this->form(
                    array_merge($account, $values),
                    ['email' => 'Cette adresse e-mail est déjà utilisée.']
                );
                return;
            }
            if (strpos($exception->getMessage(), 'UNIQUE constraint failed: customers.phone') !== false) {
                $this->form(
                    array_merge($account, $values),
                    ['phone' => 'Ce téléphone appartient déjà à un autre client.']
                );
                return;
            }
            throw $exception;
        } catch (Throwable $exception) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $exception;
        }

        if ($passwordChanged || $emailChanged) {
            $this->session->set('token_version', (int) $account['token_version'] + 1);
            $this->session->regenerate(true);
            $this->session->set('csrf_token', bin2hex(random_bytes(32)));
        }
        $this->session->set('flash', ['type' => 'success', 'message' => 'Profil mis à jour.']);
        $this->app->redirect($this->config->baseUrl() . 'account');
    }

    private function account()
    {
        return $this->db->fetchRow(
            'SELECT u.name, u.email, u.password_hash, u.token_version,
                    c.id AS customer_id, c.phone, c.address
             FROM users u
             JOIN customers c ON c.user_id = u.id AND c.deleted_at IS NULL
             WHERE u.id = ? AND u.role = \'user\'',
            [(int) $this->session->get('user_id')]
        );
    }

    private function form(array $values, array $errors): void
    {
        $this->app->render('account/form', [
            'values' => $values,
            'errors' => $errors,
        ], 'body');
        $this->app->render('layout', ['title' => 'Mon profil']);
    }

    private function postValue(string $key): string
    {
        $value = $_POST[$key] ?? '';
        return is_string($value) ? $value : '';
    }
}
