<?php
namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;

class HomeController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, SimplePdo $db)
    {
        $this->app = $app;
        $this->config = $config;
        $this->db = $db;
    }

    public function index(): void
    {
        $this->app->render('Home', ['message' => 'Hello']);
    }
}
