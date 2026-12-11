# Suivi d'avancement du binôme : niveau 3, partie 2 (confort et robustesse)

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

## Prérequis : niveau 3, partie 1 validée

- [x] Mot de passe oublié fonctionnel en développement (jeton expirant et à usage unique; envoi réel d'e-mail absent)
- [ ] Vérification de l'adresse e-mail fonctionnelle
- [ ] Journal des actions sensibles consultable par l'administrateur (table et enregistrements partiels, écran absent)
- [ ] Historique des changements de statut visible dans le détail d'une commande
- [ ] Les tests de sécurité de la partie 1 sont réussis (non exécutés)

**Points de la partie 1 encore fragiles à corriger avant de continuer :** pas d'e-mail de réinitialisation ni de vérification d'adresse; journal sans écran de consultation; l'événement de changement de statut ne conserve pas l'ancien et le nouveau statut; tests HTTP de sécurité non exécutés.

---

## Vue d'ensemble

| # | Étape | Statut | Date de fin |
|---|---|---|---|
| 1 | Corbeille et restauration | À faire | — |
| 2 | Alertes du tableau de bord | En cours (stock bas uniquement) | — |
| 3 | Préférences de l'utilisateur | À faire | — |
| 4 | Gestion de la perte de connexion | À faire | — |
| 5 | Contrôle qualité final | En cours | — |
| 6 | Jalon final du niveau 3 et démonstration | À faire | — |

---

## Étape 1 : Corbeille et restauration

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Écran de la corbeille (éléments dont `deleted_at` est rempli) | [ ] | — | À faire |
| Restauration d'un élément | [ ] | — | À faire |
| Suppression définitive depuis la corbeille, réservée à l'administrateur | [ ] | — | À faire |
| Restauration et suppression définitive écrites dans le journal | [ ] | — | À faire |
| Règle appliquée aux données liées lors d'une restauration | [ ] | — | À faire |

**Règle retenue pour les données liées (exemple : restaurer un client restaure-t-il ses commandes ?) et justification :**

Pas de règle de restauration implémentée : la corbeille et la restauration n'existent pas encore. Le code conserve actuellement des clients et produits archivés avec `deleted_at`; les commandes liées empêchent certaines suppressions au moyen de contraintes et de déclencheurs SQLite.

**Question à trancher et réponse du binôme : faut-il vider la corbeille automatiquement après un certain délai ? Pourquoi ?**

À décider par le binôme; aucune purge automatique n'est implémentée. Il est préférable de ne pas effacer de données sans une durée et une règle de conservation décidées explicitement.

---

## Étape 2 : Alertes du tableau de bord

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Alerte de stock bas, avec un seuil défini | [x] | — | À confirmer |
| Alerte de commandes en retard | [ ] | — | À faire |
| Alertes affichées avec un texte et une icône, pas la couleur seule | [ ] | — | Partiel : libellé textuel présent, pas de lien filtré |
| Lien de chaque alerte vers la liste filtrée correspondante | [ ] | — | À faire |
| Calcul des alertes réalisé côté base de données | [x] | — | À confirmer |

**Définitions retenues :**

- Seuil de stock bas (valeur fixe ou propre à chaque produit) : seuil fixe de 5 unités ou moins; la liste affiche au maximum 10 produits.
- Critère d'une commande en retard : non défini et non implémenté.

**Requête SQL de l'alerte de stock bas (à coller) :**

```sql
SELECT name, stock
FROM products
WHERE deleted_at IS NULL AND stock <= 5
ORDER BY stock, name COLLATE NOCASE
LIMIT 10;
```

---

## Étape 3 : Préférences de l'utilisateur

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Table des préférences (par exemple `UserPreference`) ajoutée au schéma | [ ] | — | À faire |
| Choix de la langue (au moins deux langues pour les libellés principaux) | [ ] | — | À faire |
| Activation et désactivation des notifications | [ ] | — | À faire |
| Préférences enregistrées côté serveur | [ ] | — | À faire |
| Préférences retrouvées après déconnexion puis connexion depuis un autre navigateur | [ ] | — | À faire |

**Organisation retenue pour les textes traduits (fichiers de langue, tableau, autre) et justification :**

Les libellés sont actuellement écrits directement dans les vues en français. Aucun système de fichiers de langue ou de préférences utilisateur n'est présent.

---

## Étape 4 : Gestion de la perte de connexion

| Fonction | Fait | Date | Réalisé par (ETU 1, ETU 2 ou les deux) |
|---|---|---|---|
| Message clair lorsqu'une requête échoue faute de réseau | [ ] | — | À faire |
| Saisie du formulaire conservée après l'échec | [ ] | — | À faire |
| Bouton pour réessayer | [ ] | — | À faire |
| Détection de l'état en ligne ou hors ligne | [ ] | — | À faire |
| Aucun doublon créé lorsque l'utilisateur réessaie | [ ] | — | À faire |

**Méthode du test (par exemple coupure du réseau dans les outils du navigateur) et résultat :**

Non réalisé : aucun test de coupure réseau ou mécanisme de nouvelle tentative/idempotence n'est présent dans les fichiers examinés.

**Explication en 3 lignes : pourquoi un nouvel essai peut créer un doublon et comment l'éviter :**

Une requête peut être arrivée au serveur même si la réponse n'a pas atteint le navigateur. Une nouvelle soumission risque alors de créer une seconde commande. Il faut une clé idempotente vérifiée côté serveur ou demander à l'utilisateur de vérifier l'état avant de réessayer.

---

## Étape 5 : Contrôle qualité final

- [ ] Aucun secret (mot de passe, clé, identifiant de messagerie) dans le dépôt Git (à vérifier avant rendu)
- [ ] Droits vérifiés sur chaque route, y compris les nouvelles (corbeille, journal, préférences; ces routes ne sont pas implémentées)
- [ ] Base SQLite recréée de zéro à partir des scripts, sans erreur (non vérifié dans cette mise à jour)
- [ ] Parcours principaux relus par le binôme sur téléphone et sur ordinateur (non vérifié)
- [ ] Liste des fonctions non terminées, avec leur état, rédigée dans le `README`
- [x] (Optionnel) Test automatisé ciblé des règles critiques de stock et de statut (`composer test`)

**Faiblesses connues du projet, expliquées honnêtement :** vérification d'e-mail, écran du journal, corbeille/restauration, préférences, alertes de retard et gestion hors ligne non livrés. Les tests actuels couvrent surtout les déclencheurs SQLite; le parcours complet n'a pas été vérifié en HTTP/navigateur. La liste de ces fonctions non terminées doit encore être intégrée explicitement au README.

---

## Étape 6 : Jalon final du niveau 3 et démonstration

- [ ] Dépôt Git propre, avec un historique de commits lisible (non vérifié)
- [x] `README` à jour pour l'installation, le lancement et les comptes de démonstration
- [x] `schema.sql` et `seed.sql` à jour
- [ ] Note de recherche complète, sources incluses (non vérifiée)

**Scénario de démonstration du niveau 3 réalisé sans erreur :** aucun scénario complet n'a été exécuté dans le navigateur.

- [ ] Demander la réinitialisation d'un mot de passe et suivre le lien reçu
- [ ] Vérifier une adresse e-mail à l'inscription
- [ ] Changer le statut d'une commande et consulter son historique
- [ ] Supprimer un élément, le retrouver dans la corbeille, puis le restaurer
- [ ] Montrer une alerte de stock bas et suivre son lien vers la liste filtrée
- [ ] Changer la langue et vérifier qu'elle est conservée après reconnexion
- [ ] Consulter le journal en tant qu'administrateur et y retrouver les actions précédentes
- [ ] Simuler une perte de connexion pendant un envoi de formulaire

**Adresse du dernier commit :** non relevée.

---

## Usage de l'IA

Une ligne par usage significatif (génération de code, correction d'erreur, explication, idée de conception).

| Étape | Outil utilisé | Demande faite (résumée) | Vérification effectuée | Modifications apportées au résultat |
|---|---|---|---|---|
| Mise en œuvre | Copilot SDK dans VS Code | Compléter les parcours clients/commandes, tableau de bord et règles de stock | Tests SQLite, lint PHP, validation Composer et revue de code; HTTP non vérifié | Les deux membres doivent relire/expliquer le code; attribution individuelle non consignée |
| Documentation | Copilot SDK dans VS Code | Renseigner les bilans selon le code livré et ses limites | Contrôle des routes, contrôleurs, vues, schéma, README et test automatisé | Les validations ou décisions personnelles non observables restent à confirmer |

**Un exemple où la réponse de l'IA était fausse ou inadaptée, et la façon de le repérer :** aucun cas précis n'est documenté; à compléter après relecture du binôme.

Le tableau de bord signale le stock bas, mais n'offre pas encore les alertes et liens de filtre attendus pour les commandes en retard.

**Une notion comprise grâce à l'IA et expliquée ici avec les mots du binôme :**

À décider par les deux membres à partir de leur propre expérience; les rapports ne permettent pas de l'inventer.

---

## Journal de séance

Une ligne par séance de travail.

| Date | Durée | Réalisé | Reste à faire | Blocages |
|---|---|---|---|---|
| 11/12/2026 | Durée non consignée | Mise à jour du bilan d'avancement à partir de l'implémentation vérifiable | Vérification navigateur, revue par le binôme et fonctions du niveau 3 non livrées | Aucun parcours HTTP exécuté |

---

## Répartition du travail pour la partie 2

| Membre | Principales contributions |
|---|---|
| Membre 1 (ETU 1) | Contribution individuelle à confirmer par le binôme. |
| Membre 2 (ETU 2) | Contribution individuelle à confirmer par le binôme. |

---

## Bilan final du projet

**Points réussis :** catalogue, commandes, gestion des rôles, panier et profil; stock réservé à la création des lignes et rendu lors d'une annulation; tableau de bord avec chiffre d'affaires payé sur 30 jours et stock bas.

**Difficultés principales du projet :** plusieurs fonctions de confort du niveau 3 sont absentes; la migration des statuts et la cohérence du stock demandent une vérification attentive; le test navigateur n'a pas été fait.

**Notions apprises sur les fondamentaux du web (routes, données envoyées, accès à la base) :** les routes associent une URL et une méthode à un contrôleur; les formulaires POST envoient les changements, protégés par un jeton CSRF; les requêtes SQL préparées et les contraintes/déclencheurs SQLite appliquent les règles de données. À valider avec les mots du binôme.

**Évolution de la façon de travailler avec l'IA entre le niveau 1 et le niveau 3 :** à compléter par le binôme; l'historique disponible indique une utilisation pour l'implémentation, le nettoyage et la documentation, suivie de tests ciblés.

**Points à reprendre avec l'enseignant :** périmètre exigé pour la partie 1, méthode de démonstration, gestion des erreurs réseau et fonctionnalités de corbeille/préférences attendues.
