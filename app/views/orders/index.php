<?php
$e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
$sortUrl = static function (string $column) use ($base_url, $filters): string {
    $direction = $filters['sort'] === $column && $filters['direction'] === 'asc' ? 'desc' : 'asc';
    return $base_url . 'orders?' . http_build_query(array_merge($filters, [
        'sort' => $column,
        'direction' => $direction,
        'page' => 1,
    ]));
};
$pageUrl = static function (int $number) use ($base_url, $filters): string {
    return $base_url . 'orders?' . http_build_query(array_merge($filters, ['page' => $number]));
};
$statusLabels = [
    'pending' => 'En attente',
    'paid' => 'Payée',
    'cancelled' => 'Annulée',
];
?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Commandes</p>
<section class="card">
    <h1>Commandes (<?= (int) $total ?>)</h1>
    <?php if ($canManageAll): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>orders/create">Nouvelle commande</a></p>
    <?php else: ?>
        <p><a class="btn" href="<?= $e($base_url) ?>cart">Voir mon panier</a></p>
    <?php endif; ?>

    <form method="get" action="<?= $e($base_url) ?>orders" class="filter-form" data-debounce-search>
        <label for="order-search">Recherche (numéro, client, produit)</label>
        <input id="order-search" name="q" type="search" maxlength="80"
            value="<?= $e($filters['q']) ?>" data-search-input>
        <label for="order-status">Statut</label>
        <select id="order-status" name="status">
            <option value="">Tous les statuts</option>
            <?php foreach ($statusLabels as $value => $label): ?>
                <option value="<?= $e($value) ?>" <?= $filters['status'] === $value ? 'selected' : '' ?>>
                    <?= $e($label) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <label for="date-from">Du</label>
        <input id="date-from" type="date" name="date_from" value="<?= $e($filters['date_from']) ?>">
        <?php if (isset($filterErrors['date_from'])): ?>
            <span class="form-error" role="alert"><?= $e($filterErrors['date_from']) ?></span>
        <?php endif; ?>
        <label for="date-to">Au</label>
        <input id="date-to" type="date" name="date_to" value="<?= $e($filters['date_to']) ?>">
        <?php if (isset($filterErrors['date_to'])): ?>
            <span class="form-error" role="alert"><?= $e($filterErrors['date_to']) ?></span>
        <?php endif; ?>
        <input type="hidden" name="sort" value="<?= $e($filters['sort']) ?>">
        <input type="hidden" name="direction" value="<?= $e($filters['direction']) ?>">
        <button type="submit">Filtrer</button>
    </form>

    <?php if ($orders === []): ?>
        <p role="status">Aucune commande ne correspond à ces critères.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th><a href="<?= $e($sortUrl('id')) ?>">N°</a></th>
                        <th><a href="<?= $e($sortUrl('created_at')) ?>">Date</a></th>
                        <?php if ($canManageAll): ?><th><a href="<?= $e($sortUrl('creator')) ?>">Créée par</a></th><?php endif; ?>
                        <th><a href="<?= $e($sortUrl('customer')) ?>">Client</a></th>
                        <th><a href="<?= $e($sortUrl('lines')) ?>">Lignes</a></th>
                        <th><a href="<?= $e($sortUrl('total')) ?>">Total</a></th>
                        <th><a href="<?= $e($sortUrl('status')) ?>">Statut</a></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td><a href="<?= $e($base_url) ?>orders/<?= (int) $order['id'] ?>">
                                #<?= (int) $order['id'] ?></a></td>
                            <td><?= $e(date('d/m/Y H:i', (int) strtotime($order['created_at'] . ' UTC'))) ?></td>
                            <?php if ($canManageAll): ?><td><?= $e($order['creator']) ?></td><?php endif; ?>
                            <td><?= $e($order['customer']) ?></td>
                            <td><?= (int) $order['line_count'] ?></td>
                            <td><?= number_format((int) $order['total_amount'], 0, ',', ' ') ?> Ar</td>
                            <td><?= $e($statusLabels[$order['status']] ?? $order['status']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?><a href="<?= $e($pageUrl($page - 1)) ?>">Précédent</a><?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
            <?php if ($page < $pages): ?><a href="<?= $e($pageUrl($page + 1)) ?>">Suivant</a><?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
