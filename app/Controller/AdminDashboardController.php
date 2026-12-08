<?php

declare(strict_types=1);

namespace App\Controller;

use flight\Engine;

class AdminDashboardController
{
    /** @var Engine<object> */
    private $app;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app)
    {
        $this->app = $app;
    }

    public function index(): void
    {
        $this->app->render('admin/dashboard', [], 'body');
        $this->app->render('layout', ['title' => 'Back-office']);
    }
}
