<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="card auth-card">
    <h1>Connexion</h1>

    <?php if (isset($notice) && $notice !== null): ?>
        <p class="form-notice" role="status"><?= $e($notice) ?></p>
    <?php endif; ?>
    <?php if (isset($error) && $error !== null): ?>
        <p class="form-error" role="alert"><?= $e($error) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= $e($base_url) ?>login" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <?php if (!empty($next)): ?>
            <input type="hidden" name="next" value="<?= $e($next) ?>">
        <?php endif; ?>

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required
            value="<?= $e($email ?? '') ?>" placeholder="admin@techstock.test">

        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="current-password" required>

        <button class="password-toggle" type="button" aria-controls="password" aria-pressed="false"
            data-password-toggle>
            Afficher le mot de passe
        </button>
        <button type="submit">Se connecter</button>
    </form>
    <p><a href="<?= $e($base_url) ?>forgot-password">Mot de passe oublié ?</a></p>
    <form method="post" action="<?= $e($base_url) ?>verification/resend" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <label for="verification_email">Renvoyer le lien de vérification</label>
        <input id="verification_email" name="email" type="email" autocomplete="email" maxlength="254" required>
        <button type="submit">Renvoyer le lien</button>
    </form>
    <p>Pas encore de compte ? <a href="<?= $e($base_url) ?>register">Créer un nouveau compte</a></p>
</section>
<script src="<?= $e($base_url) ?>js/password-visibility.js" defer nonce="<?= $e($csp_nonce) ?>"></script>
