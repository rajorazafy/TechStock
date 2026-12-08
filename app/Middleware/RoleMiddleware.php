<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;
use InvalidArgumentException;

class RoleMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Session */
    private $session;

    /** @var string[] */
    private $allowedRoles;

    /**
     * @param string[] $allowedRoles
     */
    public function __construct(Engine $app, Session $session, array $allowedRoles)
    {
        $validRoles = ['user', 'manager', 'admin'];
        if ($allowedRoles === [] || array_diff($allowedRoles, $validRoles) !== []) {
            throw new InvalidArgumentException('RoleMiddleware requires valid allowed roles.');
        }

        $this->app = $app;
        $this->session = $session;
        $this->allowedRoles = $allowedRoles;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): bool
    {
        if (in_array($this->session->get('role'), $this->allowedRoles, true)) {
            return true;
        }

        $this->app->response()->status(403);
        $this->app->response()->write('Accès interdit.');

        return false;
    }
}
