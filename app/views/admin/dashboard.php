<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="dashboard-page">
    <header class="page-heading">
        <div>
            <p class="eyebrow">TECHSTOCK / OPERATIONS</p>
            <h1>Tableau de bord</h1>
            <p class="page-subtitle">Vue d’ensemble de votre activité commerciale.</p>
        </div>
        <span class="date-stamp"><?= date('d.m.Y') ?></span>
    </header>

    <section class="kpi-grid" aria-label="Indicateurs clés">
        <article class="kpi-card kpi-revenue">
            <span class="kpi-label">Chiffre d’affaires <span class="kpi-period"><?= (int) $period ?> J</span></span>
            <strong><?= number_format($revenue, 0, ',', ' ') ?><small>Ar</small></strong>
            <span class="kpi-note">Commandes payées</span>
        </article>
        <article class="kpi-card">
            <span class="kpi-label">Commandes</span>
            <strong><?= number_format($orderCount, 0, ',', ' ') ?></strong>
            <span class="kpi-note"><?= (int) $todayOrderCount ?> aujourd’hui</span>
        </article>
        <article class="kpi-card">
            <span class="kpi-label">Produits actifs</span>
            <strong><?= number_format($productCount, 0, ',', ' ') ?></strong>
            <span class="kpi-note">Références au catalogue</span>
        </article>
        <article class="kpi-card">
            <span class="kpi-label">Clients</span>
            <strong><?= number_format($customerCount, 0, ',', ' ') ?></strong>
            <span class="kpi-note">Comptes non archivés</span>
        </article>
        <article class="kpi-card <?= $lowStockCount > 0 ? 'kpi-warning' : '' ?>">
            <span class="kpi-label">Stock à surveiller</span>
            <strong><?= number_format($lowStockCount, 0, ',', ' ') ?></strong>
            <span class="kpi-note">5 unités ou moins</span>
        </article>
    </section>

    <section class="dashboard-grid">
        <article class="panel revenue-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">01 / Performance</p>
                    <h2>Ventes quotidiennes</h2>
                </div>
                <form method="get" action="<?= $e($base_url) ?>admin/dashboard" class="period-control">
                    <label class="sr-only" for="dashboard-period">Période</label>
                    <select id="dashboard-period" name="period">
                        <?php foreach ($periodOptions as $days): ?>
                            <option value="<?= (int) $days ?>" <?= $period === $days ? 'selected' : '' ?>>
                                <?= (int) $days ?> jours
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit">Appliquer</button>
                </form>
            </div>
            <?php if ($revenue === 0): ?>
                <p class="empty-state" role="status">Aucune commande payée sur cette période.</p>
            <?php else: ?>
                <p class="chart-caption">Chiffre d’affaires par date de création · <?= $e($chartTimezoneLabel) ?></p>
                <div class="revenue-chart" role="list" aria-label="Chiffre d'affaires quotidien">
                    <?php foreach ($dailyRevenue as $day): ?>
                        <div class="revenue-chart-row" role="listitem">
                            <time datetime="<?= $e($day['date']) ?>"><?= $e(date('d.m', strtotime($day['date']))) ?></time>
                            <div class="revenue-chart-track" role="img"
                                aria-label="<?= $e(date('d.m.Y', strtotime($day['date']))) ?> : <?= number_format((int) $day['total'], 0, ',', ' ') ?> ariary">
                                <span class="revenue-chart-bar" style="width: <?= (int) $day['barWidth'] ?>%"></span>
                            </div>
                            <strong><?= number_format((int) $day['total'], 0, ',', ' ') ?> Ar</strong>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </article>

        <article class="panel status-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">02 / À traiter</p>
                    <h2>État des commandes</h2>
                </div>
                <a class="text-link" href="<?= $e($base_url) ?>orders">Voir tout <span aria-hidden="true">↗</span></a>
            </div>
            <ul class="status-list">
                <?php foreach ($statusLabels as $status => $label): ?>
                    <li>
                        <span class="status-name"><i class="status-dot status-<?= $e($status) ?>"></i><?= $e($label) ?></span>
                        <strong><?= (int) ($statusCounts[$status] ?? 0) ?></strong>
                    </li>
                <?php endforeach; ?>
            </ul>
            <p class="status-footnote"><?= (int) $todayOrderCount ?> nouvelle(s) commande(s) aujourd’hui</p>
        </article>

        <article class="panel orders-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">03 / Récemment</p>
                    <h2>Dernières commandes</h2>
                </div>
                <a class="text-link" href="<?= $e($base_url) ?>orders">Toutes <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($recentOrders === []): ?>
                <p class="empty-state" role="status">Aucune commande enregistrée.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr><th>Référence</th><th>Client</th><th>Statut</th><th class="numeric-cell">Total</th></tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recentOrders as $order): ?>
                                <tr>
                                    <td><a class="table-primary-link" href="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>">
                                        #<?= str_pad((string) $order['id'], 4, '0', STR_PAD_LEFT) ?></a></td>
                                    <td><?= $e($order['customer']) ?></td>
                                    <td><span class="status-tag status-tag-<?= $e($order['status']) ?>">
                                        <?= $e($statusLabels[$order['status']] ?? $order['status']) ?></span></td>
                                    <td class="numeric-cell"><?= number_format((int) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </article>

        <article class="panel inventory-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">04 / Inventaire</p>
                    <h2>Stock faible</h2>
                </div>
                <a class="text-link" href="<?= $e($base_url) ?>products">Catalogue <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($lowStock === []): ?>
                <p class="empty-state" role="status">Tous les produits ont un niveau de stock normal.</p>
            <?php else: ?>
                <ul class="inventory-list">
                    <?php foreach ($lowStock as $product): ?>
                        <li>
                            <span><?= $e($product['name']) ?></span>
                            <strong class="<?= (int) $product['stock'] < 3 ? 'stock-critical' : '' ?>">
                                <?= (int) $product['stock'] ?> <small>unités</small>
                            </strong>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?php if ($lowStockCount > count($lowStock)): ?>
                    <p class="list-overflow">+ <?= $lowStockCount - count($lowStock) ?> autre(s) produit(s) à surveiller</p>
                <?php endif; ?>
            <?php endif; ?>
        </article>

        <article class="panel compact-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">05 / Top produits</p>
                    <h2>Meilleures ventes</h2>
                </div>
            </div>
            <?php if ($bestSellers === []): ?>
                <p class="empty-state" role="status">Les meilleures ventes apparaîtront après les premières commandes.</p>
            <?php else: ?>
                <ol class="ranking-list">
                    <?php foreach ($bestSellers as $index => $product): ?>
                        <li><span class="rank-number">0<?= $index + 1 ?></span><span><?= $e($product['name']) ?></span>
                            <strong><?= (int) $product['units'] ?> <small>vendu(s)</small></strong></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </article>

        <article class="panel compact-panel">
            <div class="panel-heading">
                <div>
                    <p class="eyebrow">06 / Catalogue</p>
                    <h2>Catégories</h2>
                </div>
                <a class="text-link" href="<?= $e($base_url) ?>admin/categories">Gérer <span aria-hidden="true">↗</span></a>
            </div>
            <?php if ($categoryCounts === []): ?>
                <p class="empty-state" role="status">Aucune catégorie enregistrée.</p>
            <?php else: ?>
                <ul class="category-list">
                    <?php foreach ($categoryCounts as $category): ?>
                        <li><span><?= $e($category['name']) ?></span><strong><?= (int) $category['products'] ?></strong></li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </article>
    </section>
</section>
