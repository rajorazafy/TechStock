# TechStock

Application de gestion d'une boutique de produits tech (clients, produits, commandes).
Structure inspirée du squelette officiel [flightphp/skeleton](https://github.com/flightphp/skeleton), avec des **vues en PHP natif** (sans Twig) et SQLite.

## Prérequis

- PHP 8.1 ou plus, avec `pdo_sqlite` (vérifier : `php -m`)
- Composer

## Installation

```bash
composer install
cp .env.example .env      # si le fichier .env n'existe pas encore
composer db:init          # crée database/techstock.sqlite (schema.sql + seed.sql)
composer start            # http://localhost:8000
```

Pour appliquer les ajouts idempotents de `database/schema.sql` à une base existante sans la supprimer, utiliser `composer db:schema`. Cette commande ajoute également les colonnes de description et de date de création des produits ainsi que la liaison des clients aux comptes.

`composer db:init` supprime la base existante avant de la recréer. Pour appliquer des ajouts (colonnes, tables, index ou triggers) sans supprimer la base, utiliser `composer db:schema`.

Comptes de démonstration (mot de passe `demo1234`) : `admin@techstock.test`, `manager@techstock.test`, `user@techstock.test`.

L’inscription crée dans une même transaction un compte client et sa fiche client (un numéro de téléphone est requis). Pour associer une fiche historique à un compte existant, un administrateur peut exécuter `php scripts/link_customer_account.php <admin-id> <customer-id> <user-id>` ; le script affiche les identités et demande une confirmation explicite avant d’effectuer et d’auditer le lien.

## Structure

```
techstock/
|-- public/index.php        # point d'entrée web uniquement
|-- public/css/, public/js/, public/images/ # fichiers publics
|-- app/
|   |-- config/             # bootstrap, services (DB, session, Dice), routes, permissions
|   |-- Utils/              # Config, Env, DatabaseFactory, Forbidden, LoginRateLimiter
|   |-- Controller/         # App\Controller\*  : code exécuté par les routes
|   |-- Middleware/         # App\Middleware\*  : connexion, rôle, CSRF, en-têtes
|   |-- Model/              # App\Model\*       : accès aux tables et journalisation
|   |-- views/              # pages PHP (layout.php, home.php, auth/, customers/, products/, orders/, errors/)
|   |-- cache/              # cache (non versionné)
|   `-- log/                # journaux (non versionnés)
|-- database/               # schema.sql, seed.sql, base SQLite (non versionnée)
|-- docs/                   # modèle de données
|-- scripts/                # init_db.php, apply_schema.php
|-- .env.example            # variables d'environnement
`-- composer.json
```
