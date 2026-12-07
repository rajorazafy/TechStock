-- Données de démonstration (les comptes sont créés par scripts/init_db.php).
INSERT INTO categories (name) VALUES
 ('Ordinateurs portables'), ('Smartphones'), ('Accessoires'), ('Composants'), ('Réseau');

INSERT INTO products (category_id, reference, brand, name, price, stock, warranty_months) VALUES
 (1, 'LAP-001', 'Lenovo',   'Legion 5 15"',         4500000, 5, 24),
 (1, 'LAP-002', 'HP',       'Pavilion 14',          2300000, 8, 12),
 (2, 'PHN-001', 'Samsung',  'Galaxy A55',           1600000, 12, 12),
 (2, 'PHN-002', 'Xiaomi',   'Redmi Note 13',         900000, 20, 12),
 (3, 'ACC-001', 'Logitech', 'Souris sans fil M185',   45000, 40, 6),
 (3, 'ACC-002', 'Anker',    'Chargeur USB-C 65 W',    95000, 3, 12),
 (4, 'CMP-001', 'Kingston', 'SSD NVMe 1 To',         380000, 15, 36),
 (5, 'NET-001', 'TP-Link',  'Routeur Wi-Fi 6',       250000, 10, 24);

INSERT INTO customers (name, phone, address) VALUES
 ('Rakoto Jean',     '0340000001', 'Antananarivo'),
 ('Rasoa Marie',     '0320000002', 'Antsirabe'),
 ('Andry Tech SARL', '0330000003', 'Antananarivo');
