<?php
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$action = $base_url . ($id === null ? 'customers' : 'customers/' . (int) $id);
$back = $base_url . ($id === null ? 'customers' : 'customers/' . (int) $id);
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>customers">Clients</a> / <?= $e($heading) ?>
</p>
<section class="card auth-card">
    <h1><?= $e($heading) ?></h1>

    <form method="post" action="<?= $e($action) ?>" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">

        <label for="name">Nom</label>
        <input id="name" name="name" type="text" maxlength="100" required value="<?= $e($values['name']) ?>">
        <?php if (isset($errors['name'])): ?>
            <p class="form-error" role="alert">Erreur : <?= $e($errors['name']) ?></p>
        <?php endif; ?>

        <label for="phone">Téléphone</label>
        <input id="phone" name="phone" type="tel" maxlength="20" required value="<?= $e($values['phone']) ?>">
        <?php if (isset($errors['phone'])): ?>
            <p class="form-error" role="alert">Erreur : <?= $e($errors['phone']) ?></p>
        <?php endif; ?>

        <label for="address">Adresse (facultative)</label>
        <input id="address" name="address" type="text" maxlength="200" value="<?= $e($values['address']) ?>">
        <?php if (isset($errors['address'])): ?>
            <p class="form-error" role="alert">Erreur : <?= $e($errors['address']) ?></p>
        <?php endif; ?>

        <button type="submit">Enregistrer</button>
    </form>
    <p><a href="<?= $e($back) ?>">Annuler</a></p>
</section>
