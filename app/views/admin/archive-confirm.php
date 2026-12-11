<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / <a href="<?= $e($base_url) ?>admin/archive">Archives</a> / Confirmation</p>
<section class="card auth-card">
    <h1>Supprimer définitivement ce <?= $e($type) ?> ?</h1>
    <p><strong><?= $e($name) ?></strong> sera effacé sans possibilité de restauration.</p>
    <p>La suppression sera refusée si des commandes ou des lignes historiques référencent cet élément.</p>
    <form method="post" action="<?= $e($action) ?>" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <button type="submit" class="danger">Confirmer la suppression définitive</button>
    </form>
    <p><a href="<?= $e($base_url) ?>admin/archive">Annuler</a></p>
</section>
