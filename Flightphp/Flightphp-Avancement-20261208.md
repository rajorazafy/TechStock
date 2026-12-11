# Suivi d'avancement du binôme : niveau 2 

> Fichier à remplir au fil du projet et à rendre au format Markdown.
> Garder la structure telle quelle : remplacer uniquement les champs `…` et cocher les cases `[x]`.
> L'usage de l'IA est autorise. Chaque usage se declare dans la section « Usage de l'IA » et chaque code genere doit être compris, teste et explique par les deux membres.

## Identite du binôme

| Champ | Valeur |
|---|---|
| Membre 1 (user git) | ApingaSam |
| ETU 1 (numero etudiant du membre 1) | 4214 |
| Membre 2 (user git) | rajorazafy |
| ETU 2 (numero etudiant du membre 2) | 4294 |
| Contexte choisi (gargote, papeterie, autre) | Vente de produits |
| Nom du projet | TechStock |
| Adresse du depôt Git | https://github.com/rajorazafy/TechStock.git |
|                      |                                             |

**Legende des statuts :** `À faire` · `En cours` · `Termine` · `Bloque`

---

## Prerequis : niveau 1 valide

- [x] Inscription, connexion et deconnexion fonctionnent (mot de passe hache)
- [x] Les rôles et la protection des routes fonctionnent
- [x] Les clients : liste, detail, creation, modification et suppression avec confirmation
- [x] La base SQLite se recree à partir de `schema.sql` et `seed.sql`
- [x] Le `README` permet de lancer le projet

**Points du niveau 1 encore fragiles à corriger avant de continuer :** les tests de parcours HTTP/navigateur et la demonstration par les deux membres ne sont pas consignes.

---

## Vue d'ensemble

| # | etape | Statut | Date de fin |
|---|---|---|---|
| 1 | Produits et categories | Termine | 12/08/26 |
| 2 | Commandes et lignes de commande | Termine | 12/09/26 |
| 3 | Tri, recherche et filtres | Termine | 12/08/26 |
| 4 | Formulaires complets | En cours |   |
| 5 | Suppression logique et suppression definitive | En cours  |  |
| 6 | Tableau de bord | Termine | 12/11/26 |
| 7 | Profil et paramètres | Termine | 12/11/26 |
| 8 | Navigation et retours à l'utilisateur | En cours | 12/08/26 |
| 9 | Design finalise | À faire | — |
| 10 | Jalon final et demonstration | En cours | — |

---

## etape 1 : Produits et categories

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `Category` et `Product` ajoutees au schema | [X] | 12/08/26/12/09/26 | 4214(user) - 4294(admin) |
| Liste des produits avec leur catégorie | [X] | 12/08/26 | 4214(user) - 4294(admin) |
| Détail d'un produit | [X] | 12/09/26 | 4214 |
| Création et modification d'un produit (prix, stock, catégorie) | [X] | 12/09/26 | 4214 |
| Droits : lecture pour l'utilisateur, écriture pour le gestionnaire | [X] | 12/09/26 | 4214 |

**Choix de modélisation justifiés (clés étrangères, contraintes sur le prix et le stock) :** les produits référencent une catégorie avec une clé étrangère; prix strictement positif et stock non négatif sont contraints en base. Les produits archivés gardent leur historique avec `deleted_at`.

---

## Étape 2 : Commandes et lignes de commande

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tables `orders` et `order_lines` ajoutees au schema | [x] | 2jours8-9  | 4214-4294 |
| Creation d'une commande avec plusieurs lignes | [x] | 12/09/26  | 4214  |
| Prix unitaire copie dans la ligne (`unit_price`) | [x] | 12/09/26  | 4214  |
| Total de la commande calcule à partir des lignes | [x] | 12/09/26  | 4214  |
| Statuts et changements (`draft`, `validated`, `delivered` migres vers `pending`, `paid`, `cancelled`) | [x] | 12/08/26  | 4294  |
| Liste et detail d'une commande avec le client et les lignes | [x] | 12/08/26  | 4294  |
| Un utilisateur ne modifie que ses propres commandes | [x] | 12/09/26  | 4214  |
| Annulation d'une commande par le gestionnaire | [x] | 12/09/26  | 4214  |

