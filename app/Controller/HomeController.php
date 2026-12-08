<?php

declare(strict_types=1); // PHP convertit les valeurs automatiquement si le type ne correspond pas

namespace App\Controller;

use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use PDOException;

/**
 * Page d'accueil avec les produits actifs.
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
        $products = [];

        try {
            $row = $this->db->fetchRow('SELECT COUNT(*) AS total FROM customers WHERE deleted_at IS NULL');
            $customers = (int) ($row['total'] ?? 0);
            $products = $this->db->fetchAll(
                'SELECT p.reference, p.brand, p.name, p.price, p.stock,
                        p.warranty_months, p.image_url, c.name AS category
                 FROM products p
                 JOIN categories c ON c.id = p.category_id
                 WHERE p.deleted_at IS NULL
                 ORDER BY p.id DESC
                 LIMIT 8'
            );
        } catch (\Throwable $e) {
            $dbOk = false; // base absente : lancer composer db:init
        }

        $this->app->render('home', [
            'dbOk' => $dbOk,
            'customers' => $customers,
            'products' => $products,
            'env' => $this->config->env(),
            'debug' => $this->config->isDebug(),
        ], 'body');

        $this->app->render('layout', ['title' => 'Accueil']);
    }

    public function landing(): void
    {
        $this->app->render('landing', [], 'body');
        $this->app->render('layout', ['title' => 'Bienvenue']);
    }

    public function health(): void
    {
        try {
            $this->db->fetchRow('SELECT 1 AS healthy');
        } catch (PDOException $exception) {
            $this->app->response()->status(503);
            $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
            $this->app->response()->write('{"status":"unavailable"}');
            return;
        }

        $this->app->response()->status(200);
        $this->app->response()->header('Content-Type', 'application/json; charset=utf-8');
        $this->app->response()->write('{"status":"ok"}');
    }
}
