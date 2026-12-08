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
composer db:init        # crée database/techstock.sqlite (schema.sql + seed.sql)
composer start          # http://localhost:8000
```

Pour appliquer les ajouts idempotents de `database/schema.sql` à une base existante sans la supprimer, utiliser `composer db:schema`.

Comptes de démonstration (mot de passe `demo1234`) : `admin@techstock.test`, `manager@techstock.test`, `user@techstock.test`.

Les formulaires sont disponibles sur `/register` et `/login`; la déconnexion utilise une requête POST. Les comptes créés par inscription ont le rôle `user` et restent inactifs (`is_active = 0`) jusqu'à activation.

La page `/` sépare l'accès visiteur (`/home`) de la connexion administrateur (`/admin/login`). Le dashboard `/admin/dashboard` est protégé pour les rôles `manager` et `admin`, et `/health` vérifie la connexion SQLite. Les formulaires POST sont protégés par CSRF; les connexions sont limitées après cinq échecs sur une fenêtre de quinze minutes. Les formulaires de connexion permettent d'afficher le mot de passe. La récupération via `/forgot-password` utilise un jeton à usage unique valable une heure; en l'absence de service e-mail, son lien n'est affiché qu'en environnement `development` avec le mode debug activé.

Le seed fournit également le compte admin de démonstration `admin@techstock.test` (`demo1234`) et quelques commandes `pending`, `paid` et `cancelled` pour alimenter les futurs indicateurs du back-office. Les données de commandes restent dans `orders` et `order_lines`; le chiffre d'affaires payé se calcule depuis les lignes des commandes `paid`.

## Structure

```
techstock/
├── public/index.php        # point d'entrée web uniquement
├── public/css/             # fichiers publics
├── app/
│   ├── config/             # bootstrap, services (DB, session, Dice), routes
│   ├── Utils/              # Config, Env, DatabaseFactory
│   ├── Controller/         # App\Controller\*  : code exécuté par les routes
│   ├── Middleware/         # App\Middleware\*  : contrôles avant une route
│   ├── Model/              # App\Model\*       : accès aux tables (ActiveRecord)
│   ├── views/              # pages PHP (layout.php, home.php, errors/404.php)
│   ├── cache/              # cache (non versionné)
│   └── log/                # journaux (non versionnés)
├── database/               # schema.sql, seed.sql, base SQLite (non versionnée)
├── scripts/init_db.php     # création de la base
├── .env.example            # variables d'environnement (secrets, déploiement)
└── composer.json
```