**Explication en 3 lignes : comment le total d'une commande est calcule et pourquoi le prix unitaire est copie :**

Le total d’une commande est la somme de quantite × prix unitaire de chaque ligne.
Il est calcule à partir des lignes, sans total separe qui pourrait devenir incoherent.
Le prix unitaire est copie à la creation pour preserver le prix historique du produit.

**Test realise pour verifier la règle des droits (exemple : un utilisateur ouvre la commande d'un autre) et resultat :**

Le contrôleur limite l'accès du client à ses commandes et leur modification à l'etat `pending`; la base verifie aussi que le client est associe au compte. Aucun test manuel HTTP de changement d'identifiant n'est consigne.

---

## etape 3 : Tri, recherche et filtres

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Tri par colonne côte serveur (produits et commandes) | [x] | — | À confirmer |
| Recherche textuelle avec delai de declenchement | [x] | — | Champ de recherche temporisé (350 ms) dans `public/js/app.js` |
| Filtres (statut, date pour commandes; categorie pour produits) | [x] | — | À confirmer |
| Paramètres de tri, de recherche et de filtre conserves dans l'adresse | [x] | — | À confirmer |
| Message clair quand aucun resultat ne correspond | [x] | — | À confirmer |

**Explication en 3 lignes : chemin d'un filtre depuis la page jusqu'à la requête SQL :**

Les paramètres GET sont valides puis utilises dans les requêtes SQL preparees. Le tri est choisi parmi une liste de colonnes autorisees; les filtres de statut/date s'appliquent aux commandes et la categorie aux produits. Ils restent dans l'URL.

**Test avec un grand nombre de lignes (nombre utilise, temps constate) :** aucun essai de charge ni mesure de temps n'est consigne.

---

## etape 4 : Formulaires complets

- [x] Message d'erreur affiche près du champ concerne dans les formulaires principaux
- [x] Saisie conservee après une erreur dans les formulaires principaux
- [x] Protection contre le double envoi (bouton désactivé après le premier envoi dans `public/js/app.js`)
- [x] Validation côte serveur presente
- [ ] Règles de validation de chaque formulaire listees ci-dessous (exemples partiels)

| Formulaire | Règles de validation côté serveur | Message d'erreur affiche |
|---|---|---|
| Client | Nom obligatoire (100 caractères max.), téléphone `+` optionnel et 7 à 15 chiffres, téléphone unique, adresse limitée à 200 caractères | Messages affichés dans le formulaire |
| Produit | Nom (120 caractères max.), référence (1 à 50 caractères autorisés, unique), marque (80 max.), description (2 000 max.), catégorie existante, prix entier positif, stock entier positif ou nul, garantie de 0 à 120 mois, URL HTTP(S) valide ou vide | Messages affichés dans le formulaire |
| Compte | Nom (100 max.), e-mail valide (254 max.) et unique, téléphone valide, adresse (200 max.); mot de passe d'au moins 8 caractères et mot de passe actuel requis pour son changement ou celui de l'e-mail | Messages affichés dans le formulaire |
| Commande | Client autorisé, au moins une ligne, produit disponible, produit unique par commande, quantité entière de 1 à 10 000 et dans la limite du stock | Messages affichés dans le formulaire |

---

## etape 5 : Suppression logique et suppression definitive

- [x] Champ `deleted_at` present sur les clients et produits concernes
- [x] La suppression/archivage normal renseigne `deleted_at`
- [x] Les listes et recherches de clients/produits ignorent les lignes archivees
- [x] Suppression definitive reservee à l'administrateur
- [x] Règle appliquee aux donnees liees : contraintes et blocage de l'archivage client s'il a une commande en attente

**Règle choisie pour les donnees liees et justification :** les clés étrangères empêchent d'effacer des données référencées par les commandes ou leurs lignes; l'archivage conserve les historiques. La suppression définitive des clients/produits archivés est réservée à l'administrateur, demande confirmation et affiche un refus explicite si une référence existe. Un client ayant une commande en attente ne peut pas être archivé.

---

## etape 6 : Tableau de bord

| Fonction | Fait | Date | Realise par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Commandes du jour | [x] | — | Bornes du jour converties du fuseau configuré vers UTC |
| Chiffre d'affaires des commandes payees creees sur la periode | [x] | — | Choix de 7, 30 ou 90 jours |
| Nombre de commandes par statut, dont en attente | [x] | 12/11/26 | 4214 |
| Choix de la periode | [x] | — | 7, 30 ou 90 jours |
| Graphique d'evolution adapte à la donnee | [x] | — | Barres quotidiennes de chiffre d'affaires payé |
| Totaux calcules à partir des lignes comme dans les listes | [x] | 12/11/26 | 4214 |

**Type de graphique choisi et justification :** barres quotidiennes de chiffre d'affaires payé sur la période choisie, pour comparer visuellement les montants journaliers.

**Requête SQL principale du tableau de bord (à coller) :**

```sql
SELECT COALESCE(SUM(ol.quantity * ol.unit_price), 0) AS total
FROM orders o
JOIN order_lines ol ON ol.order_id = o.id
WHERE o.status = 'paid'
  AND o.created_at >= ? AND o.created_at < ?;
```
Les bornes UTC correspondent aux jours locaux sélectionnés. La période repose sur la date de création de la commande; le schéma ne stocke pas de date de paiement.

---

## etape 7 : Profil et paramètres

- [x] Modification du nom et de l'e-mail (changement d'e-mail protégé par le mot de passe actuel et vérification d'unicité)
- [x] Modification du profil et changement de mot de passe avec verification de l'ancien
- [x] Aucun champ « rôle » accepte par le formulaire de profil (champs explicitement selectionnes côte serveur)
- [ ] Test HTTP realise pour verifier que le rôle ne peut pas être modifie depuis le profil

**Resultat du test :** non testé par requête HTTP; revue du contrôleur confirme que le rôle n'est ni lu ni mis à jour par cette route. Aucun test de parcours HTTP de changement d'e-mail n'a été exécuté.

---

## etape 8 : Navigation et retours à l'utilisateur

- [x] Fil d'Ariane sur plusieurs ecrans de detail
- [ ] Retour arrière et rafraîchissement testes sans perte de contexte
- [x] Messages de succès et d'erreur après les actions principales
- [x] Retour visuel après action via messages flash
- [x] etats « liste vide » presents dans les vues principales
- [ ] Aucune trace technique affichee à l'utilisateur
- [ ] Messages accompagnes d'un texte ou d'une icône, pas seulement de la couleur

**ecrans testes avec le bouton « retour » du navigateur et le rafraîchissement :** pages de detail/commandes consultees dans le code; retour navigateur et rafraîchissement non testes en navigateur.

---

## etape 9 : Design finalise

- [x] Charte visuelle formalisée dans `docs/maquettes-et-charte.md`
- [ ] Coherence visuelle des composants evaluee par le binôme
- [x] Contraste des principaux couples texte/fond calculé selon WCAG (valeurs dans `docs/maquettes-et-charte.md`; aucun audit automatisé de page entière)
- [ ] Affichage sur telephone verifie
- [ ] Parcours « prendre une commande » teste auprès d'au moins une personne exterieure au binôme

**Remarques de la personne qui a teste et corrections apportees :** aucun retour de test externe consigne.

---

## etape 10 : Jalon final et demonstration

- [ ] Depôt Git propre, avec un historique de commits lisible (non verifie)
- [x] `README` à jour (installation, lancement, comptes de demonstration)
- [x] `schema.sql` et `seed.sql` à jour
- [x] Croquis des écrans et charte ajoutés dans `docs/maquettes-et-charte.md`
- [ ] Note de recherche complète, sources incluses (non verifiee)

**Scenario de demonstration realise sans erreur :** non execute en entier dans le navigateur.

- [ ] S'inscrire, puis se connecter
- [ ] Creer un client avec une erreur volontaire dans le formulaire, puis la corriger
- [ ] Creer une commande de deux lignes pour ce client
- [ ] Filtrer et trier la liste des commandes, puis ouvrir le detail de l'une d'elles
- [ ] Tenter une action interdite avec un compte utilisateur et obtenir un refus clair
- [ ] Supprimer un element avec confirmation et verifier le comportement des donnees liees
- [ ] Consulter le tableau de bord et verifier la coherence des totaux avec les listes
- [ ] Changer son mot de passe en saisissant l'ancien

**Adresse du dernier commit :** non relevee.

---

## Usage de l'IA

Une ligne par usage significatif (generation de code, correction d'erreur, explication, idee de conception).

| etape | Outil utilise | Demande faite (resumee) | Verification effectuee | Modifications apportees au resultat |
|---|---|---|---|---|
| Implementation | Copilot SDK dans VS Code | Completer les parcours client/commande, le profil et le tableau de bord, puis simplifier le code | Tests SQLite, lint PHP, validation Composer et revue du diff; pas de test HTTP | Le binôme doit relire le code genere et confirmer ses contributions |
| Documentation | Copilot SDK dans VS Code | Reporter l'etat reel du projet dans les quatre bilans | Verification des fichiers source, du schema, du README et des tests | Les elements non observables sont laisses à confirmer |

**Un exemple où la reponse de l'IA etait fausse ou inadaptee, et la façon de le reperer :** le premier suivi indiquait les anciens statuts de commande; la comparaison avec le schema et le contrôleur actuels a permis de corriger cette information.

**Une notion comprise grâce à l'IA et expliquee ici avec les mots du binôme :** le total d'une commande est calcule à partir de ses lignes et du prix unitaire historique, pas à partir d'une valeur envoyee par le navigateur. À reformuler/valider par les deux membres.

---

## Journal de seance

Une ligne par seance de travail.

| Date | Duree | Realise | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Duree non consignee | Corrections du tableau de bord, modification d'e-mail, suppression définitive encadrée, ajout des maquettes/charte et tests SQL; suite Composer, lint PHP et validation Composer réussis | Tests navigateur/mobile, parcours e-mail, démonstration complète et validation par les membres | Validation visuelle et contributions individuelles à confirmer |

---

## Repartition globale du travail

| Membre | Principales contributions |
|---|---|
| 4214 | Attribution de tâches presente dans l'ancien suivi : parcours utilisateur; à confirmer avec la personne. |
| 4294 | Attribution de tâches presente dans l'ancien suivi : administration; à confirmer avec la personne. |

---

## Bilan du binôme

**Points reussis :** catalogue de produits/categories, recherche/tri, commandes à plusieurs lignes, reservation de stock, contrôle d'accès, profil et indicateurs du tableau de bord.

**Difficultes principales du projet :** le suivi initial confondait les etats metier; ils ont ete harmonises en `pending`, `paid`, `cancelled`. L'interface et les parcours restent à verifier dans le navigateur.

**Notions apprises sur les fondamentaux du web (routes, donnees envoyees, accès à la base) :** les contrôleurs valident les donnees reçues avant les requêtes preparees; les contraintes SQLite appliquent aussi les règles de stock et les cles etrangères. À valider avec les mots du binôme.

**Points à reprendre avec l'enseignant :** attentes de suppression definitive, de tests visuels, de maquettes et de demonstration finale.
