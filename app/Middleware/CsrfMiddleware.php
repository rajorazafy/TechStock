<?php

declare(strict_types=1);

namespace App\Middleware;

use flight\Engine;
use flight\Session;

class CsrfMiddleware
{
    /** @var Engine<object> */
    private $app;

    /** @var Session */
    private $session;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Session $session)
    {
        $this->app = $app;
        $this->session = $session;
    }

    /**
     * @param array<string,mixed> $params
     */
    public function before(array $params): bool
    {
        $method = strtoupper((string) $this->app->request()->method);
        if (in_array($method, ['GET', 'HEAD', 'OPTIONS'], true)) {
            return true;
        }

        $expected = $this->session->get('csrf_token');
        $submitted = $_POST['csrf_token'] ?? '';

        $isValid = is_string($expected)
            && $expected !== ''
            && is_string($submitted)
            && hash_equals($expected, $submitted);

        if (!$isValid) {
            $this->app->response()->status(403);
            $this->app->response()->write('Jeton CSRF invalide.');
        }

        return $isValid;
    }
}
