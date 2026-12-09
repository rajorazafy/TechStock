<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$editing = $id !== null;
$action = $base_url . ($editing ? 'admin/categories/' . (int) $id : 'admin/categories');
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>admin/categories">Catégories</a> /
    <?= $editing ? 'Modifier' : 'Nouvelle catégorie' ?>
</p>
<section class="card auth-card">
    <h1><?= $editing ? 'Modifier la catégorie' : 'Nouvelle catégorie' ?></h1>
    <form method="post" action="<?= $e($action) ?>" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <label for="name">Nom</label>
        <input id="name" name="name" maxlength="80" required value="<?= $e($name) ?>">
        <?php if (isset($errors['name'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['name']) ?></p>
        <?php endif; ?>
        <button type="submit">Enregistrer</button>
    </form>
    <p><a href="<?= $e($base_url) ?>admin/categories">Annuler</a></p>
</section>
