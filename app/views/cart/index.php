<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Panier</p>
<section class="card">
    <h1>Mon panier</h1>
    <?php if ($items === []): ?>
        <p role="status">Votre panier est vide.</p>
        <p><a class="btn" href="<?= $e($base_url) ?>products">Voir le catalogue</a></p>
    <?php else: ?>
        <form method="post" action="<?= $e($base_url) ?>cart/update">
            <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
            <div class="table-wrap">
                <table>
                    <thead>
                        <tr><th>Produit</th><th>Prix</th><th>Quantité</th><th>Total</th><th>Action</th></tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <?php if ($item['product'] === null): ?>
                                    <td>Produit indisponible</td><td>—</td><td><?= (int) $item['quantity'] ?></td><td>—</td>
                                <?php else: ?>
                                    <td>
                                        <a href="<?= $e($base_url) ?>products/<?= (int) $item['id'] ?>">
                                            <?= $e($item['product']['name']) ?></a>
                                    </td>
                                    <td><?= number_format((int) $item['product']['price'], 0, ',', ' ') ?> Ar</td>
                                    <td>
                                        <input aria-label="Quantité de <?= $e($item['product']['name']) ?>"
                                            type="number" name="items[<?= (int) $item['id'] ?>]" min="1"
                                            max="<?= min(10000, (int) $item['product']['stock']) ?>"
                                            value="<?= (int) $item['quantity'] ?>" required>
                                        <?php if ((int) $item['quantity'] > (int) $item['product']['stock']): ?>
                                            <span class="form-error">Stock disponible : <?= (int) $item['product']['stock'] ?></span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= number_format((int) $item['line_total'], 0, ',', ' ') ?> Ar</td>
                                <?php endif; ?>
                                <td>
                                    <button class="btn-secondary" type="submit" form="remove-<?= (int) $item['id'] ?>">
                                        Retirer
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><th colspan="3">Total</th><th><?= number_format($total, 0, ',', ' ') ?> Ar</th><th></th></tr>
                    </tfoot>
                </table>
            </div>
            <button type="submit">Mettre à jour le panier</button>
        </form>

        <?php foreach ($items as $item): ?>
            <form id="remove-<?= (int) $item['id'] ?>" method="post" action="<?= $e($base_url) ?>cart/remove">
                <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                <input type="hidden" name="product_id" value="<?= (int) $item['id'] ?>">
            </form>
        <?php endforeach; ?>

        <?php if ($canCheckout): ?>
            <p><a class="btn" href="<?= $e($base_url) ?>checkout">Passer à la commande</a></p>
        <?php else: ?>
            <p class="form-error" role="alert">Retirez les produits indisponibles avant de commander.</p>
        <?php endif; ?>
    <?php endif; ?>
</section>
