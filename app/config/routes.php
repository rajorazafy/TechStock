<?php

/**
 * Routes de l'application.
 *
 * @var \flight\net\Router $router
 * @var \flight\Engine<object> $app
 * @var \App\Utils\Config $config
 * @var \flight\Session $session
 */

use App\Controller\HomeController;
use App\Controller\AuthController;
use App\Controller\AdminDashboardController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'landing']);
    $router->get('/home', [HomeController::class, 'index']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'requestPasswordReset']);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword']);
    $router->get('/admin/login', [AuthController::class, 'showAdminLogin']);
    $router->post('/admin/login', [AuthController::class, 'adminLogin']);

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);

$router->group('', function (Router $router) {
    $router->post('/logout', [AuthController::class, 'logout']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class, CsrfMiddleware::class]);

$router->group('', function (Router $router) {
    $router->get('/admin/dashboard', [AdminDashboardController::class, 'index']);
}, [
    SecurityHeadersMiddleware::class,
    AuthMiddleware::class,
    new RoleMiddleware($app, $session, ['manager', 'admin']),
    CsrfMiddleware::class,
]);
