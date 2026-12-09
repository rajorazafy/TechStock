<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Catégories</p>
<section class="card">
    <h1>Catégories</h1>
    <p><a class="btn" href="<?= $e($base_url) ?>admin/categories/create">Nouvelle catégorie</a></p>
    <?php if ($categories === []): ?>
        <p role="status">Aucune catégorie n’est enregistrée.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Nom</th><th>Produits liés</th><th>Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($categories as $category): ?>
                        <tr>
                            <td><?= $e($category['name']) ?></td>
                            <td><?= (int) $category['product_count'] ?></td>
                            <td>
                                <a href="<?= $e($base_url) ?>admin/categories/<?= (int) $category['id'] ?>/edit">
                                    Modifier
                                </a>
                                <form method="post"
                                    action="<?= $e($base_url) ?>admin/categories/<?= (int) $category['id'] ?>/delete"
                                    class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                                    <button type="submit" class="danger">Supprimer</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>
