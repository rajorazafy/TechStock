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
| 1 | Mot de passe oublié | En cours (lien disponible en développement seulement) | — |
| 2 | Vérification de l'adresse e-mail | À faire | — |
| 3 | Journal des actions sensibles | En cours | — |
| 4 | Historique des changements de statut des commandes | En cours | — |
| 5 | Tests de sécurité de la partie 1 | En cours | — |
| 6 | Jalon de la partie 1 | En cours | — |

---

## Étape 1 : Mot de passe oublié

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Page de demande de réinitialisation | [x] | — | À confirmer |
| Jeton aléatoire stocké avec une date d'expiration | [x] | — | À confirmer |
| Lien de réinitialisation envoyé (envoi réel ou simulé) | [x] | — | À confirmer |
| Page de saisie du nouveau mot de passe | [x] | — | À confirmer |
| Jeton à usage unique, invalidé après emploi | [x] | — | À confirmer |
| Message identique que le compte existe ou non | [ ] | — | À faire |
| Limite du nombre de demandes par adresse ou par période | [ ] | — | À faire |

**Choix à justifier :**

- Durée de validité du jeton et raison de ce choix : une heure, pour limiter la période pendant laquelle un lien intercepté peut être utilisé.
- Jeton stocké en clair ou haché, avec la raison : haché en SHA-256 dans la base ; seul le jeton aléatoire original est placé dans le lien.
- Envoi réel d'e-mail ou envoi simulé (fichier de log, outil de test) : aucun e-mail n'est envoyé. Le lien est affiché uniquement en mode développement avec le débogage activé; la récupération n'est pas configurée en production.

**Explication en 3 lignes : pourquoi le jeton doit expirer et ne servir qu'une fois :**

Le jeton expire pour limiter le temps d'utilisation d'un lien compromis.
Il est à usage unique pour empêcher une seconde modification avec le même lien.
La base ne conserve que son empreinte, et le mot de passe est ensuite haché.

---

## Étape 2 : Vérification de l'adresse e-mail

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Champ de suivi de la vérification (par exemple `email_verified_at`) | [ ] | — | À faire |
| Lien de vérification envoyé à l'inscription | [ ] | — | À faire |
| Renvoi possible du lien | [ ] | — | À faire |
| Accès limité tant que l'adresse n'est pas vérifiée | [ ] | — | À faire |
| Changement d'adresse : nouvelle adresse vérifiée avant remplacement | [ ] | — | À faire |
| Ancienne adresse conservée jusqu'à la confirmation | [ ] | — | À faire |

**Règle retenue pour l'accès avant vérification (fonctions bloquées ou non) et justification :**

La vérification par e-mail n'est pas implémentée. À la place, toute nouvelle inscription crée un compte inactif qui doit être activé par un administrateur; ce mécanisme ne prouve pas que l'adresse appartient à la personne.

---

## Étape 3 : Journal des actions sensibles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table `audit_log` ajoutée au schéma | [x] | — | À confirmer |
| Connexions échouées enregistrées dans le journal d'audit | [ ] | — | À faire (le compteur anti-brute-force est séparé) |
| Suppressions (logiques et définitives) enregistrées | [ ] | — | À faire/partiel (archivage produit journalisé; suppression client non journalisée; suppression définitive absente) |
| Changements de rôle enregistrés | [x] | — | À confirmer |
| Écran `/admin/journal` réservé à l'administrateur | [ ] | — | À faire |
| Liste paginée avec filtre par action, utilisateur et date | [ ] | — | À faire |
| Aucune donnée sensible écrite dans le journal (mots de passe, jetons) | [x] | — | À confirmer |

**Liste des actions journalisées et justification de chacune :**

