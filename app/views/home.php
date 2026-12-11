<?php $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<section class="products-section">
    <div class="card">
        <h1>Bienvenue chez TechStock</h1>
        <p>Consultez le catalogue ou connectez-vous à votre compte.</p>
        <p>
            <a class="btn" href="<?= $e($base_url) ?>home">Entrer comme visiteur</a>
            <a class="btn btn-secondary" href="<?= $e($base_url) ?>admin/login">Connexion administrateur</a>
        </p>
    </div>
    <h2>À découvrir</h2>
    <p><a class="btn" href="<?= $e($base_url) ?>home">Voir le catalogue complet</a></p>
    <?php if (!$dbOk): ?>
        <p class="muted">Les produits ne sont pas disponibles pour le moment.</p>
    <?php elseif ($products === []): ?>
        <p class="muted">Aucun produit disponible.</p>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($products as $product): ?>
                <?php
                $imageUrl = trim((string) ($product['image_url'] ?? ''));
                $imageScheme = parse_url($imageUrl, PHP_URL_SCHEME);
                $hasImage = $imageUrl !== ''
                    && filter_var($imageUrl, FILTER_VALIDATE_URL) !== false
                    && in_array(strtolower((string) $imageScheme), ['http', 'https'], true);
                ?>
                <article class="product-card">
                    <div class="product-image">
                        <a href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>">
                            <img src="<?= $e($hasImage ? $imageUrl : $base_url . 'images/product-placeholder.svg') ?>"
                                data-fallback="<?= $e($base_url) ?>images/product-placeholder.svg"
                                alt="<?= $e($product['name']) ?>" loading="lazy">
                        </a>
                    </div>
                    <div class="product-content">
                        <p class="product-category"><?= $e($product['category']) ?></p>
                        <h3><a href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>">
                            <?= $e($product['name']) ?></a></h3>
                        <?php if (!empty($product['brand'])): ?>
                            <p><?= $e($product['brand']) ?></p>
                        <?php endif; ?>
                        <p class="product-reference">Réf. <?= $e($product['reference']) ?></p>
                        <p class="product-price"><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</p>
                        <p class="product-stock">
                            <?= (int) $product['stock'] > 0
                                ? 'En stock : ' . (int) $product['stock']
                                : 'Rupture de stock' ?>
                        </p>
                        <p class="product-warranty">
                            Garantie : <?= (int) $product['warranty_months'] ?> mois
                        </p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
