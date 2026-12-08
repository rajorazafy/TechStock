<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="card auth-card">
    <h1>Mot de passe oublié</h1>

    <?php if (isset($notice) && $notice !== null): ?>
        <p class="form-notice" role="status"><?= $e($notice) ?></p>
    <?php endif; ?>

    <?php if (isset($reset_url) && is_string($reset_url) && $reset_url !== ''): ?>
        <p><a href="<?= $e($reset_url) ?>">Réinitialiser mon mot de passe</a></p>
    <?php endif; ?>

    <form method="post" action="<?= $e($base_url) ?>forgot-password" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required
            value="<?= $e($email ?? '') ?>">

        <button type="submit">Continuer</button>
    </form>

    <p><a href="<?= $e($base_url) ?>login">Retour à la connexion</a></p>
</section>
