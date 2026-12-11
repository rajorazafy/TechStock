<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Archives</p>
<section class="card">
    <h1>Archives</h1>
    <p>La suppression définitive est irréversible. Les éléments encore liés à des commandes historiques seront conservés.</p>

    <h2>Clients archivés</h2>
    <?php if ($customers === []): ?>
        <p role="status">Aucun client archivé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Téléphone</th><th>Archivé le</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td><?= $e($customer['name']) ?></td>
                            <td><?= $e($customer['phone']) ?></td>
                            <td><?= $e($customer['deleted_at']) ?></td>
                            <td>
                                <a class="danger-link" href="<?= $e($base_url) ?>admin/archive/customers/<?= (int) $customer['id'] ?>/delete">
                                    Supprimer définitivement
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <h2>Produits archivés</h2>
    <?php if ($products === []): ?>
        <p role="status">Aucun produit archivé.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Produit</th><th>Référence</th><th>Archivé le</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><?= $e($product['name']) ?></td>
                            <td><?= $e($product['reference']) ?></td>
                            <td><?= $e($product['deleted_at']) ?></td>
                            <td>
                                <a class="danger-link" href="<?= $e($base_url) ?>admin/archive/products/<?= (int) $product['id'] ?>/delete">
                                    Supprimer définitivement
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
