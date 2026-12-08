<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$statusLabels = [
    'draft' => 'Brouillon',
    'validated' => 'Validée',
    'delivered' => 'Livrée',
    'cancelled' => 'Annulée',
];
$isEditable = $isOwner && $order['status'] === 'draft';
$canChangeStatus = ($isOwner && $order['status'] === 'draft') || $canManageAll;
?>
<p class="breadcrumb">
    <a href="<?= $e($base_url) ?>">Accueil</a> /
    <a href="<?= $e($base_url) ?>orders">Commandes</a> / #<?= (int) $order['id'] ?>
</p>
<section class="card">
    <h1>Commande #<?= (int) $order['id'] ?></h1>
    <dl>
        <dt>Client</dt><dd><?= $e($order['customer']) ?></dd>
        <?php if ($canManageAll): ?><dt>Créée par</dt><dd><?= $e($order['creator']) ?></dd><?php endif; ?>
        <dt>Créée le</dt>
        <dd><?= $e(date('d/m/Y H:i', (int) strtotime($order['created_at'] . ' UTC'))) ?></dd>
        <dt>Statut</dt><dd><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></dd>
    </dl>

    <?php if ($lines === []): ?>
        <p>Cette commande ne contient aucune ligne.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Produit</th><th>Quantité</th><th>Prix unitaire</th><th>Total ligne</th></tr></thead>
                <tbody>
                    <?php foreach ($lines as $line): ?>
                        <tr>
                            <td><?= $e($line['name']) ?> (<?= $e($line['reference']) ?>)</td>
                            <td><?= (int) $line['quantity'] ?></td>
                            <td><?= number_format((int) $line['unit_price'], 0, ',', ' ') ?> Ar</td>
                            <td><?= number_format((int) $line['line_total'], 0, ',', ' ') ?> Ar</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot><tr><th colspan="3">Total commande</th><th><?= number_format($totalAmount, 0, ',', ' ') ?> Ar</th></tr></tfoot>
            </table>
        </div>
    <?php endif; ?>

    <?php if ($isEditable): ?>
        <p><a class="btn btn-secondary" href="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>/edit">Modifier le brouillon</a></p>
    <?php endif; ?>
    <?php if ($canChangeStatus): ?>
        <?php if ($order['status'] === 'draft'): ?>
            <form method="post" action="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>/status" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                <input type="hidden" name="status" value="validated">
                <button type="submit">Valider la commande</button>
            </form>
            <form method="post" action="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>/status" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="danger">Annuler la commande</button>
            </form>
        <?php elseif ($canManageAll && $order['status'] === 'validated'): ?>
            <form method="post" action="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>/status" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                <input type="hidden" name="status" value="delivered">
                <button type="submit">Marquer comme livrée</button>
            </form>
            <form method="post" action="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>/status" class="inline-form">
                <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                <input type="hidden" name="status" value="cancelled">
                <button type="submit" class="danger">Annuler la commande</button>
            </form>
        <?php endif; ?>
    <?php endif; ?>
</section>
