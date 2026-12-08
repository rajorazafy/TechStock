<?php
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$url = $base_url . 'customers/' . (int) $customer['id'];
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>customers">Clients</a> / Suppression
</p>
<section class="card auth-card">
    <h1>Supprimer ce client ?</h1>
    <p><strong><?= $e($customer['name']) ?></strong> (<?= $e($customer['phone']) ?>) disparaîtra des listes.</p>

    <form method="post" action="<?= $e($url) ?>/delete" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <button type="submit" class="danger">Oui, supprimer</button>
    </form>
    <p><a href="<?= $e($url) ?>">Annuler</a></p>
</section>
