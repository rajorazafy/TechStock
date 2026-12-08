PRAGMA foreign_keys = ON;
BEGIN IMMEDIATE;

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

-- Fiches clients de démonstration non associées à un compte.
-- Le script PHP crée aussi un compte admin de démonstration.
INSERT OR IGNORE INTO customers (name, phone, address) VALUES
 ('Rakoto Jean',     '0340000001', 'Antananarivo'),
 ('Rasoa Marie',     '0320000002', 'Antsirabe'),
 ('Andry Tech SARL', '0330000003', 'Antananarivo');

COMMIT;

