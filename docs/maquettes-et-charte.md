# Maquettes et charte TechStock

## Maquettes fonctionnelles

Les blocs ci-dessous sont des croquis de structure des pages existantes, pas des captures d'écran.

### Catalogue

```text
+----------------------------------------------------------+
| TechStock   Accueil   Catalogue   Connexion              |
+----------------------------------------------------------+
| Catalogue                                      Nouveau   |
| Recherche [nom / référence / marque]   Catégorie [v]     |
|                                                          |
| Produit       Référence   Catégorie   Prix      Stock   |
| Produit A     REF-001     Accessoires  45 000 Ar  12    |
| Produit B     REF-002     Téléphones   95 000 Ar   3    |
|                                                          |
|                         Page 1 sur N  [Précédent][Suiv.] |
+----------------------------------------------------------+
```

### Commandes

```text
+----------------------------------------------------------+
| Commandes                                   Nouvelle     |
| Recherche [numéro / client / produit] Statut [v]         |
| Du [date] Au [date]                         [Filtrer]    |
| N°      Date         Client      Lignes   Total   Statut |
| #100    11/12/2026   Client A       2   140 000   En attente |
|                                                          |
|                         Page 1 sur N  [Précédent][Suiv.] |
+----------------------------------------------------------+
```

### Tableau de bord

```text
+----------------------------------------------------------+
| Back-office                                              |
| Commandes aujourd'hui : N       Par statut : ...         |
| Période [7 / 30 / 90 jours]                         [OK] |
| Chiffre d'affaires : ... Ar                             |
| Évolution quotidienne                                    |
| Date       | Barre de montant                   | Total  |
| 2026-12-10 | ███████████                        | ... Ar |
| 2026-12-11 | █████                              | ... Ar |
| Stock faible (5 unités ou moins)                        |
+----------------------------------------------------------+
```

Sur écran étroit, le menu et les filtres passent sur plusieurs lignes, les formulaires de commande s'empilent et le tableau de bord conserve des barres lisibles. Un essai réel sur téléphone et un retour d'une personne extérieure restent à faire.

## Charte visuelle

| Élément | Valeur |
|---|---|
| Police | Police système, sans dépendance externe |
| Texte principal | `#172033` |
| Fond général | `#f4f6fa` |
| Fond des cartes | `#ffffff` |
| Action principale / lien | `#155eef` |
| Erreur | `#b42318` |
| Succès | `#05603a` |
| Accent d'erreur | `#912018` sur `#fef3f2` |
| Bordures | `#dfe4ec` |

Contrastes calculés selon la formule WCAG pour les couleurs actuellement définies dans `public/css/style.css` :

| Texte / fond | Contraste |
|---|---:|
| `#172033` / `#f4f6fa` | 15.04:1 |
| `#155eef` / `#ffffff` (liens et bouton) | 5.41:1 |
| `#b42318` / `#ffffff` | 6.57:1 |
| `#667085` / `#ffffff` | 4.97:1 |
| `#05603a` / `#ecfdf3` | 7.26:1 |
| `#912018` / `#fef3f2` | 7.97:1 |

Les couples de texte courant listés dépassent le seuil WCAG AA de 4.5:1. Le contrôle automatisé de contraste et la vérification visuelle sur appareils restent à effectuer.