| Action | Raison de la journaliser |
|---|---|
| `user.registered`, `user.role_changed`, activation/désactivation de compte | Suivre la création et les changements d'accès aux comptes. |
| `user.password_reset`, `account.updated` | Tracer les changements sensibles de compte sans écrire le mot de passe ni le jeton. |
| Création/modification/archivage de produit et gestion de catégorie | Permettre de retrouver les changements de catalogue. |
| Création/modification et changement de statut de commande | Tracer les actions de gestion de commande. |

---

## Étape 4 : Historique des changements de statut des commandes

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table d'historique (commande, ancien statut, nouveau statut, utilisateur, date) | [ ] | — | À faire |
| Enregistrement automatique à chaque changement de statut | [ ] | — | Partiel : une action `order.status_changed` est auditée, mais les statuts avant/après ne sont pas conservés |
| Affichage chronologique dans le détail d'une commande | [ ] | — | À faire |
| Transitions de statut autorisées définies et contrôlées côté serveur | [x] | — | À confirmer |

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
| Jeton de réinitialisation expiré | Refusé avec un message clair | Code prévu (réponse 400); test dédié non exécuté |
| Jeton de réinitialisation déjà utilisé | Refusé | Code prévu; test dédié non exécuté |
| Demande de réinitialisation pour une adresse inconnue | Même message que pour une adresse connue | Non satisfait en mode développement : le lien n'apparaît que si le compte existe |
| Plusieurs demandes rapprochées | Limite appliquée | Non implémenté pour la réinitialisation |
| Accès au journal avec un compte non administrateur | Refus (403) | Écran du journal non implémenté; test non applicable |
| Changement de statut non autorisé par un utilisateur | Refus | Contrôle côté serveur présent; test HTTP non exécuté |

**Autres tests réalisés :** le test SQLite `composer test` vérifie la réservation/restauration du stock, les annulations, les transitions bloquées et les clés étrangères. Il ne couvre pas les formulaires de réinitialisation ni les routes en HTTP.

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
| Implémentation | Copilot SDK dans VS Code | Compléter les parcours client/commande et renforcer les règles de compte, de stock et d'audit | Tests SQLite, lint PHP, validation Composer et revue du diff; aucun parcours HTTP/navigateur vérifié | Les modifications doivent encore être comprises et validées par les deux membres; attribution individuelle non consignée |
| Documentation | Copilot SDK dans VS Code | Reporter dans les bilans les fonctions réellement présentes et les limites constatées | Comparaison avec contrôleurs, routes, schéma, README et test SQL | Les points non vérifiés restent explicitement à confirmer |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :** aucun exemple précis n'est consigné dans l'historique disponible; à compléter par le binôme après relecture.

La réinitialisation est disponible seulement en développement et l'activation d'un compte par un administrateur n'est pas une vérification d'adresse e-mail. Cette distinction a été vérifiée dans les routes et le contrôleur d'authentification.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Durée non consignée | Mise à jour du bilan à partir du code, du schéma et des tests existants | Vérification navigateur, tests dédiés de sécurité et validation par les deux membres | Aucun parcours HTTP n'a été exécuté |

---

## Répartition du travail pour la partie 1

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Contribution individuelle à confirmer par le binôme. |
| Membre 2 (ETU 2) | Contribution individuelle à confirmer par le binôme. |

---

## Bilan de la partie 1

**Points réussis :** jetons de réinitialisation aléatoires, hachés, expirants et à usage unique en développement; contrôle serveur des transitions de commande; journalisation de plusieurs changements sensibles.

**Difficultés principales :** l'envoi d'e-mail, la vérification de l'adresse, l'écran consultable du journal et l'historique détaillé des statuts ne sont pas réalisés. Les tests de parcours HTTP restent à faire.

**Notion de sécurité mieux comprise après cette partie, expliquée avec les mots du binôme :** un lien de réinitialisation doit être imprévisible, conservé sous forme hachée, expirer et être invalidé dès son utilisation. À reformuler/valider par les deux membres.

**Points à reprendre avec l'enseignant :** solution d'envoi d'e-mail pour la réinitialisation et la vérification; exigences attendues pour le journal et l'historique des statuts.
