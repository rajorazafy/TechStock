<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<p class="breadcrumb"><a href="<?= $e($base_url) ?>">Accueil</a> / Mon profil</p>
<section class="card auth-card">
    <h1>Mon profil</h1>
    <form method="post" action="<?= $e($base_url) ?>account" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <label for="name">Nom</label>
        <input id="name" name="name" maxlength="100" required value="<?= $e($values['name'] ?? '') ?>">
        <?php if (isset($errors['name'])): ?><p class="form-error"><?= $e($errors['name']) ?></p><?php endif; ?>

        <label for="phone">Téléphone</label>
        <input id="phone" name="phone" type="tel" maxlength="16" required value="<?= $e($values['phone'] ?? '') ?>">
        <?php if (isset($errors['phone'])): ?><p class="form-error"><?= $e($errors['phone']) ?></p><?php endif; ?>

        <label for="address">Adresse</label>
        <input id="address" name="address" maxlength="200" value="<?= $e($values['address'] ?? '') ?>">
        <?php if (isset($errors['address'])): ?><p class="form-error"><?= $e($errors['address']) ?></p><?php endif; ?>

        <h2>Changer le mot de passe (facultatif)</h2>
        <label for="current_password">Mot de passe actuel</label>
        <input id="current_password" name="current_password" type="password" autocomplete="current-password">
        <?php if (isset($errors['current_password'])): ?><p class="form-error"><?= $e($errors['current_password']) ?></p><?php endif; ?>

        <label for="new_password">Nouveau mot de passe</label>
        <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8">
        <?php if (isset($errors['new_password'])): ?><p class="form-error"><?= $e($errors['new_password']) ?></p><?php endif; ?>

        <label for="password_confirmation">Confirmer le nouveau mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password">
        <?php if (isset($errors['password_confirmation'])): ?><p class="form-error"><?= $e($errors['password_confirmation']) ?></p><?php endif; ?>

        <button type="submit">Enregistrer</button>
    </form>

    <h2>Adresse e-mail</h2>
    <p>Adresse actuelle : <strong><?= $e($values['email'] ?? '') ?></strong>
        — <?= !empty($values['email_verified_at']) ? 'vérifiée' : 'à vérifier' ?></p>
    <?php if (!empty($values['pending_email'])): ?>
        <p>Nouvelle adresse en attente de confirmation : <strong><?= $e($values['pending_email']) ?></strong></p>
    <?php endif; ?>
    <?php if (empty($values['email_verified_at']) || !empty($values['pending_email'])): ?>
        <form method="post" action="<?= $e($base_url) ?>verification/resend" class="auth-form">
            <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
            <button type="submit">Renvoyer le lien de confirmation</button>
        </form>
    <?php endif; ?>
    <form method="post" action="<?= $e($base_url) ?>profile/email" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">
        <label for="new_email">Nouvelle adresse e-mail</label>
        <input id="new_email" name="email" type="email" autocomplete="email" maxlength="254" required>
        <label for="email_current_password">Mot de passe actuel</label>
        <input id="email_current_password" name="current_password" type="password"
            autocomplete="current-password" required>
        <button type="submit">Demander le changement d’adresse</button>
    </form>
</section>
