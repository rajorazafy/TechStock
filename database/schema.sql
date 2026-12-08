PRAGMA foreign_keys = ON;

BEGIN IMMEDIATE;

CREATE TABLE IF NOT EXISTS users (
    id            INTEGER PRIMARY KEY,
    name          TEXT NOT NULL CHECK (length(trim(name)) > 0),
    email         TEXT NOT NULL COLLATE NOCASE UNIQUE CHECK (email LIKE '%_@_%'),
    password_hash TEXT NOT NULL,
    role          TEXT NOT NULL DEFAULT 'user' CHECK (role IN ('user','manager','admin')),
    is_active     INTEGER NOT NULL DEFAULT 0 CHECK (is_active IN (0,1)),
    token_version INTEGER NOT NULL DEFAULT 0,
    created_at    TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS auth_login_attempts (
    identifier_hash   TEXT PRIMARY KEY,
    failed_attempts   INTEGER NOT NULL CHECK (failed_attempts > 0),
    window_started_at INTEGER NOT NULL,
    locked_until      INTEGER
);

CREATE TABLE IF NOT EXISTS customers (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER UNIQUE REFERENCES users(id) ON DELETE RESTRICT,
    name       TEXT NOT NULL CHECK (length(trim(name)) > 0),
    phone      TEXT NOT NULL,
    address    TEXT,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    deleted_at TEXT
);
CREATE UNIQUE INDEX IF NOT EXISTS ux_customers_phone
    ON customers(phone) WHERE deleted_at IS NULL;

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
    price           INTEGER NOT NULL CHECK (price > 0),
    stock           INTEGER NOT NULL DEFAULT 0 CHECK (stock >= 0),
    warranty_months INTEGER NOT NULL DEFAULT 12 CHECK (warranty_months >= 0),
    image_url       TEXT,
    deleted_at      TEXT
);

CREATE TABLE IF NOT EXISTS orders (
    id          INTEGER PRIMARY KEY,
    customer_id INTEGER NOT NULL REFERENCES customers(id) ON DELETE RESTRICT,
    user_id     INTEGER NOT NULL REFERENCES users(id)     ON DELETE RESTRICT,
    status      TEXT NOT NULL DEFAULT 'pending' CHECK (status IN ('pending','paid','cancelled')),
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
    used_at    TEXT
);

CREATE TABLE IF NOT EXISTS audit_log (
    id         INTEGER PRIMARY KEY,
    user_id    INTEGER REFERENCES users(id) ON DELETE RESTRICT,
    action     TEXT NOT NULL,
    entity     TEXT NOT NULL,
    entity_id  INTEGER,
    created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
);

CREATE INDEX IF NOT EXISTS ix_orders_customer ON orders(customer_id);
CREATE INDEX IF NOT EXISTS ix_orders_created ON orders(created_at);
CREATE INDEX IF NOT EXISTS ix_orders_status ON orders(status);
CREATE INDEX IF NOT EXISTS ix_password_resets_user
    ON password_resets(user_id, used_at);
CREATE INDEX IF NOT EXISTS ix_auth_login_attempts_window
    ON auth_login_attempts(window_started_at);
CREATE INDEX IF NOT EXISTS ix_products_category ON products(category_id);
CREATE INDEX IF NOT EXISTS ix_products_name ON products(name);
CREATE INDEX IF NOT EXISTS ix_products_stock_active
    ON products(stock) WHERE deleted_at IS NULL;
CREATE INDEX IF NOT EXISTS ix_order_lines_order ON order_lines(order_id);

-- Triggers : règles entre plusieurs tables.

CREATE TRIGGER IF NOT EXISTS order_new BEFORE INSERT ON orders
BEGIN
    SELECT RAISE(ABORT, 'nouvelle commande : statut pending obligatoire')
    WHERE NEW.status <> 'pending';

    SELECT RAISE(ABORT, 'client supprime')
    WHERE EXISTS (SELECT 1 FROM customers WHERE id = NEW.customer_id AND deleted_at IS NOT NULL);
END;

CREATE TRIGGER IF NOT EXISTS customer_soft_delete BEFORE UPDATE OF deleted_at ON customers
WHEN NEW.deleted_at IS NOT NULL
 AND EXISTS (SELECT 1 FROM orders WHERE customer_id = OLD.id AND status = 'pending')
BEGIN
    SELECT RAISE(ABORT, 'client avec une commande en attente');
END;

CREATE TRIGGER IF NOT EXISTS line_check BEFORE INSERT ON order_lines
BEGIN
    SELECT RAISE(ABORT, 'commande fermee')
    WHERE (SELECT status FROM orders WHERE id = NEW.order_id) <> 'pending';

    SELECT RAISE(ABORT, 'produit supprime')
    WHERE EXISTS (SELECT 1 FROM products WHERE id = NEW.product_id AND deleted_at IS NOT NULL);

    SELECT RAISE(ABORT, 'prix different du prix du produit')
    WHERE NEW.unit_price <> (SELECT price FROM products WHERE id = NEW.product_id);
END;

CREATE TRIGGER IF NOT EXISTS line_delete_check BEFORE DELETE ON order_lines
WHEN (SELECT status FROM orders WHERE id = OLD.order_id) <> 'pending'
BEGIN
    SELECT RAISE(ABORT, 'commande fermee');
END;

CREATE TRIGGER IF NOT EXISTS line_no_update BEFORE UPDATE ON order_lines
BEGIN
    SELECT RAISE(ABORT, 'ligne non modifiable : supprimer puis ajouter');
END;

CREATE TRIGGER IF NOT EXISTS line_stock_back AFTER DELETE ON order_lines
BEGIN
    UPDATE products SET stock = stock + OLD.quantity WHERE id = OLD.product_id;
END;

CREATE TRIGGER IF NOT EXISTS line_stock_out AFTER INSERT ON order_lines
BEGIN
    UPDATE products SET stock = stock - NEW.quantity WHERE id = NEW.product_id;
END;

CREATE TRIGGER IF NOT EXISTS order_cancel_stock AFTER UPDATE OF status ON orders
WHEN NEW.status = 'cancelled' AND OLD.status <> 'cancelled'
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

CREATE TRIGGER IF NOT EXISTS order_status BEFORE UPDATE OF status ON orders
BEGIN
    SELECT RAISE(ABORT, 'commande annulee : statut definitif')
    WHERE OLD.status = 'cancelled' AND NEW.status <> 'cancelled';

    SELECT RAISE(ABORT, 'commande payee : retour impossible')
    WHERE OLD.status = 'paid' AND NEW.status = 'pending';

    SELECT RAISE(ABORT, 'commande vide : paiement impossible')
    WHERE NEW.status = 'paid'
      AND NOT EXISTS (SELECT 1 FROM order_lines WHERE order_id = OLD.id);
END;

COMMIT;

