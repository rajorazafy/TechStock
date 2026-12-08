<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$canManage = in_array($auth_role, $permissions['products.manage'], true);
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>products">Produits</a> / <?= $e($product['name']) ?>
</p>
<section class="card">
    <h1><?= $e($product['name']) ?></h1>
    <dl>
        <dt>Catégorie</dt><dd><?= $e($product['category']) ?></dd>
        <dt>Référence</dt><dd><?= $e($product['reference']) ?></dd>
        <dt>Marque</dt><dd><?= $product['brand'] ? $e($product['brand']) : 'Non renseignée' ?></dd>
        <dt>Prix</dt><dd><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</dd>
        <dt>Stock</dt><dd><?= (int) $product['stock'] ?></dd>
        <dt>Garantie</dt><dd><?= (int) $product['warranty_months'] ?> mois</dd>
    </dl>
    <?php if ($canManage): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>/edit">Modifier</a></p>
    <?php endif; ?>
</section>
