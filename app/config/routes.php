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
use App\Controller\CustomerController;
use App\Controller\CategoryController;
use App\Controller\ProductController;
use App\Controller\OrderController;
use App\Controller\UserController;
use App\Controller\CartController;
use App\Controller\AccountController;
use App\Controller\AdminArchiveController;
use App\Controller\AdminAuditLogController;
use App\Controller\EmailVerificationController;
use App\Middleware\AuthMiddleware;
use App\Middleware\CsrfMiddleware;
use App\Middleware\EmailVerifiedMiddleware;
use App\Middleware\RoleMiddleware;
use App\Middleware\SecurityHeadersMiddleware;
use flight\net\Router;

$router->group('', function (Router $router) {
    $router->get('/', [HomeController::class, 'index']);
    $router->get('/home', [ProductController::class, 'index']);
    $router->get('/products', [ProductController::class, 'index']);
    $router->get('/products/@id:[0-9]+', [ProductController::class, 'show']);
    $router->get('/health', [HomeController::class, 'health']);
    $router->get('/register', [AuthController::class, 'showRegister']);
    $router->post('/register', [AuthController::class, 'register']);
    $router->get('/login', [AuthController::class, 'showLogin']);
    $router->post('/login', [AuthController::class, 'login']);
    $router->get('/forgot-password', [AuthController::class, 'showForgotPassword']);
    $router->post('/forgot-password', [AuthController::class, 'requestPasswordReset']);
    $router->get('/reset-password', [AuthController::class, 'showResetPassword']);
    $router->get('/reset-password/@token:[a-f0-9]+', [AuthController::class, 'showResetPassword']);
    $router->post('/reset-password', [AuthController::class, 'resetPassword']);
    $router->get('/verify-email/@token:[a-f0-9]+', [EmailVerificationController::class, 'verify']);
    $router->post('/verification/resend', [EmailVerificationController::class, 'resend']);
    $router->get('/admin/login', [AuthController::class, 'showAdminLogin']);
    $router->post('/admin/login', [AuthController::class, 'adminLogin']);

}, [SecurityHeadersMiddleware::class, CsrfMiddleware::class]);

$router->group('', function (Router $router) {
    $router->post('/logout', [AuthController::class, 'logout']);
}, [SecurityHeadersMiddleware::class, AuthMiddleware::class, CsrfMiddleware::class]);

$router->group('', function (Router $router) {
    $router->get('/account', [AccountController::class, 'show']);
    $router->post('/account', [AccountController::class, 'update']);
    $router->post('/profile/email', [EmailVerificationController::class, 'requestChange']);
}, [
    SecurityHeadersMiddleware::class,
    AuthMiddleware::class,
    new RoleMiddleware($app, $session, ['user']),
    CsrfMiddleware::class,
]);

$router->group('', function (Router $router) {
    $router->get('/cart', [CartController::class, 'index']);
    $router->get('/checkout', [CartController::class, 'checkout']);
    $router->post('/cart/add', [CartController::class, 'add']);
    $router->post('/cart/update', [CartController::class, 'update']);
    $router->post('/cart/remove', [CartController::class, 'remove']);
}, [
    SecurityHeadersMiddleware::class,
    AuthMiddleware::class,
    new RoleMiddleware($app, $session, ['user']),
    EmailVerifiedMiddleware::class,
    CsrfMiddleware::class,
]);

// Pages protégées par un droit défini dans permissions.php
$permissions = require __DIR__ . '/permissions.php';

// Ordre : en-têtes, connexion, rôle, puis jeton CSRF
$allow = static function (string $permission) use ($app, $session, $permissions): array {
    if (!isset($permissions[$permission])) {
        throw new RuntimeException("Permission inconnue : {$permission}");
    }

    return [
        SecurityHeadersMiddleware::class,
        AuthMiddleware::class,
        new RoleMiddleware($app, $session, $permissions[$permission]),
        CsrfMiddleware::class,
    ];
};

$router->group('', function (Router $router) {
    $router->get('/admin/dashboard', [AdminDashboardController::class, 'index']);
}, $allow('dashboard.view'));

