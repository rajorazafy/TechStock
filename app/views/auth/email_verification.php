<?php $e = static fn ($value): string => htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8'); ?>
<section class="card auth-card">
    <h1>Vérification de l’adresse e-mail</h1>
    <?php if ($status === 'verified'): ?>
        <p class="form-notice" role="status">Adresse e-mail confirmée.</p>
        <?php if (!$isActive): ?>
            <p>Un administrateur doit encore activer votre compte avant la connexion.</p>
        <?php endif; ?>
        <p><a href="<?= $e($base_url) ?>login">Continuer vers la connexion</a></p>
    <?php elseif ($status === 'conflict'): ?>
        <p class="form-error" role="alert">Cette adresse est maintenant utilisée par un autre compte. L’adresse actuelle n’a pas été modifiée; demandez un autre changement depuis votre profil.</p>
        <p><a href="<?= $e($base_url) ?>account">Retour au profil</a></p>
    <?php else: ?>
        <p class="form-error" role="alert">Ce lien est invalide, expiré ou déjà utilisé.</p>
        <p><a href="<?= $e($base_url) ?>login">Connexion</a></p>
    <?php endif; ?>
</section>
