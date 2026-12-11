# Suivi d'avancement du binôme : niveau 3, partie 1 (sécurité du compte et traçabilité)

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorisé. Chaque usage se déclare dans la section « Usage de l'IA » et chaque code généré doit être compris, testé et expliqué par les deux membres.

## Identité du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | ApingaSam |
| ETU 1 (numéro étudiant du membre 1) | 4214 |
| Membre 2 (user git) | rajorazafy |
| ETU 2 (numéro étudiant du membre 2) | 4294 |
| Contexte choisi (gargote, papeterie, autre) | vente de produits |
| Nom du projet | TechStock |
| Adresse du dépôt Git | https://github.com/rajorazafy/TechStock.git |

**Légende des statuts :** `À faire` · `En cours` · `Terminé` · `Bloqué`

---

## Prérequis : niveau 2 validé

- [x] Produits, commandes et lignes de commande fonctionnent, avec le total recalculé à partir des lignes
- [x] Tri, recherche et filtres côté serveur (produits et commandes)
- [x] La suppression logique (`deleted_at`) fonctionne pour les clients et les produits
- [x] Le tableau de bord, le profil et les retours à l'utilisateur sont en place
- [x] Le `README` et les scripts `schema.sql` et `seed.sql` sont à jour

**Points du niveau 2 encore fragiles à corriger avant de continuer :** les parcours ont été vérifiés par tests ciblés et revue du code, mais pas par une démonstration complète dans le navigateur. Les tris/filtres ne couvrent pas chaque liste et les fonctions de confort restent à vérifier.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Mot de passe oublié | Terminé (courriel simulé en développement, PHP `mail()` en production) | 11/12/26 |
| 2 | Vérification de l'adresse e-mail | Terminé (jetons à usage unique et changement d'adresse en attente) | 11/12/26 |
| 3 | Journal des actions sensibles | Terminé (événements sensibles et écran réservé à l'administrateur) | 11/12/26 |
| 4 | Historique des changements de statut des commandes | En cours | — |
| 5 | Tests de sécurité de la partie 1 | En cours | — |
| 6 | Jalon de la partie 1 | En cours | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | 12/11/26 | 4214 |
| Jeton aléatoire stocké avec une date d'expiration | [x] | 12/11/26 | 4214 |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | 12/11/26 | 4214 |
| Page de saisie du nouveau mot de passe | [x] | 12/11/26 | 4214 |
| Jeton à usage unique, invalidé après emploi | [x] | 12/11/26 | 4214 |
| Message identique que le compte existe ou non | [x] | 11/12/26 | Même réponse publique pour toute adresse; lien seulement adressé au compte correspondant |
| Limite du nombre de demandes par adresse ou par période | [x] | 11/12/26 | 3 demandes/heure par adresse et par IP, identifiants hachés |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure, pour limiter la période pendant laquelle un lien intercepté peut être utilisé.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 dans la base ; seul le jeton aléatoire original est placé dans le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : courriel simulé dans `storage/mail-outbox/` en développement; `mail()` en production, avec `APP_URL` configuré. Le contenu local est ignoré par Git et protégé par des permissions de fichier privées.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire pour limiter le temps d'utilisation d'un lien compromis.
Il est à usage unique pour empêcher une seconde modification avec le même lien.
La base ne conserve que son empreinte, et le mot de passe est ensuite haché.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [x] | 11/12/26 | Ajouté à `users`; jetons dans `email_verification_tokens` |
| Lien de vérification envoyé à l'inscription | [x] | 11/12/26 | Jeton aléatoire haché, expirant après 24 h |
| Renvoi possible du lien | [x] | 11/12/26 | Limité par utilisateur, adresse et IP |
| Accès limité tant que l'adresse n'est pas vérifiée | [x] | 11/12/26 | Commandes, panier et modifications du profil bloqués; profil accessible pour renvoi |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [x] | 11/12/26 | Protégé par le mot de passe actuel |
| Ancienne adresse conservée jusqu'à la confirmation | [x] | 11/12/26 | La nouvelle adresse reste en attente dans `pending_email` |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

L'adresse doit être vérifiée pour accéder aux commandes, au panier ou modifier le profil. Le compte nouvellement inscrit reste aussi inactif jusqu'à l'activation par un administrateur; la vérification d'adresse et l'activation du compte sont deux contrôles distincts.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `audit_log` ajoutée au schéma | [x] | 11/12/26 | Schéma existant étendu avec détails non sensibles |
| Connexions échouées enregistrées dans le journal d'audit | [x] | 11/12/26 | Événement anonyme `auth.login_failed`, sans identifiant saisi |
| Suppressions (logiques et définitives) enregistrées | [x] | 11/12/26 | Archivages client/produit, suppressions définitives et suppressions de catégorie |
| Changements de rôle enregistrés | [x] | 11/12/26 | Rôle précédent et nouveau rôle inclus |
| Écran `/admin/journal` réservé à l'administrateur | [x] | 11/12/26 | Permission `audit.view`; requête anonyme redirigée vers connexion (HTTP 302) |
| Liste paginée avec filtre par action, utilisateur et date | [x] | 11/12/26 | Page `/admin/journal` et détail d'entrée |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | 11/12/26 | Détails limités par liste blanche; test rejette les clés non autorisées |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `user.registered`, `user.role_changed`, activation/désactivation de compte | Suivre la création et les changements d'accès aux comptes. |
| `user.password_reset`, `account.updated` | Tracer les changements sensibles de compte sans écrire le mot de passe ni le jeton. |
| `auth.login_failed`, `user.email_verified`, `account.email_change_requested`, `account.email_changed` | Suivre les échecs de connexion et le cycle de vérification/changement d'adresse sans stocker d'identifiants ni de jetons. |
| Création/modification/archivage de produit et gestion de catégorie | Permettre de retrouver les changements de catalogue. |
| Création/modification et changement de statut de commande | Tracer les actions de gestion de commande. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | — | À faire |
| Enregistrement automatique à chaque changement de statut | [ ] | — | Partiel : une action `order.status_changed` est auditée, mais les statuts avant/après ne sont pas conservés |
| Affichage chronologique dans le détail d'une commande | [ ] | — | À faire |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | 12/11/26 | 4214 |

**Transitions autorisées (à compléter) :**

| Statut de départ | Statuts possibles ensuite | Rôle autorisé |
|---|---|---|
| `pending` | `paid` ou `cancelled` | Manager/administrateur pour payer; propriétaire de la commande ou gestionnaire/administrateur pour annuler |
| `paid` | `cancelled` | Manager/administrateur |
| `cancelled` | Aucun (état définitif) | Aucun |

---

## Étape 5 : Tests de sécurité de la partie 1

| Test | Résultat attendu | Résultat constaté |
|---|---|---|
| Jeton de réinitialisation expiré | Refusé avec un message clair | Contrôle d'expiration présent; test automatisé dédié au jeton de réinitialisation restant à ajouter |
| Jeton de réinitialisation déjà utilisé | Refusé | Test de service : une seconde utilisation est refusée |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Réponse publique identique; aucun courriel ni jeton créé pour l'adresse inconnue |
| Plusieurs demandes rapprochées | Limite appliquée | Test automatisé : maximum de trois demandes par adresse/IP et par heure |
| Accès au journal avec un compte non administrateur | Refus (403) | Route déclarée admin seulement; requête anonyme observée redirigée (302), session non-administrateur non testée |
| Changement de statut non autorisé par un utilisateur | Refus | Contrôle côté serveur présent; test HTTP non exécuté |

**Autres tests réalisés :** `composer test` exécute cinq suites, dont les tests des jetons (hachage, usage unique, limitation, vérification/changement d'adresse, détails d'audit) et une migration depuis un ancien schéma. Lint PHP et validation Composer réussis. Vérification HTTP locale : `/health` et `/forgot-password` répondent 200; `/admin/journal` anonyme redirige (302). Le port 8000 étant déjà occupé, les sondes ont été faites sur un port local dédié. Les tests de parcours authentifiés/navigateur restent à faire.

---

## Étape 6 : Jalon de la partie 1

- [ ] Dépôt Git propre, avec un historique de commits lisible (non vérifié)
- [x] `README` à jour pour l'installation, le lancement et les comptes de démonstration; il précise que l'e-mail de réinitialisation n'est pas configuré
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Les trois fonctions (mot de passe oublié, vérification de l'e-mail, journal) présentables en démonstration

**Adresse du dernier commit :** non relevée.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Implémentation | Copilot SDK dans VS Code | Réaliser uniquement les étapes 1 à 3 du plan de niveau 3 : réinitialisation, vérification d'adresse et journal d'audit | Cinq suites Composer, lint PHP, validation Composer, migration de schéma et sondes HTTP locales | Étapes 4 à 6 non commencées; le binôme doit relire et valider le code généré |
| Documentation | Copilot SDK dans VS Code | Reporter dans les bilans les fonctions réellement présentes et les limites constatées | Comparaison avec contrôleurs, routes, schéma, README et test SQL | Les points non vérifiés restent explicitement à confirmer |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :** aucun exemple précis n'est consigné dans l'historique disponible; à compléter par le binôme après relecture.

La réinitialisation est disponible seulement en développement et l'activation d'un compte par un administrateur n'est pas une vérification d'adresse e-mail. Cette distinction a été vérifiée dans les routes et le contrôleur d'authentification.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Durée non consignée | Étapes 1 à 3 du plan implémentées; tests et migration vérifiés | Tests de parcours authentifiés, scénarios navigateur et validation par les deux membres | Envoi réel d'e-mail dépend de la configuration de `mail()` en production |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Contribution individuelle à confirmer par le binôme. |
| Membre 2 (ETU 2) | Contribution individuelle à confirmer par le binôme. |

---

## Bilan de la partie 1

**Points réussis :** demandes de réinitialisation génériques et limitées, jetons hachés à usage unique, confirmation d'e-mail et changement d'adresse en attente, journal filtrable et paginé réservé à l'administrateur.

**Difficultés principales :** l'envoi réel dépend du serveur de courriel de production; les scénarios complets nécessitant une session et une interaction navigateur restent à valider. Les étapes 4 à 6 du plan n'ont pas été réalisées.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un lien de réinitialisation doit être imprévisible, conservé sous forme hachée, expirer et être invalidé dès son utilisation. À reformuler/valider par les deux membres.

**Points à reprendre avec l'enseignant :** solution d'envoi d'e-mail pour la réinitialisation et la vérification; exigences attendues pour le journal et l'historique des statuts.
