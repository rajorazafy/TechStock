<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$editing = $id !== null;
$action = $base_url . ($editing ? 'orders/' . (int) $id : 'orders');
$lines = $values['lines'] === [] ? [['product_id' => '', 'quantity' => '1']] : $values['lines'];
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>orders">Commandes</a> /
    <?= $editing ? 'Modifier' : 'Nouvelle commande' ?>
</p>
<section class="card">
    <h1><?= $editing ? 'Modifier la commande #' . (int) $id : 'Nouvelle commande' ?></h1>
    <form method="post" action="<?= $e($action) ?>" class="auth-form" data-order-form>
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <?php if ($canManageAll): ?>
            <label for="customer_id">Client</label>
            <select id="customer_id" name="customer_id" required>
                <option value="">Choisir un client</option>
                <?php foreach ($customers as $customer): ?>
                    <option value="<?= (int) $customer['id'] ?>"
                        <?= (string) $customer['id'] === $values['customer_id'] ? 'selected' : '' ?>>
                        <?= $e($customer['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php elseif ($linkedCustomer !== null): ?>
            <p>Client associé à votre compte : <strong><?= $e($linkedCustomer['name']) ?></strong></p>
        <?php else: ?>
            <p class="form-error" role="alert">
                Aucune fiche client n’est associée à votre compte. Contactez un administrateur.
            </p>
        <?php endif; ?>
        <?php if (isset($errors['customer_id'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['customer_id']) ?></p>
        <?php endif; ?>

        <h2>Produits</h2>
        <?php if (isset($errors['lines'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['lines']) ?></p>
        <?php endif; ?>
        <div class="order-lines" data-order-lines>
            <?php foreach ($lines as $line): ?>
                <div class="order-line">
                    <label>Produit
                        <select name="product_id[]" required>
                            <option value="">Choisir un produit</option>
                            <?php foreach ($products as $product): ?>
                                <option value="<?= (int) $product['id'] ?>"
                                    <?= (string) $product['id'] === $line['product_id'] ? 'selected' : '' ?>>
                                    <?= $e($product['name']) ?> (<?= $e($product['reference']) ?>) —
                                    <?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar,
                                    stock <?= (int) $product['stock'] ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <label>Quantité
                        <input type="number" name="quantity[]" min="1" max="10000" required
                            value="<?= $e($line['quantity']) ?>">
                    </label>
                    <button class="btn-secondary" type="button" data-remove-order-line>Retirer</button>
                </div>
            <?php endforeach; ?>
        </div>
        <template id="order-line-template">
            <div class="order-line">
                <label>Produit
                    <select name="product_id[]" required>
                        <option value="">Choisir un produit</option>
                        <?php foreach ($products as $product): ?>
                            <option value="<?= (int) $product['id'] ?>">
                                <?= $e($product['name']) ?> (<?= $e($product['reference']) ?>) —
                                <?= number_format((int) $product['price'], 0, ',', ' ') ?> Ar,
                                stock <?= (int) $product['stock'] ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Quantité <input type="number" name="quantity[]" min="1" max="10000" required value="1"></label>
                <button class="btn-secondary" type="button" data-remove-order-line>Retirer</button>
            </div>
        </template>
        <button class="btn-secondary" type="button" data-add-order-line>Ajouter une ligne</button>
        <button type="submit">Enregistrer le brouillon</button>
    </form>
    <p><a href="<?= $e($base_url) ?>orders">Annuler</a></p>
</section>
