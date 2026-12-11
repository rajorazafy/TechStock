<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>cart">Panier</a> / Confirmation
</p>
<section class="card">
    <h1>Confirmer la commande</h1>
    <h2>Coordonnées du client</h2>
    <p>
        <?= $e($customer['name']) ?> —
        <?= $e($customer['phone']) ?><br>
        <?= $e($customer['address'] ?? '') ?>
    </p>
    <h2>Articles</h2>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Total</th></tr></thead>
            <tbody>
                <?php foreach ($items as $item): ?>
                    <tr>
                        <td><?= $e($item['product']['name']) ?></td>
                        <td><?= (int) $item['quantity'] ?></td>
                        <td><?= number_format((int) $item['product']['price'], 0, ',', ' ') ?> Ar</td>
                        <td><?= number_format((int) $item['line_total'], 0, ',', ' ') ?> Ar</td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot><tr><th colspan="3">Total</th><th><?= number_format($total, 0, ',', ' ') ?> Ar</th></tr></tfoot>
        </table>
    </div>
    <p>La commande sera créée en attente et le stock réservé. Aucun paiement en ligne n’est effectué.</p>
    <form method="post" action="<?= $e($base_url) ?>orders">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <button type="submit">Confirmer la commande</button>
    </form>
    <p><a href="<?= $e($base_url) ?>cart">Retour au panier</a></p>
</section>
