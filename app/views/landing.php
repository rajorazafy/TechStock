<section class="card landing-card">
    <h1>Bienvenue sur TechStock</h1>
    <p>Consultez la boutique ou accédez à l’espace administrateur.</p>
    <div class="landing-actions">
        <a class="landing-button" href="<?= htmlspecialchars($base_url . 'home', ENT_QUOTES, 'UTF-8') ?>">
            Entrer comme visiteur
        </a>
        <a class="landing-button landing-button-secondary"
            href="<?= htmlspecialchars($base_url . 'admin/login', ENT_QUOTES, 'UTF-8') ?>">
            Connexion administrateur
        </a>
    </div>
</section>
