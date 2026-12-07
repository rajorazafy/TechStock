<?php

$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $e($title ?? $app_name) ?> · <?= $e($app_name) ?></title>
    <link rel="stylesheet" href="<?= $e($base_url) ?>css/style.css">
</head>
<body>
    <header>
        <a class="brand" href="<?= $e($base_url) ?>"><?= $e($app_name) ?></a>
        <nav>
            <a href="<?= $e($base_url) ?>">Accueil</a>
        </nav>
    </header>
    <main>
        <?= $body ?>
    </main>
</body>
</html>
