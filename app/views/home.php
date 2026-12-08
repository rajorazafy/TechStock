<?php $e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8'); ?>
<div class="card">
    <h1>Bienvenue sur TechStock</h1>
    <p>Découvrez notre sélection de produits technologiques.</p>
    <p class="muted">
        Environnement : <code><?= $e($env) ?></code>
        · Debug : <code><?= $debug ? 'oui' : 'non' ?></code>
    </p>
</div>
<div class="card">
    <h2>Base de données</h2>
    <?php if ($dbOk): ?>
        <p>SQLite connectée : <?= (int) $customers ?> client(s).</p>
    <?php else: ?>
        <p>Base absente. Lancer <code>composer db:init</code>.</p>
    <?php endif; ?>
</div>
<section class="products-section">
    <h2>Produits</h2>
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
                    && strtolower((string) $imageScheme) === 'https';
                ?>
                <article class="product-card">
                    <div class="product-image">
                        <?php if ($hasImage): ?>
                            <img src="<?= $e($imageUrl) ?>" alt="<?= $e($product['name']) ?>" loading="lazy">
                        <?php else: ?>
                            <span>Image indisponible</span>
                        <?php endif; ?>
                    </div>
                    <div class="product-content">
                        <p class="product-category"><?= $e($product['category']) ?></p>
                        <h3><?= $e($product['name']) ?></h3>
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
