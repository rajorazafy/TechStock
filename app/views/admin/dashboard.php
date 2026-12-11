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
    <p>Commandes créées aujourd'hui : <strong><?= (int) $todayOrderCount ?></strong></p>

    <form method="get" action="<?= htmlspecialchars($base_url, ENT_QUOTES, 'UTF-8') ?>admin/dashboard"
        class="filter-form">
        <label for="dashboard-period">Période du chiffre d'affaires</label>
        <select id="dashboard-period" name="period">
            <?php foreach ($periodOptions as $days): ?>
                <option value="<?= (int) $days ?>" <?= $period === $days ? 'selected' : '' ?>>
                    <?= (int) $days ?> jours
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Appliquer</button>
    </form>

    <p>Chiffre d’affaires des commandes payées créées sur <?= (int) $period ?> jours :
        <strong><?= number_format($revenue, 0, ',', ' ') ?> Ar</strong>
    </p>

    <h2>Évolution quotidienne des ventes</h2>
    <p>Les barres montrent le chiffre d'affaires par date de création (<?= htmlspecialchars($chartTimezoneLabel, ENT_QUOTES, 'UTF-8') ?>).</p>
    <?php if ($revenue === 0): ?>
        <p role="status">Aucune commande payée sur cette période.</p>
    <?php else: ?>
        <div class="revenue-chart" role="list" aria-label="Chiffre d'affaires quotidien">
            <?php foreach ($dailyRevenue as $day): ?>
                <div class="revenue-chart-row" role="listitem">
                    <time datetime="<?= htmlspecialchars($day['date'], ENT_QUOTES, 'UTF-8') ?>">
                        <?= htmlspecialchars($day['date'], ENT_QUOTES, 'UTF-8') ?>
                    </time>
                    <div class="revenue-chart-track" aria-hidden="true">
                        <span class="revenue-chart-bar" style="width: <?= (int) $day['barWidth'] ?>%"></span>
                    </div>
                    <strong><?= number_format((int) $day['total'], 0, ',', ' ') ?> Ar</strong>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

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
