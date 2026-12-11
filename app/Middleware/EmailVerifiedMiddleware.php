<?php

declare(strict_types=1);

namespace App\Middleware;

use App\Utils\Config;
use flight\Engine;
use flight\Session;

final class EmailVerifiedMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var Session */
    private $session;

    public function __construct(Engine $app, Config $config, Session $session)
    {
        $this->app = $app;
        $this->config = $config;
        $this->session = $session;
    }

    /** @param array<string,mixed> $params */
    public function before(array $params): bool
    {
        if ($this->session->get('role') !== 'user' || $this->session->get('email_verified') === true) {
            return true;
        }

        $this->session->set('flash', [
            'type' => 'error',
            'message' => 'Confirmez votre adresse e-mail avant d’accéder aux commandes.',
        ]);
        $this->app->redirect($this->config->baseUrl() . 'account');
        return false;
    }
}
