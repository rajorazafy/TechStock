<?php
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$url = $base_url . 'customers/' . (int) $customer['id'];
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>customers">Clients</a> / <?= $e($customer['name']) ?>
</p>
<section class="card">
    <h1><?= $e($customer['name']) ?></h1>
    <dl>
        <dt>Téléphone</dt>
        <dd><?= $e($customer['phone']) ?></dd>
        <dt>Adresse</dt>
        <dd><?= $customer['address'] ? $e($customer['address']) : 'Non renseignée' ?></dd>
        <dt>Créé le</dt>
        <!-- La base enregistre en UTC ; date() affiche dans le fuseau de l'application -->
        <dd><?= date('d/m/Y H:i', (int) strtotime($customer['created_at'] . ' UTC')) ?></dd>
    </dl>

    <?php if (in_array($auth_role, $permissions['customers.update'], true)): ?>
        <a href="<?= $e($url) ?>/edit">Modifier</a>
    <?php endif; ?>
    <?php if (in_array($auth_role, $permissions['customers.delete'], true)): ?>
        <a class="danger-link" href="<?= $e($url) ?>/delete">Supprimer</a>
    <?php endif; ?>
</section>
