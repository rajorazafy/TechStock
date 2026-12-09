<?php

declare(strict_types=1); // PHP refuse de convertir automatiquement un type en un autre

namespace App\Controller;

use App\Model\Product;
use App\Utils\Config;
use flight\database\SimplePdo;
use flight\Engine;
use PDOException;

/**
 * Page d'accueil publique ('/') : liste des produits actifs.
 */
class HomeController
{
    /** @var Engine<object> */
    private $app;

    /** @var Config */
    private $config;

    /** @var Product */
    private $products;

    /** @var SimplePdo */
    private $db;

    /**
     * @param Engine<object> $app
     */
    public function __construct(Engine $app, Config $config, Product $products, SimplePdo $db)
    {
        $this->app = $app;
        $this->config = $config;
        $this->products = $products;
        $this->db = $db;
    }

    public function index(): void
    {
        $dbOk = true;
        $products = [];

        try {
            $products = $this->products->featured(8);
        } catch (\Throwable $e) {
            $dbOk = false; // base absente : lancer composer db:init
        }

        $this->app->render('home', [
            'dbOk' => $dbOk,
            'products' => $products,
        ], 'body');

        $this->app->render('layout', ['title' => 'Accueil']);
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
