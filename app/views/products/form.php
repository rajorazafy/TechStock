<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$editing = $id !== null;
$action = $base_url . ($editing ? 'products/' . (int) $id : 'products');
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>products">Produits</a> /
    <?= $editing ? 'Modifier le produit' : 'Nouveau produit' ?>
</p>
<section class="card auth-card">
    <h1><?= $editing ? 'Modifier le produit' : 'Nouveau produit' ?></h1>
    <form method="post" action="<?= $e($action) ?>" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">

        <label for="name">Nom</label>
        <input id="name" name="name" maxlength="120" required value="<?= $e($values['name']) ?>">
        <?php if (isset($errors['name'])): ?><p class="form-error" role="alert"><?= $e($errors['name']) ?></p><?php endif; ?>

        <label for="description">Description</label>
        <textarea id="description" name="description" maxlength="2000" rows="5"><?= $e($values['description']) ?></textarea>
        <?php if (isset($errors['description'])): ?><p class="form-error" role="alert"><?= $e($errors['description']) ?></p><?php endif; ?>

        <label for="reference">Référence</label>
        <input id="reference" name="reference" maxlength="50" required value="<?= $e($values['reference']) ?>">
        <?php if (isset($errors['reference'])): ?><p class="form-error" role="alert"><?= $e($errors['reference']) ?></p><?php endif; ?>

        <label for="category_id">Catégorie</label>
        <select id="category_id" name="category_id" required>
            <option value="">Choisir une catégorie</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['id'] ?>"
                    <?= (string) $category['id'] === $values['category_id'] ? 'selected' : '' ?>>
                    <?= $e($category['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <?php if (isset($errors['category_id'])): ?><p class="form-error" role="alert"><?= $e($errors['category_id']) ?></p><?php endif; ?>

        <label for="brand">Marque (facultative)</label>
        <input id="brand" name="brand" maxlength="80" value="<?= $e($values['brand']) ?>">
        <?php if (isset($errors['brand'])): ?><p class="form-error" role="alert"><?= $e($errors['brand']) ?></p><?php endif; ?>

        <label for="price">Prix (Ar)</label>
        <input id="price" name="price" type="number" min="1" step="1" required value="<?= $e($values['price']) ?>">
        <?php if (isset($errors['price'])): ?><p class="form-error" role="alert"><?= $e($errors['price']) ?></p><?php endif; ?>

        <label for="stock">Stock</label>
        <input id="stock" name="stock" type="number" min="0" step="1" required value="<?= $e($values['stock']) ?>">
        <?php if (isset($errors['stock'])): ?><p class="form-error" role="alert"><?= $e($errors['stock']) ?></p><?php endif; ?>

        <label for="warranty_months">Garantie (mois)</label>
        <input id="warranty_months" name="warranty_months" type="number" min="0" max="120" step="1" required
            value="<?= $e($values['warranty_months']) ?>">
        <?php if (isset($errors['warranty_months'])): ?><p class="form-error" role="alert"><?= $e($errors['warranty_months']) ?></p><?php endif; ?>

        <label for="image_url">URL d’image HTTP ou HTTPS (facultative)</label>
        <input id="image_url" name="image_url" type="url" value="<?= $e($values['image_url']) ?>">
        <?php if (isset($errors['image_url'])): ?><p class="form-error" role="alert"><?= $e($errors['image_url']) ?></p><?php endif; ?>

        <button type="submit">Enregistrer</button>
    </form>
    <p><a href="<?= $e($base_url) ?>products">Annuler</a></p>
</section>
