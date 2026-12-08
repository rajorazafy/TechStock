<?php
$e = static fn ($v): string => htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
$canSetRole = in_array($auth_role, $permissions['accounts.role'], true);
?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Comptes</p>
<section class="card">
    <h1>Comptes utilisateurs</h1>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>État</th></tr>
            </thead>
            <tbody>
                <?php foreach ($users as $user): ?>
                    <?php
                    $isMe = (int) $user['id'] === $currentId;
                    $isActive = (int) $user['is_active'] === 1;
                    $action = $base_url . 'admin/users/' . (int) $user['id'];
                    ?>
                    <tr>
                        <td><?= $e($user['name']) ?><?= $isMe ? ' (vous)' : '' ?></td>
                        <td><?= $e($user['email']) ?></td>
                        <td>
                            <?php if ($isMe || !$canSetRole): ?>
                                <?= $e($user['role']) ?>
                            <?php else: ?>
                                <form method="post" action="<?= $e($action) ?>/role" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                                    <select name="role" aria-label="Rôle de <?= $e($user['name']) ?>">
                                        <?php foreach ($roles as $role): ?>
                                            <option value="<?= $e($role) ?>"
                                                <?= $role === $user['role'] ? 'selected' : '' ?>>
                                                <?= $e($role) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button type="submit">Changer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $isActive ? 'Actif' : 'Inactif' ?>
                            <?php if (!$isMe): ?>
                                <form method="post" action="<?= $e($action) ?>/active" class="inline-form">
                                    <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
                                    <input type="hidden" name="is_active" value="<?= $isActive ? '0' : '1' ?>">
                                    <button type="submit"><?= $isActive ? 'Désactiver' : 'Activer' ?></button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
