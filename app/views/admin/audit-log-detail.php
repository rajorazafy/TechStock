<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / <a href="<?= $e($base_url) ?>admin/journal">Journal</a> / Détail</p>
<section class="card">
    <h1>Action #<?= (int) $entry['id'] ?></h1>
    <dl>
        <dt>Date (UTC)</dt><dd><?= $e($entry['created_at']) ?></dd>
        <dt>Utilisateur</dt><dd><?= $e($entry['actor_name'] ?? 'Anonyme') ?></dd>
        <dt>Action</dt><dd><?= $e($entry['action']) ?></dd>
        <dt>Élément</dt><dd><?= $e($entry['entity']) ?><?= $entry['entity_id'] === null ? '' : ' #' . (int) $entry['entity_id'] ?></dd>
        <dt>Détails non sensibles</dt><dd><code><?= $e($entry['details']) ?></code></dd>
    </dl>
    <p><a href="<?= $e($base_url) ?>admin/journal">Retour au journal</a></p>
</section>
