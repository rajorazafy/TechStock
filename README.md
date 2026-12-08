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

Les formulaires sont disponibles sur `/register` et `/login`; la déconnexion utilise une requête POST. Les comptes créés par inscription ont le rôle `user` et restent inactifs (`is_active = 0`) jusqu'à activation.

La page `/` sépare l'accès visiteur (`/home`) de la connexion administrateur (`/admin/login`). Le dashboard `/admin/dashboard` est protégé pour les rôles `manager` et `admin`, et `/health` vérifie la connexion SQLite. Les formulaires POST sont protégés par CSRF; les connexions sont limitées après cinq échecs sur une fenêtre de quinze minutes. Les formulaires de connexion permettent d'afficher le mot de passe. La récupération via `/forgot-password` utilise un jeton à usage unique valable une heure; en l'absence de service e-mail, son lien n'est affiché qu'en environnement `development` avec le mode debug activé.

Le seed fournit également le compte admin de démonstration `admin@techstock.test` (`demo1234`) et quelques commandes `pending`, `paid` et `cancelled` pour alimenter les futurs indicateurs du back-office. Les données de commandes restent dans `orders` et `order_lines`; le chiffre d'affaires payé se calcule depuis les lignes des commandes `paid`.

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
|   |-- views/              # pages PHP (layout.php, home.php, auth/, customers/, errors/)
|   |-- cache/              # cache (non versionné)
|   `-- log/                # journaux (non versionnés)
|-- database/               # schema.sql, seed.sql, base SQLite (non versionnée)
|-- docs/                   # modèle de données
|-- scripts/                # init_db.php, apply_schema.php
|-- .env.example            # variables d'environnement
`-- composer.json
```
