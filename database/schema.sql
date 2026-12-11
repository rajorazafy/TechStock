PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY,
    name          TEXT NOT NULL CHECK (length(trim(name)) > 0),
    email         TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (email LIKE '%_@_%'),
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','manager','admin')),
    is_active     INTEGER NOT NULL DEFAULT 0 CHECK (is_active IN (0,1)),
    email_verified_at TEXT,
    pending_email TEXT COLLATE NOCASE,
    token_version INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_users_pending_email
    ON users(pending_email) WHERE pending_email IS NOT NULL;

CREATE TABLE IF NOT EXISTS auth_login_attempts (
    identifier_hash   TEXT PRIMARY KEY,
    failed_attempts   INTEGER NOT NULL CHECK (failed_attempts > 0),
    window_started_at INTEGER NOT NULL,
    locked_until      INTEGER
);

CREATE TABLE IF NOT EXISTS customers (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER REFERENCES users(id) ON DELETE SET NULL,
    name       TEXT NOT NULL CHECK (length(trim(name)) > 0),
    phone      TEXT NOT NULL,
    address    TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_customers_phone
    ON customers(phone) WHERE deleted_at IS NULL;
CREATE UNIQUE INDEX IF NOT EXISTS ux_customers_user_id
    ON customers(user_id) WHERE user_id IS NOT NULL;

CREATE TABLE IF NOT EXISTS categories (
    id   INTEGER PRIMARY KEY,
    name TEXT NOT NULL COLLATE NOCASE UNIQUE
);

CREATE TABLE IF NOT EXISTS products (
    id              INTEGER PRIMARY KEY,
    category_id     INTEGER NOT NULL REFERENCES categories(id) ON DELETE RESTRICT,
    reference       TEXT NOT NULL UNIQUE,
    brand           TEXT,
    name            TEXT NOT NULL CHECK (length(trim(name)) > 0),
    description     TEXT,
    price           INTEGER NOT NULL CHECK (price > 0),
    stock           INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    warranty_months INTEGER NOT NULL DEFAULT 12 CHECK (warranty_months >= 0),
    image_url       TEXT,
    created_at      TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at      TEXT
);

CREATE TABLE IF NOT EXISTS orders (
    id          INTEGER PRIMARY KEY,
    customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    user_id     INTEGER NOT NULL REFERENCES users(id)     ON DELETE RESTRICT,
    status      TEXT NOT NULL DEFAULT 'pending'
                CHECK (status IN ('pending','paid','cancelled')),
    created_at  TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS order_lines (
    id         INTEGER PRIMARY KEY,
    order_id   INTEGER NOT NULL REFERENCES orders(id)   ON DELETE RESTRICT,
    product_id INTEGER NOT NULL REFERENCES products(id) ON DELETE RESTRICT,
    quantity   INTEGER NOT NULL CHECK (quantity > 0),
    unit_price INTEGER NOT NULL CHECK (unit_price > 0),
    UNIQUE (order_id, product_id)
);

CREATE TABLE IF NOT EXISTS password_resets (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at    TEXT
);

CREATE TABLE IF NOT EXISTS audit_log (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER REFERENCES users(id) ON DELETE RESTRICT,
    action     TEXT NOT NULL,
    entity     TEXT NOT NULL,
    entity_id  INTEGER,
    details    TEXT NOT NULL DEFAULT '{}',
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_verification_tokens (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    purpose    TEXT NOT NULL CHECK (purpose IN ('verify', 'change')),
    email      TEXT NOT NULL COLLATE NOCASE,
    token_hash TEXT NOT NULL UNIQUE,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    used_at    TEXT
);

CREATE TABLE IF NOT EXISTS auth_action_limits (
    action          TEXT NOT NULL,
    identifier_hash TEXT NOT NULL,
    attempt_count   INTEGER NOT NULL CHECK (attempt_count > 0),
    window_started_at INTEGER NOT NULL,
    PRIMARY KEY (action, identifier_hash)
);

CREATE INDEX IF NOT EXISTS ix_orders_customer ON orders(customer_id);
CREATE INDEX IF NOT EXISTS ix_orders_created ON orders(created_at);
CREATE INDEX IF NOT EXISTS ix_orders_status ON orders(status);
CREATE INDEX IF NOT EXISTS ix_orders_user_created ON orders(user_id, created_at);
CREATE INDEX IF NOT EXISTS ix_password_resets_user
    ON password_resets(user_id, used_at);
CREATE INDEX IF NOT EXISTS ix_email_verification_tokens_user
    ON email_verification_tokens(user_id, purpose, used_at);
CREATE INDEX IF NOT EXISTS ix_auth_login_attempts_window
    ON auth_login_attempts(window_started_at);
CREATE INDEX IF NOT EXISTS ix_audit_log_created
    ON audit_log(created_at DESC, id DESC);
CREATE INDEX IF NOT EXISTS ix_audit_log_action_created
    ON audit_log(action, created_at DESC);
CREATE INDEX IF NOT EXISTS ix_audit_log_user_created
    ON audit_log(user_id, created_at DESC);
CREATE INDEX IF NOT EXISTS ix_products_category ON products(category_id);
CREATE INDEX IF NOT EXISTS ix_products_name ON products(name);
CREATE INDEX IF NOT EXISTS ix_products_name_nocase ON products(name COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS ix_products_reference_nocase ON products(reference COLLATE NOCASE);
CREATE INDEX IF NOT EXISTS ix_products_stock_active
    ON products(stock) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS ix_order_lines_order ON order_lines(order_id);
CREATE INDEX IF NOT EXISTS ix_customers_name_nocase ON customers(name COLLATE NOCASE);

-- Triggers : regles entre plusieurs tables.
-- Une ligne reserve le stock lors de son ajout. L'annulation le restitue.

DROP TRIGGER IF EXISTS order_new;
DROP TRIGGER IF EXISTS order_customer_owner_insert;
DROP TRIGGER IF EXISTS order_customer_owner_update;
DROP TRIGGER IF EXISTS customer_soft_delete;
DROP TRIGGER IF EXISTS line_check;
DROP TRIGGER IF EXISTS line_no_update;
DROP TRIGGER IF EXISTS line_delete_check;
DROP TRIGGER IF EXISTS order_status;
DROP TRIGGER IF EXISTS order_validate_stock;
DROP TRIGGER IF EXISTS order_cancel_stock;
DROP TRIGGER IF EXISTS order_no_delete;
DROP TRIGGER IF EXISTS line_stock_out;
DROP TRIGGER IF EXISTS line_stock_restore;

CREATE TRIGGER IF NOT EXISTS order_new BEFORE INSERT ON orders
BEGIN
    SELECT RAISE(ABORT, 'nouvelle commande : statut pending obligatoire')
    WHERE NEW.status <> 'pending';

    SELECT RAISE(ABORT, 'client supprime')
    WHERE EXISTS (SELECT 1 FROM customers WHERE id = NEW.customer_id AND deleted_at IS NOT NULL);
END;

CREATE TRIGGER IF NOT EXISTS order_customer_owner_insert BEFORE INSERT ON orders
BEGIN
    SELECT RAISE(ABORT, 'client non associe au compte')
    WHERE EXISTS (SELECT 1 FROM users WHERE id = NEW.user_id AND role = 'user')
      AND NOT EXISTS (
          SELECT 1 FROM customers
          WHERE id = NEW.customer_id AND user_id = NEW.user_id AND deleted_at IS NULL
      );
END;

CREATE TRIGGER IF NOT EXISTS order_customer_owner_update
BEFORE UPDATE OF customer_id, user_id ON orders
BEGIN
    SELECT RAISE(ABORT, 'client non associe au compte')
    WHERE EXISTS (SELECT 1 FROM users WHERE id = NEW.user_id AND role = 'user')
      AND NOT EXISTS (
          SELECT 1 FROM customers
          WHERE id = NEW.customer_id AND user_id = NEW.user_id AND deleted_at IS NULL
      );
END;

CREATE TRIGGER IF NOT EXISTS customer_soft_delete BEFORE UPDATE OF deleted_at ON customers
WHEN NEW.deleted_at IS NOT NULL
 AND EXISTS (SELECT 1 FROM orders WHERE customer_id = OLD.id AND status = 'pending')
BEGIN
    SELECT RAISE(ABORT, 'client avec une commande en cours');
END;

CREATE TRIGGER IF NOT EXISTS line_check BEFORE INSERT ON order_lines
BEGIN
    SELECT RAISE(ABORT, 'commande non modifiable : statut pending obligatoire')
    WHERE (SELECT status FROM orders WHERE id = NEW.order_id) <> 'pending';

    SELECT RAISE(ABORT, 'produit supprime')
    WHERE EXISTS (SELECT 1 FROM products WHERE id = NEW.product_id AND deleted_at IS NOT NULL);

    SELECT RAISE(ABORT, 'prix different du prix du produit')
    WHERE NEW.unit_price <> (SELECT price FROM products WHERE id = NEW.product_id);
END;

CREATE TRIGGER IF NOT EXISTS line_stock_out AFTER INSERT ON order_lines
BEGIN
    UPDATE products SET stock = stock - NEW.quantity WHERE id = NEW.product_id;
END;

CREATE TRIGGER IF NOT EXISTS line_no_update BEFORE UPDATE ON order_lines
BEGIN
    SELECT RAISE(ABORT, 'ligne non modifiable : supprimer puis ajouter');
END;

CREATE TRIGGER IF NOT EXISTS line_delete_check BEFORE DELETE ON order_lines
WHEN (SELECT status FROM orders WHERE id = OLD.order_id) <> 'pending'
BEGIN
    SELECT RAISE(ABORT, 'commande non modifiable : statut pending obligatoire');
END;

CREATE TRIGGER IF NOT EXISTS line_stock_restore AFTER DELETE ON order_lines
BEGIN
    UPDATE products SET stock = stock + OLD.quantity WHERE id = OLD.product_id;
END;

CREATE TRIGGER IF NOT EXISTS order_status BEFORE UPDATE OF status ON orders
BEGIN
    SELECT RAISE(ABORT, 'commande annulee : statut definitif')
    WHERE OLD.status = 'cancelled' AND NEW.status <> OLD.status;

    SELECT RAISE(ABORT, 'transition interdite : retour a pending')
    WHERE OLD.status = 'paid' AND NEW.status = 'pending';

    SELECT RAISE(ABORT, 'commande vide : paiement impossible')
    WHERE OLD.status = 'pending' AND NEW.status = 'paid'
      AND NOT EXISTS (SELECT 1 FROM order_lines WHERE order_id = OLD.id);
END;

CREATE TRIGGER IF NOT EXISTS order_cancel_stock AFTER UPDATE OF status ON orders
WHEN OLD.status IN ('pending','paid') AND NEW.status = 'cancelled'
BEGIN
    UPDATE products
    SET stock = stock + (
        SELECT quantity FROM order_lines
        WHERE order_id = NEW.id AND product_id = products.id
    )
    WHERE id IN (SELECT product_id FROM order_lines WHERE order_id = NEW.id);
END;

CREATE TRIGGER IF NOT EXISTS order_no_delete BEFORE DELETE ON orders
BEGIN
    SELECT RAISE(ABORT, 'commande non supprimable : annuler');
END;

COMMIT;
