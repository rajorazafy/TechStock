# Modèle de données TechStock

```mermaid
erDiagram
    USERS ||--o| CUSTOMERS : "user_id (optionnel et unique)"
    USERS ||--o{ ORDERS : "créateur"
    CUSTOMERS ||--o{ ORDERS : "client"
    ORDERS ||--o{ ORDER_LINES : "lignes"
    PRODUCTS ||--o{ ORDER_LINES : "produit"
    CATEGORIES ||--o{ PRODUCTS : "catégorie"
    USERS ||--o{ PASSWORD_RESETS : "réinitialisations"
    USERS ||--o{ AUDIT_LOG : "acteur"

    USERS {
        int id PK
        string name
        string email UK
        string password_hash
        string role
        bool is_active
        int token_version
        datetime created_at
    }
    CUSTOMERS {
        int id PK
        int user_id FK "optionnel, unique si présent"
        string name
        string phone
        string address
        datetime created_at
        datetime deleted_at
    }
    CATEGORIES {
        int id PK
        string name UK
    }
    PRODUCTS {
        int id PK
        int category_id FK
        string reference UK
        string brand
        string name
        string description
        int price
        int stock
        int warranty_months
        string image_url
        datetime created_at
        datetime deleted_at
    }
    ORDERS {
        int id PK
        int customer_id FK
        int user_id FK
        string status
        datetime created_at
    }
    ORDER_LINES {
        int id PK
        int order_id FK
        int product_id FK
        int quantity
        int unit_price
    }
    PASSWORD_RESETS {
        int id PK
        int user_id FK
        string token_hash UK
        datetime expires_at
        datetime used_at
    }
    AUDIT_LOG {
        int id PK
        int user_id FK "optionnel"
        string action
        string entity
        int entity_id
        datetime created_at
    }
    AUTH_LOGIN_ATTEMPTS {
        string identifier_hash PK
        int failed_attempts
        int window_started_at
        int locked_until
    }
```

Les clients et les produits sont archivés avec `deleted_at`; les commandes conservent leurs lignes et leur prix unitaire historique. Les clés étrangères bloquent la suppression physique d'un enregistrement encore référencé. Les statuts de commande sont `pending`, `paid` et `cancelled`; les déclencheurs SQLite appliquent les règles de réservation et de restitution du stock.

Source de vérité : [`database/schema.sql`](../database/schema.sql).