$router->group('', function (Router $router) {
    $router->get('/admin/journal', [AdminAuditLogController::class, 'index']);
    $router->get('/admin/journal/@id:[0-9]+', [AdminAuditLogController::class, 'show']);
}, $allow('audit.view'));

$router->group('', function (Router $router) {
    $router->get('/admin/archive', [AdminArchiveController::class, 'index']);
    $router->get('/admin/archive/customers/@id:[0-9]+/delete', [AdminArchiveController::class, 'confirmCustomer']);
    $router->post('/admin/archive/customers/@id:[0-9]+/delete', [AdminArchiveController::class, 'deleteCustomer']);
    $router->get('/admin/archive/products/@id:[0-9]+/delete', [AdminArchiveController::class, 'confirmProduct']);
    $router->post('/admin/archive/products/@id:[0-9]+/delete', [AdminArchiveController::class, 'deleteProduct']);
}, $allow('archive.manage'));

$router->group('', function (Router $router) {
    $router->get('/customers/create', [CustomerController::class, 'create']);
    $router->post('/customers', [CustomerController::class, 'store']);
}, $allow('customers.create'));

$router->group('', function (Router $router) {
    $router->get('/customers', [CustomerController::class, 'index']);
}, $allow('customers.view'));

$router->group('', function (Router $router) {
    $router->get('/customers/@id:[0-9]+', [CustomerController::class, 'show']);
}, $allow('customers.view'));

$router->group('', function (Router $router) {
    $router->get('/customers/@id:[0-9]+/edit', [CustomerController::class, 'edit']);
    $router->post('/customers/@id:[0-9]+', [CustomerController::class, 'update']);
}, $allow('customers.update'));

$router->group('', function (Router $router) {
    $router->get('/customers/@id:[0-9]+/delete', [CustomerController::class, 'confirmDelete']);
    $router->post('/customers/@id:[0-9]+/delete', [CustomerController::class, 'delete']);
}, $allow('customers.delete'));

$router->group('', function (Router $router) {
    $router->get('/admin/users', [UserController::class, 'index']);
    $router->post('/admin/users/@id:[0-9]+/active', [UserController::class, 'setActive']);
}, $allow('accounts.manage'));

$router->group('', function (Router $router) {
    $router->post('/admin/users/@id:[0-9]+/role', [UserController::class, 'setRole']);
}, $allow('accounts.role'));

$router->group('', function (Router $router) {
    $router->get('/admin/categories', [CategoryController::class, 'index']);
    $router->get('/admin/categories/create', [CategoryController::class, 'create']);
    $router->post('/admin/categories', [CategoryController::class, 'store']);
    $router->get('/admin/categories/@id:[0-9]+/edit', [CategoryController::class, 'edit']);
    $router->post('/admin/categories/@id:[0-9]+', [CategoryController::class, 'update']);
}, $allow('categories.manage'));

$router->group('', function (Router $router) {
    $router->get('/admin/categories/@id:[0-9]+/delete', [CategoryController::class, 'confirmDelete']);
    $router->post('/admin/categories/@id:[0-9]+/delete', [CategoryController::class, 'delete']);
}, $allow('categories.delete'));

$router->group('', function (Router $router) {
    $router->get('/products/create', [ProductController::class, 'create']);
    $router->post('/products', [ProductController::class, 'store']);
    $router->get('/products/@id:[0-9]+/edit', [ProductController::class, 'edit']);
    $router->post('/products/@id:[0-9]+', [ProductController::class, 'update']);
    $router->post('/products/@id:[0-9]+/archive', [ProductController::class, 'archive']);
}, $allow('products.manage'));

$router->group('', function (Router $router) {
    $router->get('/orders', [OrderController::class, 'index']);
    $router->get('/orders/create', [OrderController::class, 'create']);
    $router->post('/orders', [OrderController::class, 'store']);
    $router->get('/orders/@id:[0-9]+', [OrderController::class, 'show']);
    $router->get('/orders/@id:[0-9]+/edit', [OrderController::class, 'edit']);
    $router->post('/orders/@id:[0-9]+', [OrderController::class, 'update']);
    $router->post('/orders/@id:[0-9]+/status', [OrderController::class, 'changeStatus']);
}, array_merge($allow('orders.access'), [EmailVerifiedMiddleware::class]));
