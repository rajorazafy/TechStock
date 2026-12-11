# Suivi d'avancement du binôme

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.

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

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Organisation du binôme | En cours  |  |
| 2 | Environnement installé | Termine | 12/08/26 |
| 3 | Premier « Hello » avec Flight | Termine | 12/08/26 |
| 4 | Cahier des charges lu et note de recherche commencée | En cours |  |
| 5 | Modèle de données et base SQLite | Termine | 12/08/26 |
| 6 | Première entité de bout en bout (clients) | Termine | 12/08/26 |
| 7 | Authentification et rôles | Termine | 12/08/26 |
| 8 | Maquettes et retours visuels | En cours |  |
| 9 | Jalon de fin de séance | En cours |  |

---

## Étape 1 : Organisation du binôme

- [x] Contexte et nom du projet choisis : vente de produits, TechStock
- [ ] Dépôt Git partagé créé, les deux membres y ont accès (dépôt identifié; accès des deux membres à confirmer)
- [x] `.gitignore` en place (notamment `vendor/`)
- [ ] Règles de travail écrites (branches, messages de commit; non documentées)

**Répartition du travail pour cette étape :** à confirmer par les membres; aucune attribution vérifiable dans le code.

**Difficultés rencontrées :** les règles de collaboration et l'accès effectif de chaque membre ne sont pas documentés dans les fichiers examinés.

---

## Étape 2 : Environnement

