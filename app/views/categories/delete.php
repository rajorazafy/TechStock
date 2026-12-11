<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>admin/categories">Catégories</a> / Suppression
</p>
<section class="card auth-card">
    <h1>Supprimer cette catégorie ?</h1>
    <p><strong><?= $e($category['name']) ?></strong> sera supprimée si aucun produit ne la référence.</p>
    <form method="post" action="<?= $e($base_url) ?>admin/categories/<?= (int) $category['id'] ?>/delete"
        class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <button type="submit" class="danger">Confirmer la suppression</button>
    </form>
    <p><a href="<?= $e($base_url) ?>admin/categories">Annuler</a></p>
</section>
