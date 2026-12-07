<?php

/**
 * Services + câblage Dice (injection de dépendances).
 *
 * Fournis par bootstrap.php :
 *   @var \flight\Engine<object> $app
 *   @var \App\Utils\Config      $config
 *   @var string                 $projectRoot
 *   @var string                 $ds
 *   @var string                 $nonce
 */

use App\Utils\Config;
use App\Utils\DatabaseFactory;
use Dice\Dice;
use flight\database\SimplePdo;
use flight\debug\tracy\TracyExtensionLoader;
use flight\Engine;
use flight\Session;
use Tracy\Debugger;

if (!isset($app) || !($app instanceof Engine) || !($config instanceof Config)) {
    return;
}

// ---------------------------------------------------------------------------
// Tracy (barre de débogage en développement)
// ---------------------------------------------------------------------------
$logDir = $projectRoot . $ds . 'app' . $ds . 'log';
if (!is_dir($logDir)) {
    mkdir($logDir, 0775, true);
}

Debugger::enable($config->isDebug() ? Debugger::Development : Debugger::Production);
Debugger::$logDirectory = $logDir;
Debugger::$strictMode = true;

if (Debugger::$showBar === true && PHP_SAPI !== 'cli' && class_exists(TracyExtensionLoader::class)) {
    new TracyExtensionLoader($app);
}

// ---------------------------------------------------------------------------
// Base de données (SimplePdo) + clés étrangères SQLite
// ---------------------------------------------------------------------------
$db = null;
if (DatabaseFactory::isEnabled($config)) {
    $db = DatabaseFactory::create($config);
    if (strtolower((string) $config->get('database.driver')) === 'sqlite') {
        $db->exec('PRAGMA foreign_keys = ON'); // SQLite ignore les clés étrangères sans cette ligne
    }
    $app->map('db', function () use ($db) {
        return $db;
    });
}

// ---------------------------------------------------------------------------
// Vues PHP natives : $app->render('home', $data, 'body') puis $app->render('layout', ...)
// Variables communes à toutes les vues :
// ---------------------------------------------------------------------------
$app->view()->set('base_url', $config->baseUrl());
$app->view()->set('csp_nonce', $nonce);
$app->view()->set('app_name', 'TechStock');

// Page 404 : adresse inexistante
$app->map('notFound', function () use ($app) {
    $app->response()->status(404);
    $app->render('errors/404', [], 'body');
    $app->render('layout', ['title' => 'Page introuvable']);
});

// ---------------------------------------------------------------------------
// Session (flightphp/session)
// ---------------------------------------------------------------------------
$sessionOptions = [
    'prefix' => (string) $config->get('session.prefix', 'techstock_sess_'),
    'auto_commit' => true,
];
$savePath = $config->get('session.save_path');
if ($savePath !== null && $savePath !== '') {
    $sessionOptions['save_path'] = (string) $savePath;
}
if (PHP_SAPI === 'cli') {
    $sessionOptions['start_session'] = false;
}
$session = new Session($sessionOptions);

// ---------------------------------------------------------------------------
// Dice + substitutions du moteur Flight (obligatoire : réutiliser le même Engine)
// ---------------------------------------------------------------------------
$substitutions = [
    Engine::class => $app,
    Config::class => $config,
    Session::class => $session,
];
if ($db instanceof SimplePdo) {
    $substitutions[SimplePdo::class] = $db;
}

$container = (new Dice())->addRule('*', ['substitutions' => $substitutions]);
$container = $container->addRule(Config::class, ['shared' => true]);
$container = $container->addRule(Session::class, ['shared' => true]);
if ($db instanceof SimplePdo) {
    $container = $container->addRule(SimplePdo::class, ['shared' => true]);
}

$app->registerContainerHandler(function ($class, $params) use ($container) {
    return $container->create($class, $params);
});

$app->map('make', function ($class, $params = []) use ($container) {
    return $container->create($class, $params);
});
