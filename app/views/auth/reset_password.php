<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="card auth-card">
    <h1>Réinitialiser le mot de passe</h1>

    <?php if (empty($valid)): ?>
        <p class="form-error" role="alert">
            Ce lien est invalide, expiré ou a déjà été utilisé.
        </p>
        <p><a href="<?= $e($base_url) ?>forgot-password">Demander un nouveau lien</a></p>
    <?php else: ?>
        <?php if (isset($errors['password'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['password']) ?></p>
        <?php endif; ?>
        <?php if (isset($errors['password_confirmation'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['password_confirmation']) ?></p>
        <?php endif; ?>

        <form method="post" action="<?= $e($base_url) ?>reset-password" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
            <input type="hidden" name="token" value="<?= $e($token) ?>">

            <label for="password">Nouveau mot de passe</label>
            <input id="password" name="password" type="password" autocomplete="new-password"
                minlength="8" maxlength="4096" required>
            <button class="password-toggle" type="button" aria-controls="password" aria-pressed="false"
                data-password-toggle>
                Afficher le mot de passe
            </button>

            <label for="password_confirmation">Confirmer le mot de passe</label>
            <input id="password_confirmation" name="password_confirmation" type="password"
                autocomplete="new-password" minlength="8" maxlength="4096" required>
            <button class="password-toggle" type="button" aria-controls="password_confirmation"
                aria-pressed="false" data-password-toggle>
                Afficher la confirmation
            </button>

            <button type="submit">Enregistrer le nouveau mot de passe</button>
        </form>
    <?php endif; ?>
</section>
<?php if (!empty($valid)): ?>
    <script src="<?= $e($base_url) ?>js/password-visibility.js" defer nonce="<?= $e($csp_nonce) ?>"></script>
<?php endif; ?>
