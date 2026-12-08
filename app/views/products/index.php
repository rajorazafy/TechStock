<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sortUrl = static function (string $column) use ($base_url, $filters): string {
    $direction = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
    return $base_url . 'products?' . http_build_query(array_merge($filters, [
        'sort' => $column,
        'direction' => $direction,
        'page' => 1,
    ]));
};
$pageUrl = static function (int $number) use ($base_url, $filters): string {
    return $base_url . 'products?' . http_build_query(array_merge($filters, ['page' => $number]));
};
$canManage = in_array($auth_role, $permissions['products.manage'], true);
?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Produits</p>
<section class="card">
    <h1>Produits (<?= (int) $total ?>)</h1>
    <?php if ($canManage): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>products/create">Nouveau produit</a></p>
    <?php endif; ?>

    <form method="get" action="<?= $e($base_url) ?>products" class="filter-form" data-debounce-search>
        <label for="product-search">Recherche (nom, référence, marque)</label>
        <input id="product-search" name="q" type="search" maxlength="80"
            value="<?= $e($filters['q']) ?>" data-search-input>
        <label for="product-category">Catégorie</label>
        <select id="product-category" name="category">
            <option value="">Toutes les catégories</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"
                    <?= (string) $category['id'] === $filters['category'] ? 'selected' : '' ?>>
                    <?= $e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <input type="hidden" name="sort" value="<?= $e($filters['sort']) ?>">
        <input type="hidden" name="direction" value="<?= $e($filters['direction']) ?>">
        <button type="submit">Filtrer</button>
    </form>

    <?php if ($products === []): ?>
        <p role="status">Aucun produit ne correspond à ces critères.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('name')) ?>">Produit</a></th>
                        <th><a href="<?= $e($sortUrl('reference')) ?>">Référence</a></th>
                        <th><a href="<?= $e($sortUrl('category')) ?>">Catégorie</a></th>
                        <th><a href="<?= $e($sortUrl('price')) ?>">Prix</a></th>
                        <th><a href="<?= $e($sortUrl('stock')) ?>">Stock</a></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td><a href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>">
                                <?= $e($product['name']) ?></a></td>
                            <td><?= $e($product['reference']) ?></td>
                            <td><?= $e($product['category']) ?></td>
                            <td><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</td>
                            <td><?= (int) $product['stock'] ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= $e($pageUrl($page - 1)) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= $e($pageUrl($page + 1)) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
