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

`composer db:init` supprime la base existante avant de la recréer. Il faut le relancer après chaque changement de `schema.sql` qui modifie une table ou une contrainte. Pour appliquer seulement des ajouts (nouvelles tables, index, triggers) sans supprimer la base, utiliser `composer db:schema`.

Comptes de démonstration (mot de passe `demo1234`) : `admin@techstock.test`, `manager@techstock.test`, `user@techstock.test`.

## Pages

| Adresse | Accès | Contenu |
| ------- | ----- | ------- |
| `/` | public | Accueil : liste des produits |
| `/login` | public | Connexion, avec le lien « Créer un nouveau compte » |
| `/register` | public | Inscription : le compte créé est actif tout de suite (rôle `user`) |
| `/admin/login` | public | Connexion réservée aux administrateurs |
| `/forgot-password` | public | Mot de passe oublié (lien affiché seulement en développement) |
| `/customers` | connecté | Clients : liste paginée, détail, création, modification, suppression logique avec confirmation |
| `/admin/dashboard` | manager, admin | Back-office |
| `/admin/users` | admin | Activation, désactivation et rôle des comptes |
| `/health` | public | Vérifie la connexion SQLite |

La barre de navigation d'un visiteur contient : Accueil, Connexion, Admin. Les droits de chaque rôle sont définis dans `app/config/permissions.php`. Le modèle de données est décrit dans `docs/modele-donnees.md`.

## Sécurité

- Mots de passe hachés avec `password_hash`, identifiant de session régénéré à la connexion, déconnexion en POST.
- Les formulaires POST sont protégés par un jeton CSRF. Les connexions sont limitées après cinq échecs sur quinze minutes.
- Le rôle et l'état du compte sont revérifiés à chaque requête protégée.
- Le lien de réinitialisation du mot de passe est à usage unique et valable une heure. Sans service e-mail, il n'est affiché qu'en environnement `development` avec le mode debug activé.

## Données de démonstration

Le seed fournit 5 catégories, 8 produits, 4 clients et 4 commandes : une `draft`, une `validated`, une `delivered` et une `cancelled`. Fanja Rabe n'a aucune commande : elle sert à tester la suppression d'un client. Rakoto Jean et Rasoa Marie ont une commande en cours, leur suppression est donc refusée.

## Règles de travail

- Une branche par fonctionnalité (`feature/nom`), fusionnée dans `main` après test.
- `git pull --rebase origin main` avant de pousser.
- Messages de commit courts qui disent ce qui change.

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
