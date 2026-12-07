<?php

declare(strict_types=1); // PHP convertit les valeurs automatiquement si le type ne correspond pas

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;

/**
 * Page d'accueil : vérifie que la route, la vue et la base répondent.
 */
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
        $dbOk = true;
        $customers = 0;

        try {
            $row = $this->db->fetchRow('SELECT COUNT(*) AS total FROM customers WHERE deleted_at IS NULL');
            $customers = (int) ($row['total'] ?? 0);
        } catch (\Throwable $e) {
            $dbOk = false; // base absente : lancer composer db:init
        }

        $this->app->render('home', [
            'dbOk' => $dbOk,
            'customers' => $customers,
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
        ], 'body');

        $this->app->render('layout', ['title' => 'Accueil']);
    }
}
