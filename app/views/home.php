<?php
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$featured = $products[0] ?? null;
$featuredImage = trim((string) ($featured['image_url'] ?? ''));
$featuredScheme = strtolower((string) parse_url($featuredImage, PHP_URL_SCHEME));
$hasFeaturedImage = $featuredImage !== ''
    && filter_var($featuredImage, FILTER_VALIDATE_URL) !== false
    && in_array($featuredScheme, ['http', 'https'], true);
?>
<section class="home-hero" aria-labelledby="hero-title">
    <div class="hero-copy">
        <p class="eyebrow"><span class="eyebrow-mark"></span> Sélection technique · <?= date('Y') ?></p>
        <h1 id="hero-title">La technologie,<br><em>sans le bruit.</em></h1>
        <p class="hero-description">Des outils choisis pour leur fonction. Du matériel fiable, pensé pour durer.</p>
        <a class="btn" href="<?= $e($base_url) ?>products">Explorer le catalogue <span aria-hidden="true">↗</span></a>
        <span class="hero-index">01 — ESSENTIELS DU QUOTIDIEN</span>
    </div>
    <?php if ($featured !== null): ?>
        <a class="hero-product" href="<?= $e($base_url) ?>products/<?= (int) $featured['id'] ?>"
            aria-label="Découvrir <?= $e($featured['name']) ?>">
            <div class="hero-image">
                <img src="<?= $e($hasFeaturedImage ? $featuredImage : $base_url . 'images/product-placeholder.svg') ?>"
                    data-fallback="<?= $e($base_url) ?>images/product-placeholder.svg"
                    alt="<?= $e($featured['name']) ?>">
                <span class="hero-image-index">TS / 001</span>
            </div>
            <div class="hero-product-caption">
                <span><?= $e(($featured['brand'] ?? '') ?: $featured['category']) ?> / <?= $e($featured['name']) ?></span>
                <span><?= number_format((int) $featured['price'], 0, ',', ' ') ?> Ar <span aria-hidden="true">↗</span></span>
            </div>
        </a>
    <?php else: ?>
        <div class="hero-product hero-empty">
            <div class="hero-empty-mark" aria-hidden="true">T.</div>
            <span>Objets utiles. Choix précis.</span>
        </div>
    <?php endif; ?>
</section>

<section class="section-block featured-section" aria-labelledby="featured-title">
    <div class="section-heading">
        <div>
            <p class="eyebrow">01 / Sélection</p>
            <h2 id="featured-title">À découvrir</h2>
        </div>
        <a class="text-link" href="<?= $e($base_url) ?>products">Tout le catalogue <span aria-hidden="true">↗</span></a>
    </div>
    <?php if (!$dbOk): ?>
        <p class="empty-state" role="status">Les produits ne sont pas disponibles pour le moment.</p>
    <?php elseif ($products === []): ?>
        <p class="empty-state" role="status">Aucun produit disponible pour le moment.</p>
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
                    <a class="product-image" href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>">
                        <img src="<?= $e($hasImage ? $imageUrl : $base_url . 'images/product-placeholder.svg') ?>"
                            data-fallback="<?= $e($base_url) ?>images/product-placeholder.svg"
                            alt="<?= $e($product['name']) ?>" loading="lazy">
                        <span class="product-image-index">TS / <?= str_pad((string) $product['id'], 3, '0', STR_PAD_LEFT) ?></span>
                    </a>
                    <div class="product-content">
                        <div class="product-card-top">
                            <p class="product-category"><?= $e($product['category']) ?></p>
                            <span class="product-stock <?= (int) $product['stock'] > 0 ? 'in-stock' : 'out-of-stock' ?>">
                                <?= (int) $product['stock'] > 0 ? 'Disponible' : 'Épuisé' ?>
                            </span>
                        </div>
                        <h3><a href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>"><?= $e($product['name']) ?></a></h3>
                        <div class="product-card-bottom">
                            <p><?= $e(($product['brand'] ?? '') ?: $product['reference']) ?></p>
                            <p class="product-price"><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</p>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<section class="manifesto-band">
    <p class="eyebrow">TECHSTOCK / NOTRE APPROCHE</p>
    <p>La bonne technologie ne demande pas votre attention.<br><strong>Elle vous la rend.</strong></p>
    <a class="text-link" href="<?= $e($base_url) ?>products">Trouver l’essentiel <span aria-hidden="true">↗</span></a>
</section>
