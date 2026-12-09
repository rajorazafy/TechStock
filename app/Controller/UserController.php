<?php

declare(strict_types=1);

namespace App\Controller;

use App\Model\User;
use App\Utils\Config;
use flight\Engine;
use flight\Session;

/** Gestion des comptes : activation et rôles. */
class UserController
{
    private const ROLES = ['user', 'manager', 'admin'];

    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var User */
    private $users;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, User $users, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->users = $users;
        $this->session = $session;
    }

    public function index(): void
    {
        $users = $this->users->all();

        $this->app->render('users/index', [
            'users' => $users,
            'roles' => self::ROLES,
            'currentId' => (int) $this->session->get('user_id'),
        ], 'body');
        $this->app->render('layout', ['title' => 'Comptes']);
    }

    public function setActive(string $id): void
    {
        if (!$this->canChange((int) $id)) {
            return;
        }

        $active = ($_POST['is_active'] ?? '') === '1' ? 1 : 0;
        // token_version + 1 ferme les sessions ouvertes de ce compte
        $this->users->setActive((int) $id, $active);

        $this->back('success', $active === 1 ? 'Compte activé.' : 'Compte désactivé.');
    }

    public function setRole(string $id): void
    {
        if (!$this->canChange((int) $id)) {
            return;
        }

        $role = $_POST['role'] ?? '';
        if (!in_array($role, self::ROLES, true)) {
            $this->back('error', 'Rôle inconnu.');
            return;
        }

        $this->users->setRole((int) $id, $role);

        $this->back('success', 'Rôle modifié.');
    }

    /** Refuse un compte inexistant, ou son propre compte. */
    private function canChange(int $id): bool
    {
        if (!$this->users->exists($id)) {
            $this->app->notFound();
            return false;
        }

        if ($id === (int) $this->session->get('user_id')) {
            $this->back('error', 'Vous ne pouvez pas modifier votre propre compte.');
            return false;
        }

        return true;
    }

    private function back(string $type, string $message): void
    {
        $this->session->set('flash', ['type' => $type, 'message' => $message]);
        $this->app->redirect($this->config->baseUrl() . 'admin/users');
    }
}
