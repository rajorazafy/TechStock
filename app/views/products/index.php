<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sortUrl = static function (string $column) use ($base_url, $filters): string {
    if ($column === 'newest') {
        $direction = $filters['sort'] === $column && $filters['direction'] === 'desc' ? 'asc' : 'desc';
    } else {
        $direction = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
    }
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
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Catalogue</p>
<section class="card">
    <h1>Catalogue (<?= (int) $total ?>)</h1>
    <?php if ($canManage): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>products/create">Nouveau produit</a></p>
        <p><a class="btn btn-secondary" href="<?= $e($base_url) ?>admin/categories">Gérer les catégories</a></p>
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
                        <th><a href="<?= $e($sortUrl('newest')) ?>">Nouveauté</a></th>
                        <?php if ($canManage): ?><th>Actions</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($products as $product): ?>
                        <tr>
                            <td class="product-table-name">
                                <?php
                                $imageUrl = trim((string) ($product['image_url'] ?? ''));
                                $imageScheme = strtolower((string) parse_url($imageUrl, PHP_URL_SCHEME));
                                $hasImage = $imageUrl !== ''
                                    && filter_var($imageUrl, FILTER_VALIDATE_URL) !== false
                                    && in_array($imageScheme, ['http', 'https'], true);
                                ?>
                                <img class="product-thumbnail"
                                    src="<?= $e($hasImage ? $imageUrl : $base_url . 'images/product-placeholder.svg') ?>"
                                    data-fallback="<?= $e($base_url) ?>images/product-placeholder.svg"
                                    alt="" loading="lazy">
                                <a href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>">
                                    <?= $e($product['name']) ?></a>
                            </td>
                            <td><?= $e($product['reference']) ?></td>
                            <td><?= $e($product['category']) ?></td>
                            <td><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</td>
                            <td><?= (int) $product['stock'] ?></td>
                            <td><?= $e($product['created_at']) ?></td>
                            <?php if ($canManage): ?>
                                <td>
                                    <a href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>/edit">Modifier</a>
                                    <form method="post"
                                        action="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>/archive"
                                        class="inline-form">
                                        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                                        <button type="submit" class="danger">Archiver</button>
                                    </form>
                                </td>
                            <?php endif; ?>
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
