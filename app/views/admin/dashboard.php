<section class="card">
    <h1>Back-office</h1>
    <h2>Commandes</h2>
    <ul class="dashboard-stats">
        <?php foreach ($statusLabels as $status => $label): ?>
            <li><?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?> :
                <strong><?= (int) ($statusCounts[$status] ?? 0) ?></strong>
            </li>
        <?php endforeach; ?>
    </ul>
    <p>Chiffre d’affaires payé sur les 30 derniers jours :
        <strong><?= number_format($revenue, 0, ',', ' ') ?> Ar</strong>
    </p>

    <h2>Stock faible (5 unités ou moins)</h2>
    <?php if ($lowStock === []): ?>
        <p>Aucun produit en stock faible.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($lowStock as $product): ?>
                <li><?= htmlspecialchars($product['name'], ENT_QUOTES, 'UTF-8') ?> :
                    <?= (int) $product['stock'] ?> en stock</li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>

    <h2>Commandes récentes</h2>
    <?php if ($recentOrders === []): ?>
        <p>Aucune commande.</p>
    <?php else: ?>
        <ul>
            <?php foreach ($recentOrders as $order): ?>
                <li>
                    <a href="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>orders/<?= (int) $order['id'] ?>">
                        Commande #<?= (int) $order['id'] ?></a> —
                    <?= htmlspecialchars($order['customer'], ENT_QUOTES, 'UTF-8') ?>,
                    <?= htmlspecialchars($statusLabels[$order['status']] ?? $order['status'], ENT_QUOTES, 'UTF-8') ?>,
                    <?= number_format((int) $order['total_amount'], 0, ',', ' ') ?> Ar
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
