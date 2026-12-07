<?php $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<div class="card">
    <h1>Bienvenue sur TechStock</h1>
    <p>FlightPHP répond : la route <code>GET /</code> fonctionne.</p>
    <p class="muted">
        Environnement : <code><?= $e($env) ?></code>
        · Debug : <code><?= $debug ? 'oui' : 'non' ?></code>
    </p>
</div>
<div class="card">
    <h2>Base de données</h2>
    <?php if ($dbOk): ?>
        <p>SQLite connectée : <?= (int) $customers ?> client(s).</p>
    <?php else: ?>
        <p>Base absente. Lancer <code>composer db:init</code>.</p>
    <?php endif; ?>
</div>
