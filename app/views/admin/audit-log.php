<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Journal</p>
<section class="card">
    <h1>Journal des actions</h1>
    <form method="get" action="<?= $e($base_url) ?>admin/journal" class="filter-form">
        <label for="action">Action</label>
        <select id="action" name="action">
            <option value="">Toutes</option>
            <?php foreach ($actions as $action): ?>
                <option value="<?= $e($action['action']) ?>" <?= $filters['action'] === $action['action'] ? 'selected' : '' ?>>
                    <?= $e($action['action']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="user_id">Utilisateur</label>
        <select id="user_id" name="user_id">
            <option value="">Tous</option>
            <?php foreach ($users as $user): ?>
                <option value="<?= (int) $user['id'] ?>" <?= $filters['user_id'] === (int) $user['id'] ? 'selected' : '' ?>>
                    <?= $e($user['name']) ?>
                </option>
            <?php endforeach; ?>
        </select>

        <label for="date_from">Du</label>
        <input id="date_from" name="date_from" type="date" value="<?= $e($filters['date_from']) ?>">
        <?php if (isset($errors['date_from'])): ?><p class="form-error"><?= $e($errors['date_from']) ?></p><?php endif; ?>

        <label for="date_to">Au</label>
        <input id="date_to" name="date_to" type="date" value="<?= $e($filters['date_to']) ?>">
        <?php if (isset($errors['date_to'])): ?><p class="form-error"><?= $e($errors['date_to']) ?></p><?php endif; ?>

        <?php if (isset($errors['user_id'])): ?><p class="form-error"><?= $e($errors['user_id']) ?></p><?php endif; ?>
        <button type="submit">Filtrer</button>
    </form>

    <p><?= (int) $total ?> action(s)</p>
    <?php if ($entries === []): ?>
        <p role="status">Aucune action ne correspond à ces filtres.</p>
    <?php else: ?>
        <div class="table-wrap">
            <table>
                <thead><tr><th>Date (UTC)</th><th>Utilisateur</th><th>Action</th><th>Élément</th><th></th></tr></thead>
                <tbody>
                    <?php foreach ($entries as $entry): ?>
                        <tr>
                            <td><?= $e($entry['created_at']) ?></td>
                            <td><?= $e($entry['actor_name'] ?? 'Anonyme') ?></td>
                            <td><?= $e($entry['action']) ?></td>
                            <td><?= $e($entry['entity']) ?><?= $entry['entity_id'] === null ? '' : ' #' . (int) $entry['entity_id'] ?></td>
                            <td><a href="<?= $e($base_url) ?>admin/journal/<?= (int) $entry['id'] ?>">Détail</a></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>

    <nav aria-label="Pagination du journal">
        <?php if ($page > 1): ?>
            <a href="<?= $e($base_url) ?>admin/journal?<?= $e($query) ?>&amp;page=<?= $page - 1 ?>">Précédent</a>
        <?php endif; ?>
        <span>Page <?= (int) $page ?> sur <?= (int) $pages ?></span>
        <?php if ($page < $pages): ?>
            <a href="<?= $e($base_url) ?>admin/journal?<?= $e($query) ?>&amp;page=<?= $page + 1 ?>">Suivant</a>
        <?php endif; ?>
    </nav>
</section>
