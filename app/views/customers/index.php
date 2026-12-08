<?php
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$canCreate = in_array($auth_role, $permissions['customers.create'], true);
?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Clients</p>
<section class="card">
    <h1>Clients (<?= (int) $total ?>)</h1>

    <?php if ($canCreate): ?>
        <p><a class="btn" href="<?= $e($base_url) ?>customers/create">Nouveau client</a></p>
    <?php endif; ?>

    <?php if ($customers === []): ?>
        <p>Aucun client pour le moment.
            <?= $canCreate ? 'Cliquez sur « Nouveau client » pour en ajouter un.' : '' ?></p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr><th>Nom</th><th>Téléphone</th><th>Adresse</th></tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr>
                            <td>
                                <a href="<?= $e($base_url) ?>customers/<?= (int) $customer['id'] ?>">
                                    <?= $e($customer['name']) ?>
                                </a>
                            </td>
                            <td><?= $e($customer['phone']) ?></td>
                            <td><?= $e($customer['address']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <nav class="pagination" aria-label="Pagination">
            <?php if ($page > 1): ?>
                <a href="<?= $e($base_url) ?>customers?page=<?= $page - 1 ?>">Précédent</a>
            <?php endif; ?>
            <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
            <?php if ($page < $pages): ?>
                <a href="<?= $e($base_url) ?>customers?page=<?= $page + 1 ?>">Suivant</a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>
</section>
