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

Pour appliquer les ajouts idempotents de `database/schema.sql` à une base existante sans la supprimer, utiliser `composer db:schema`.

`composer db:init` supprime la base existante avant de la recréer. Il faut le relancer après chaque changement de `schema.sql` qui modifie une table ou une contrainte. Pour appliquer seulement des ajouts (nouvelles tables, index, triggers) sans supprimer la base, utiliser `composer db:schema`.

Comptes de démonstration (mot de passe `demo1234`) : `admin@techstock.test`, `manager@techstock.test`, `user@techstock.test`.

## Structure

```
techstock/
|-- public/index.php        # point d'entrée web uniquement
|-- public/css/, public/js/ # fichiers publics
|-- app/
|   |-- config/             # bootstrap, services (DB, session, Dice), routes, permissions
|   |-- Utils/              # Config, Env, DatabaseFactory, Forbidden, LoginRateLimiter
|   |-- Controller/         # App\Controller\*  : code exécuté par les routes
|   |-- Middleware/         # App\Middleware\*  : connexion, rôle, CSRF, en-têtes
|   |-- Model/              # App\Model\*       : accès aux tables (ActiveRecord)
|   |-- views/              # pages PHP (layout.php, home.php, auth/, customers/, products/, orders/, errors/)
|   |-- cache/              # cache (non versionné)
|   `-- log/                # journaux (non versionnés)
|-- database/               # schema.sql, seed.sql, base SQLite (non versionnée)
|-- docs/                   # modèle de données
|-- scripts/                # init_db.php, apply_schema.php
|-- .env.example            # variables d'environnement
`-- composer.json
```
