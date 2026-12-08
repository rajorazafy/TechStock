PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

-- Compte admin de démonstration, mot de passe : demo1234.
INSERT OR IGNORE INTO users (name, email, password_hash, role, is_active)
VALUES (
    'Administrateur',
    'admin@techstock.test',
    '$2y$12$r5OYETn2ao.P/LurCU8wp./6SWDm2GtxB3YF8LtzzOb928y4B98x6',
    'admin',
    1
);

INSERT OR IGNORE INTO categories (name) VALUES
 ('Ordinateurs portables'),
 ('Smartphones'),
 ('Accessoires'),
 ('Composants'),
 ('Réseau');

INSERT OR IGNORE INTO products
    (category_id, reference, brand, name, price, stock, warranty_months, image_url)
VALUES
 (1, 'LAP-001', 'Lenovo',   'Legion 5 15"',          4500000, 5, 24,
  'https://placehold.co/800x600/png?text=Lenovo+Legion+5'),
 (1, 'LAP-002', 'HP',       'Pavilion 14',           2300000, 8, 12,
  'https://placehold.co/800x600/png?text=HP+Pavilion+14'),
 (2, 'PHN-001', 'Samsung',  'Galaxy A55',            1600000, 12, 12,
  'https://placehold.co/800x600/png?text=Samsung+Galaxy+A55'),
 (2, 'PHN-002', 'Xiaomi',   'Redmi Note 13',          900000, 20, 12,
  'https://placehold.co/800x600/png?text=Xiaomi+Redmi+Note+13'),
 (3, 'ACC-001', 'Logitech', 'Souris sans fil M185',     45000, 40, 6,
  'https://placehold.co/800x600/png?text=Logitech+M185'),
 (3, 'ACC-002', 'Anker',    'Chargeur USB-C 65 W',      95000, 3, 12,
  'https://placehold.co/800x600/png?text=Anker+USB-C+65W'),
 (4, 'CMP-001', 'Kingston', 'SSD NVMe 1 To',           380000, 15, 36,
  'https://placehold.co/800x600/png?text=Kingston+NVMe+1TB'),
 (5, 'NET-001', 'TP-Link',  'Routeur Wi-Fi 6',         250000, 10, 24,
  'https://placehold.co/800x600/png?text=TP-Link+WiFi+6');

-- Fiches clients de démonstration. Fanja Rabe n'a aucune commande : elle sert à tester la suppression.
-- Le script PHP crée aussi un compte admin de démonstration.
INSERT OR IGNORE INTO customers (name, phone, address) VALUES
 ('Rakoto Jean',     '0340000001', 'Antananarivo'),
 ('Rasoa Marie',     '0320000002', 'Antsirabe'),
 ('Andry Tech SARL', '0330000003', 'Antananarivo'),
 ('Fanja Rabe',      '0340000004', 'Toamasina');

-- Commandes de démonstration pour les indicateurs du back-office.
INSERT OR IGNORE INTO orders (id, customer_id, user_id, status, created_at) VALUES
 (1,
  (SELECT id FROM customers WHERE phone = '0340000001'),
  (SELECT id FROM users WHERE email = 'admin@techstock.test'),
  'draft', datetime('now', '-2 hours')),
 (2,
  (SELECT id FROM customers WHERE phone = '0320000002'),
  (SELECT id FROM users WHERE email = 'admin@techstock.test'),
  'draft', datetime('now', '-1 day')),
 (3,
  (SELECT id FROM customers WHERE phone = '0330000003'),
  (SELECT id FROM users WHERE email = 'admin@techstock.test'),
  'draft', datetime('now', '-3 days')),
 (4,
  (SELECT id FROM customers WHERE phone = '0340000001'),
  (SELECT id FROM users WHERE email = 'admin@techstock.test'),
  'draft', datetime('now', '-10 days'));

INSERT OR IGNORE INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT 1, p.id, 1, p.price
FROM products p
JOIN orders o ON o.id = 1 AND o.status = 'draft'
WHERE p.reference = 'LAP-001'
  AND NOT EXISTS (
      SELECT 1 FROM order_lines ol WHERE ol.order_id = o.id AND ol.product_id = p.id
  );

INSERT OR IGNORE INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT 2, p.id, 1, p.price
FROM products p
JOIN orders o ON o.id = 2 AND o.status = 'draft'
WHERE p.reference = 'PHN-001'
  AND NOT EXISTS (
      SELECT 1 FROM order_lines ol WHERE ol.order_id = o.id AND ol.product_id = p.id
  );

INSERT OR IGNORE INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT 2, p.id, 2, p.price
FROM products p
JOIN orders o ON o.id = 2 AND o.status = 'draft'
WHERE p.reference = 'ACC-001'
  AND NOT EXISTS (
      SELECT 1 FROM order_lines ol WHERE ol.order_id = o.id AND ol.product_id = p.id
  );

INSERT OR IGNORE INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT 3, p.id, 1, p.price
FROM products p
JOIN orders o ON o.id = 3 AND o.status = 'draft'
WHERE p.reference = 'LAP-002'
  AND NOT EXISTS (
      SELECT 1 FROM order_lines ol WHERE ol.order_id = o.id AND ol.product_id = p.id
  );

INSERT OR IGNORE INTO order_lines (order_id, product_id, quantity, unit_price)
SELECT 4, p.id, 1, p.price
FROM products p
JOIN orders o ON o.id = 4 AND o.status = 'draft'
WHERE p.reference = 'CMP-001'
  AND NOT EXISTS (
      SELECT 1 FROM order_lines ol WHERE ol.order_id = o.id AND ol.product_id = p.id
  );

-- Commande 1 : draft. Commande 2 : validated (le stock diminue). Commande 3 : cancelled.
-- Commande 4 : validated puis delivered.
UPDATE orders SET status = 'validated' WHERE id IN (2, 4) AND status = 'draft';
UPDATE orders SET status = 'delivered' WHERE id = 4 AND status = 'validated';
UPDATE orders SET status = 'cancelled' WHERE id = 3 AND status = 'draft';

COMMIT;