- [x] PHP installé (version : 8.4.28 sur l'environnement vérifié)
- [x] Composer installé (version : non relevée)
- [x] Extension `pdo_sqlite` présente (vérifiée sur l'environnement de travail)
- [ ] Environnement identique ou comparable chez les deux membres (à confirmer)

**Difficultés rencontrées et solutions trouvées :** aucun blocage d'installation connu dans l'environnement vérifié; l'environnement du second membre reste à confirmer.

---

## Étape 3 : Premier « Hello » avec Flight

- [x] FlightPHP installé via Composer
- [x] Routes d'accueil et `/health` définies; réponse HTTP dans le navigateur non revalidée lors de cette mise à jour
- [x] Choix de départ : squelette inspiré de `flightphp/skeleton`
- [ ] Le rôle de chaque dossier ou fichier principal est compris par les deux membres (à confirmer)

**Explication, en 3 lignes, du chemin parcouru par une requête (navigateur, route, réponse) :**

Le navigateur envoie une requête à `public/index.php`, Flight associe la méthode et l'URL à une route déclarée dans `app/config/routes.php`, puis le contrôleur lit les données nécessaires et rend une vue ou une réponse.

---

## Étape 4 : Cahier des charges et note de recherche

- [ ] Cahier des charges lu par les deux membres (à confirmer)
- [x] Rôles et droits définis dans `app/config/permissions.php` et les routes publiques/clients
- [ ] Réponses sourcées aux pistes de recherche (non vérifiées)

**Droits par rôle :**

| Action | Visiteur | Utilisateur | Gestionnaire | Administrateur |
|---|---|---|---|---|
| Consulter le catalogue | Oui | Oui | Oui | Oui |
| Gérer son panier et ses commandes | Non | Oui  | Oui | Oui |
| Gérer les produits et catégories | Non | Non | Oui | Oui |
| Gérer les fiches clients | Non | Non | Oui | Oui |
| Activer les comptes et changer les rôles | Non | Non | Non | Oui |

**Pistes de recherche traitées :**

| Piste | Réponse en 3 à 5 lignes | Source consultée |
|---|---|---|
| Documentation FlightPHP, SQLite et règles de sécurité | Les sources effectivement consultées par les membres ne sont pas consignées dans ce suivi. | À compléter par le binôme |

---

## Étape 5 : Modèle de données et base SQLite

- [x] Attributs, types, clés et contraintes définis pour les entités présentes
- [x] Schéma du modèle dessiné dans `docs/modele-donnees.md`
- [x] Fichier `schema.sql` écrit
- [x] Fichier `seed.sql` avec des données de démonstration
- [x] Base SQLite initialisable à partir des scripts (script `composer db:init` présent; recréation complète non exécutée ici)
- [x] Connexion PDO/SQLite utilisée par l'application et les tests

**Entités retenues et choix importants (clés, contraintes, suppression logique ou non) :** `users`, `customers`, `categories`, `products`, `orders`, `order_lines`; clés étrangères et contraintes `CHECK`/`UNIQUE` dans SQLite. Les clients et produits sont archivés avec `deleted_at`; les commandes ne sont pas supprimées physiquement, leur état est annulé. Les lignes conservent le prix unitaire historique.

**Difficultés rencontrées :** les règles liées au stock et aux transitions de commande doivent rester cohérentes entre contrôleurs et déclencheurs SQLite.

---

## Étape 6 : Première entité de bout en bout (clients)

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Liste | [x] | 12/09/26 | 4214 |
| Pagination | [x] | 12/09/26 | 4214 |
| Détail | [x] | 12/09/26 | 4294 - 4214 |
| Page 404 pour un identifiant inexistant | [x] | 12/09/26 | 4294 |
| Formulaire de création avec validation côté serveur | [x] | 12/09/26 | 4214 |
| Modification | [x] | 12/09/26 | 4294 |
| Suppression avec confirmation (suppression logique) | [x] | 12/09/26 | 4214 |

**Choix techniques justifiés (organisation du code, gestion des erreurs, validation) :**

Les règles sont contrôlées côté serveur avant les requêtes SQL préparées. Les identifiants absents renvoient une 404. La suppression d'un client renseigne `deleted_at` et est refusée s'il possède une commande en attente.

---

## Étape 7 : Authentification et rôles

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Inscription | [x] | 12/08/26 | 4214 - 4294 |
| Connexion avec mot de passe haché | [x] | 12/08/26 | 4214 - 4294 |
| Déconnexion | [x] | 12/08/26 | 4214 - 4294 |
| Protection des pages selon le rôle | [x] | 12/08/26 | 4214 |
| Contrôle des droits sur chaque route | [x] | 12/08/26 | 4294 |

**Test de sécurité réalisé (exemple : changer l'identifiant dans l'adresse) et résultat :**

Les permissions sont contrôlées par middleware et vérifications de propriété côté contrôleur/base. Un test manuel de modification d'identifiant n'est pas consigné; le test HTTP reste à exécuter.

---

## Étape 8 : Maquettes et retours visuels

- [x] Croquis fonctionnels du catalogue, des commandes et du tableau de bord ajoutés dans `docs/maquettes-et-charte.md`
- [x] Messages de succès et d'erreur présents dans les parcours principaux
- [x] États « liste vide » présents dans des listes principales
- [ ] Indicateur de chargement (non identifié); des messages de retour après action sont présents

**Décisions de design prises (couleurs, polices, composants) :** vues PHP natives, police système, couleurs des actions et états, cartes et tableaux partagés; charte consignée dans `docs/maquettes-et-charte.md`. La vérification visuelle sur téléphone et les retours externes restent à faire.

---

## Étape 9 : Jalon de fin de séance

- [ ] Dépôt Git propre, avec un historique de commits lisible (non vérifié)
- [x] `README` expliquant comment installer et lancer le projet
- [x] Scripts de création/initialisation SQLite présents
- [x] Liste des clients lue depuis SQLite et paginée

**Adresse du dernier commit :** non relevée.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Durée non consignée | Complétion du suivi, ajout du schéma de données et de croquis d'interface; tests SQLite, lint PHP et validation Composer exécutés | Vérification sur téléphone, démonstration navigateur, retours visuels et validation du binôme | Temps et contributions historiques non consignés |

---

## Répartition globale du travail

| Membre | Principales contributions |
|---|---|
| Membre 1 | Contribution individuelle à confirmer par le binôme. |
| Membre 2 | Contribution individuelle à confirmer par le binôme. |

---

## Bilan du binôme

**Points réussis :** application FlightPHP/SQLite avec catalogue, clients, comptes, rôles, commandes et contrôles côté serveur.

**Difficultés principales du projet :** préserver la cohérence entre permissions, données et stock; la validation visuelle dans le navigateur n'est pas consignée.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** une route appelle un contrôleur; un formulaire envoie des données qui doivent être validées côté serveur; les requêtes préparées et les contraintes SQL protègent la cohérence des données. À valider avec les mots du binôme.

**Points à reprendre avec l'enseignant :** maquettes et note de recherche attendues, tests de démonstration et preuves à joindre au rendu.
