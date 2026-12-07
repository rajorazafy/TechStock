<?php $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<div class="card">
    <h1>Page introuvable</h1>
    <p>Cette adresse n'existe pas.</p>
    <a class="btn" href="<?= $e($base_url) ?>">Retour à l'accueil</a>
</div>
