<?php

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$currentPath = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
$basePath = parse_url($base_url, PHP_URL_PATH) ?: '/';
if ($basePath !== '/' && str_starts_with($currentPath, $basePath)) {
    $currentPath = substr($currentPath, strlen($basePath));
}
$route = trim($currentPath, '/');
$routeRoot = explode('/', $route)[0] ?? '';
$staffRole = in_array($auth_role ?? '', $permissions['dashboard.view'], true);
$isAdminArea = $staffRole && in_array($routeRoot, ['admin', 'products', 'orders', 'customers', 'home'], true);
$isActive = static fn (string $prefix): bool => $route === $prefix || str_starts_with($route, $prefix . '/');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? $app_name) ?> - <?= $e($app_name) ?></title>
    <link rel="stylesheet" href="<?= $e($base_url) ?>css/style.css">
</head>
<body class="<?= $isAdminArea ? 'admin-body' : 'store-body' ?>">
    <header class="site-header">
        <a class="brand" href="<?= $e($base_url) ?>" aria-label="<?= $e($app_name) ?> — accueil">
            <span class="brand-mark" aria-hidden="true">T</span>
            <span><?= $e($app_name) ?></span>
        </a>
        <nav class="primary-nav" aria-label="Navigation principale">
            <?php if ($isAdminArea): ?>
                <a href="<?= $e($base_url) ?>" class="store-link">Voir la boutique <span aria-hidden="true">↗</span></a>
            <?php else: ?>
                <a href="<?= $e($base_url) ?>products">Catalogue</a>
                <form class="header-search" method="get" action="<?= $e($base_url) ?>products" role="search">
                    <label class="sr-only" for="site-search">Rechercher un produit</label>
                    <input id="site-search" type="search" name="q" maxlength="80" placeholder="Rechercher">
                    <button type="submit" aria-label="Lancer la recherche">↗</button>
                </form>
            <?php endif; ?>
            <?php if (!empty($auth_user_id)): ?>
                <?php if (($auth_role ?? '') === 'user'): ?>
                    <?php if (!empty($auth_email_verified)): ?>
                        <a href="<?= $e($base_url) ?>cart">Panier</a>
                    <?php endif; ?>
                    <a href="<?= $e($base_url) ?>account">Compte</a>
                <?php elseif (!$isAdminArea && $staffRole): ?>
                    <a href="<?= $e($base_url) ?>admin/dashboard">Back-office <span aria-hidden="true">↗</span></a>
                <?php endif; ?>
                <form method="post" action="<?= $e($base_url) ?>logout" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                    <button type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="<?= $e($base_url) ?>login">Connexion</a>
                <a class="admin-login-link" href="<?= $e($base_url) ?>admin/login">Admin</a>
            <?php endif; ?>
        </nav>
    </header>
    <?php if ($isAdminArea): ?>
        <div class="admin-shell">
            <aside class="admin-sidebar" aria-label="Navigation du back-office">
                <p class="sidebar-label">Opérations</p>
                <?php if ($staffRole): ?>
                    <a class="<?= $isActive('admin/dashboard') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>admin/dashboard"><span>01</span> Tableau de bord</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['products.manage'], true)): ?>
                    <a class="<?= in_array($routeRoot, ['products', 'home'], true) ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>products"><span>02</span> Produits</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['categories.manage'], true)): ?>
                    <a class="<?= $isActive('admin/categories') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>admin/categories"><span>03</span> Catégories</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['orders.access'], true)): ?>
                    <a class="<?= $isActive('orders') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>orders"><span>04</span> Commandes</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['customers.view'], true)): ?>
                    <a class="<?= $isActive('customers') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>customers"><span>05</span> Clients</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['accounts.manage'], true)): ?>
                    <a class="<?= $isActive('admin/users') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>admin/users"><span>06</span> Comptes</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['archive.manage'], true)): ?>
                    <a class="<?= $isActive('admin/archive') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>admin/archive"><span>07</span> Archives</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['audit.view'], true)): ?>
                    <a class="<?= $isActive('admin/journal') ? 'is-active' : '' ?>"
                        href="<?= $e($base_url) ?>admin/journal"><span>08</span> Journal d’activité</a>
                <?php endif; ?>
                <div class="sidebar-bottom">
                    <span class="sidebar-label">Session active</span>
                    <strong><?= $e($auth_role ?? '') ?></strong>
                </div>
            </aside>
            <main class="page-content admin-content">
                <?php if (!empty($flash)): ?>
                    <?php $isError = $flash['type'] === 'error'; ?>
                    <p class="flash <?= $isError ? 'flash-error' : 'flash-success' ?>"
                        role="<?= $isError ? 'alert' : 'status' ?>">
                        <strong><?= $isError ? 'Erreur :' : 'Succès :' ?></strong> <?= $e($flash['message']) ?>
                    </p>
                <?php endif; ?>
                <?= $body ?>
            </main>
        </div>
    <?php else: ?>
        <main class="page-content store-content">
            <?php if (!empty($flash)): ?>
                <?php $isError = $flash['type'] === 'error'; ?>
                <p class="flash <?= $isError ? 'flash-error' : 'flash-success' ?>"
                    role="<?= $isError ? 'alert' : 'status' ?>">
                    <strong><?= $isError ? 'Erreur :' : 'Succès :' ?></strong> <?= $e($flash['message']) ?>
                </p>
            <?php endif; ?>
            <?= $body ?>
        </main>
    <?php endif; ?>
    <footer class="site-footer">
        <a class="brand" href="<?= $e($base_url) ?>"><span class="brand-mark" aria-hidden="true">T</span>
            <span><?= $e($app_name) ?></span></a>
        <p>Technologie. Réduite à l’essentiel.</p>
        <span>© <?= date('Y') ?></span>
    </footer>
    <script src="<?= $e($base_url) ?>js/app.js" defer nonce="<?= $e($csp_nonce) ?>"></script>
</body>
</html>
