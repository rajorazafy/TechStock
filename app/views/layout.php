<?php

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? $app_name) ?> - <?= $e($app_name) ?></title>
    <link rel="stylesheet" href="<?= $e($base_url) ?>css/style.css">
</head>
<body>
    <header>
        <a class="brand" href="<?= $e($base_url) ?>"><?= $e($app_name) ?></a>
        <nav>
            <a href="<?= $e($base_url) ?>">Accueil</a>
            <a href="<?= $e($base_url) ?>home">Catalogue</a>
            <?php if (!empty($auth_user_id)): ?>
                <span>Rôle : <?= $e($auth_role ?? '') ?></span>
                <?php if (($auth_role ?? '') === 'user'): ?>
                    <?php if (!empty($auth_email_verified)): ?>
                        <a href="<?= $e($base_url) ?>cart">Panier</a>
                    <?php endif; ?>
                    <a href="<?= $e($base_url) ?>account">Mon profil</a>
                <?php endif; ?>
                <?php if (in_array($auth_role, $permissions['customers.view'], true)): ?>
                    <a href="<?= $e($base_url) ?>customers">Clients</a>
                <?php endif; ?>
                <?php if (in_array($auth_role, $permissions['categories.manage'], true)): ?>
                    <a href="<?= $e($base_url) ?>admin/categories">Catégories</a>
                <?php endif; ?>
                <?php if (in_array($auth_role, $permissions['orders.access'], true)
                    && (($auth_role ?? '') !== 'user' || !empty($auth_email_verified))): ?>
                    <a href="<?= $e($base_url) ?>orders">Commandes</a>
                <?php endif; ?>
                <?php if (in_array($auth_role, $permissions['accounts.manage'], true)): ?>
                    <a href="<?= $e($base_url) ?>admin/users">Comptes</a>
                <?php endif; ?>
                <?php if (in_array($auth_role, $permissions['archive.manage'], true)): ?>
                    <a href="<?= $e($base_url) ?>admin/archive">Archives</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['dashboard.view'], true)): ?>
                    <a href="<?= $e($base_url) ?>admin/dashboard">Back-office</a>
                <?php endif; ?>
                <?php if (in_array($auth_role ?? '', $permissions['audit.view'], true)): ?>
                    <a href="<?= $e($base_url) ?>admin/journal">Journal</a>
                <?php endif; ?>
                <form method="post" action="<?= $e($base_url) ?>logout" class="logout-form">
                    <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                    <button type="submit">Déconnexion</button>
                </form>
            <?php else: ?>
                <a href="<?= $e($base_url) ?>login">Connexion</a>
                <a href="<?= $e($base_url) ?>admin/login">Admin</a>
            <?php endif; ?>
        </nav>
    </header>
    <main>
        <?php if (!empty($flash)): ?>
            <?php $isError = $flash['type'] === 'error'; ?>
            <p class="flash <?= $isError ? 'flash-error' : 'flash-success' ?>"
                role="<?= $isError ? 'alert' : 'status' ?>">
                <strong><?= $isError ? 'Erreur :' : 'Succès :' ?></strong> <?= $e($flash['message']) ?>
            </p>
        <?php endif; ?>
        <?= $body ?>
    </main>
    <footer>
        <p><?= $e($app_name) ?> - <?= date('Y') ?></p>
    </footer>
    <script src="<?= $e($base_url) ?>js/app.js" defer nonce="<?= $e($csp_nonce) ?>"></script>
</body>
</html>
