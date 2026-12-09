<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="card auth-card">
    <h1>Créer un compte</h1>

    <?php if (isset($errors['form'])): ?>
        <p class="form-error" role="alert"><?= $e($errors['form']) ?></p>
    <?php endif; ?>

    <form method="post" action="<?= $e($base_url) ?>register" class="auth-form">
        <input type="hidden" name="csrf_token" value="<?= $e($auth_csrf_token) ?>">

        <label for="name">Nom complet</label>
        <input id="name" name="name" type="text" autocomplete="name" required
            value="<?= $e($values['name'] ?? '') ?>">
        <?php if (isset($errors['name'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['name']) ?></p>
        <?php endif; ?>

        <label for="email">Adresse e-mail</label>
        <input id="email" name="email" type="email" autocomplete="email" maxlength="254" required
            value="<?= $e($values['email'] ?? '') ?>">
        <?php if (isset($errors['email'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['email']) ?></p>
        <?php endif; ?>

        <label for="phone">Téléphone</label>
        <input id="phone" name="phone" type="tel" autocomplete="tel" maxlength="16" required
            value="<?= $e($values['phone'] ?? '') ?>">
        <?php if (isset($errors['phone'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['phone']) ?></p>
        <?php endif; ?>

        <label for="password">Mot de passe</label>
        <input id="password" name="password" type="password" autocomplete="new-password"
            minlength="8" maxlength="4096" required>
        <?php if (isset($errors['password'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['password']) ?></p>
        <?php endif; ?>

        <label for="password_confirmation">Confirmation du mot de passe</label>
        <input id="password_confirmation" name="password_confirmation" type="password"
            autocomplete="new-password" minlength="8" maxlength="4096" required>
        <?php if (isset($errors['password_confirmation'])): ?>
            <p class="form-error" role="alert"><?= $e($errors['password_confirmation']) ?></p>
        <?php endif; ?>

        <button type="submit">Créer mon compte</button>
    </form>
    <p>Vous avez déjà un compte ? <a href="<?= $e($base_url) ?>login">Se connecter</a></p>
</section>
