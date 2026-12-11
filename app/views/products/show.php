<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$canManage = in_array($auth_role, $permissions['products.manage'], true);
$imageUrl = trim((string) ($product['image_url'] ?? ''));
$imageScheme = strtolower((string) parse_url($imageUrl, PHP_URL_SCHEME));
$hasImage = $imageUrl !== ''
    && filter_var($imageUrl, FILTER_VALIDATE_URL) !== false
    && in_array($imageScheme, ['http', 'https'], true);
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>products">Produits</a> / <?= $e($product['name']) ?>
</p>
<section class="card">
    <h1><?= $e($product['name']) ?></h1>
    <div class="product-detail-image">
        <img src="<?= $e($hasImage ? $imageUrl : $base_url . 'images/product-placeholder.svg') ?>"
            data-fallback="<?= $e($base_url) ?>images/product-placeholder.svg"
            alt="<?= $e($product['name']) ?>">
    </div>
    <p><?= nl2br($e($product['description'] ?? '')) ?></p>
    <dl>
        <dt>Catégorie</dt><dd><?= $e($product['category']) ?></dd>
        <dt>Référence</dt><dd><?= $e($product['reference']) ?></dd>
        <dt>Marque</dt><dd><?= $product['brand'] ? $e($product['brand']) : 'Non renseignée' ?></dd>
        <dt>Prix</dt><dd><?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar</dd>
        <dt>Stock</dt><dd><?= (int) $product['stock'] ?></dd>
        <dt>Garantie</dt><dd><?= (int) $product['warranty_months'] ?> mois</dd>
    </dl>
    <?php if ((int) $product['stock'] > 0 && empty($auth_user_id)): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>login?next=<?= rawurlencode('products/' . (int) $product['id']) ?>">
            Se connecter pour ajouter au panier</a></p>
    <?php elseif ((int) $product['stock'] > 0 && $auth_role === 'user'): ?>
        <form method="post" action="<?= $e($base_url) ?>cart/add" class="inline-form">
            <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
            <input type="hidden" name="product_id" value="<?= (int) $product['id'] ?>">
            <label>Quantité
                <input type="number" name="quantity" min="1"
                    max="<?= min(10000, (int) $product['stock']) ?>" value="1" required>
            </label>
            <button type="submit">Ajouter au panier</button>
        </form>
    <?php elseif ((int) $product['stock'] < 1): ?>
        <p class="form-error">Ce produit est en rupture de stock.</p>
    <?php endif; ?>
    <?php if ($canManage): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>/edit">Modifier</a></p>
        <form method="post" action="<?= $e($base_url) ?>products/<?= (int) $product['id'] ?>/archive">
            <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
            <button type="submit" class="danger">Archiver ce produit</button>
        </form>
    <?php endif; ?>
</section>
