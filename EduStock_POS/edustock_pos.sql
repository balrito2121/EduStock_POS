-- EduStock POS: fresh installation schema for MySQL / MariaDB (XAMPP).
-- Non-destructive: does not DROP tables or overwrite existing accounts.
-- If an older edustock_pos has a different schema, back it up and use a fresh database.
CREATE DATABASE IF NOT EXISTS edustock_pos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE edustock_pos;
SET NAMES utf8mb4;
SET time_zone = '+08:00';

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(80) NOT NULL UNIQUE,
    full_name VARCHAR(150) NOT NULL,
    password VARCHAR(255) NOT NULL,
    user_level ENUM('admin','manager','cashier') NOT NULL DEFAULT 'cashier',
    status ENUM('active','inactive') NOT NULL DEFAULT 'inactive',
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS categories (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS suppliers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL UNIQUE,
    contact_person VARCHAR(150) NOT NULL DEFAULT '',
    phone VARCHAR(60) NOT NULL DEFAULT '',
    email VARCHAR(150) NOT NULL DEFAULT '',
    address VARCHAR(255) NOT NULL DEFAULT ''
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS products (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sku VARCHAR(60) NOT NULL UNIQUE,
    barcode VARCHAR(80) NULL UNIQUE,
    supplier_id INT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    category_id INT UNSIGNED NULL,
    cost_price DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    selling_price DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    stock_qty INT UNSIGNED NOT NULL DEFAULT 0,
    reorder_level INT UNSIGNED NOT NULL DEFAULT 10,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_product_supplier FOREIGN KEY (supplier_id) REFERENCES suppliers(id) ON DELETE SET NULL,
    CONSTRAINT fk_product_category FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sales (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    receipt_no VARCHAR(60) NOT NULL UNIQUE,
    cashier_id INT UNSIGNED NOT NULL,
    subtotal DECIMAL(12,2) UNSIGNED NOT NULL,
    discount DECIMAL(12,2) UNSIGNED NOT NULL DEFAULT 0.00,
    total_amount DECIMAL(12,2) UNSIGNED NOT NULL,
    amount_paid DECIMAL(12,2) UNSIGNED NOT NULL,
    change_due DECIMAL(12,2) UNSIGNED NOT NULL,
    payment_method ENUM('Cash','GCash','Card') NOT NULL,
    sale_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_sale_date (sale_date),
    CONSTRAINT fk_sale_cashier FOREIGN KEY (cashier_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS sale_items (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    sale_id INT UNSIGNED NOT NULL,
    product_id INT UNSIGNED NOT NULL,
    product_name VARCHAR(150) NOT NULL,
    product_sku VARCHAR(60) NOT NULL,
    qty INT UNSIGNED NOT NULL,
    unit_price DECIMAL(12,2) UNSIGNED NOT NULL,
    line_total DECIMAL(12,2) UNSIGNED NOT NULL,
    UNIQUE KEY uq_sale_product (sale_id,product_id),
    CONSTRAINT fk_item_sale FOREIGN KEY (sale_id) REFERENCES sales(id),
    CONSTRAINT fk_item_product FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS stock_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    product_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    change_qty INT NOT NULL,
    type ENUM('initial','restock','sale') NOT NULL,
    reason VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_log_date (created_at),
    CONSTRAINT fk_log_product FOREIGN KEY (product_id) REFERENCES products(id),
    CONSTRAINT fk_log_user FOREIGN KEY (user_id) REFERENCES users(id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- DEMO ACCOUNTS: local development only. Passwords are PHP password_hash() hashes.
START TRANSACTION;
INSERT INTO users (username, full_name, password, user_level, status)
SELECT 'admin', 'Demo Admin', '$2y$12$BJfhhuiOPs9v5BwkyWIikukHE3/2oF2i9x4XpMeUAk.vms9cO3XPK', 'admin', 'active'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'admin');
INSERT INTO users (username, full_name, password, user_level, status)
SELECT 'manager', 'Demo Manager', '$2y$12$Fs/x/jiP/PlmMVmSvZNyreImrfzpGBUZzoVA0TkxHTPoQ3Bzv9VmW', 'manager', 'active'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'manager');
INSERT INTO users (username, full_name, password, user_level, status)
SELECT 'cashier', 'Demo Cashier', '$2y$12$/l2bRi40ZYmjEMnD0omSFuJA1Y164pxp04X9BSWB2t2nDNWlTTFC6', 'cashier', 'active'
WHERE NOT EXISTS (SELECT 1 FROM users WHERE username = 'cashier');

-- Sample suppliers are fictional, for classroom demonstration only.
INSERT INTO suppliers (name,contact_person) SELECT 'Demo Writing Supply Co.','Sample contact' WHERE NOT EXISTS (SELECT 1 FROM suppliers WHERE name='Demo Writing Supply Co.');
INSERT INTO suppliers (name,contact_person) SELECT 'Demo Paper & Art Trading','Sample contact' WHERE NOT EXISTS (SELECT 1 FROM suppliers WHERE name='Demo Paper & Art Trading');
-- Sample school supplies and categories. No fake sales are inserted.
INSERT INTO categories (name) SELECT 'Writing Instruments' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Writing Instruments');
INSERT INTO categories (name) SELECT 'Paper & Notebooks' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Paper & Notebooks');
INSERT INTO categories (name) SELECT 'Art & Craft Supplies' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Art & Craft Supplies');
INSERT INTO categories (name) SELECT 'Office & Desk Essentials' WHERE NOT EXISTS (SELECT 1 FROM categories WHERE name = 'Office & Desk Essentials');
INSERT INTO products (sku,barcode,supplier_id,name,category_id,cost_price,selling_price,stock_qty,reorder_level)
SELECT 'WRT-001','DEMO0001',(SELECT id FROM suppliers WHERE name='Demo Writing Supply Co.'),'Black Ballpen',c.id,5.00,10.00,100,10 FROM categories c
WHERE c.name = 'Writing Instruments' AND NOT EXISTS (SELECT 1 FROM products WHERE sku = 'WRT-001');
INSERT INTO products (sku,barcode,supplier_id,name,category_id,cost_price,selling_price,stock_qty,reorder_level)
SELECT 'WRT-002','DEMO0002',(SELECT id FROM suppliers WHERE name='Demo Writing Supply Co.'),'No. 2 Pencil',c.id,4.00,8.00,80,10 FROM categories c
WHERE c.name = 'Writing Instruments' AND NOT EXISTS (SELECT 1 FROM products WHERE sku = 'WRT-002');
INSERT INTO products (sku,barcode,supplier_id,name,category_id,cost_price,selling_price,stock_qty,reorder_level)
SELECT 'PPR-001','DEMO0003',(SELECT id FROM suppliers WHERE name='Demo Paper & Art Trading'),'Spiral Notebook',c.id,22.00,35.00,50,10 FROM categories c
WHERE c.name = 'Paper & Notebooks' AND NOT EXISTS (SELECT 1 FROM products WHERE sku = 'PPR-001');
INSERT INTO products (sku,barcode,supplier_id,name,category_id,cost_price,selling_price,stock_qty,reorder_level)
SELECT 'PPR-002','DEMO0004',(SELECT id FROM suppliers WHERE name='Demo Paper & Art Trading'),'Intermediate Pad',c.id,18.00,30.00,40,10 FROM categories c
WHERE c.name = 'Paper & Notebooks' AND NOT EXISTS (SELECT 1 FROM products WHERE sku = 'PPR-002');
INSERT INTO products (sku,barcode,supplier_id,name,category_id,cost_price,selling_price,stock_qty,reorder_level)
SELECT 'ART-001','DEMO0005',(SELECT id FROM suppliers WHERE name='Demo Paper & Art Trading'),'Crayons (8 colors)',c.id,25.00,40.00,25,5 FROM categories c
WHERE c.name = 'Art & Craft Supplies' AND NOT EXISTS (SELECT 1 FROM products WHERE sku = 'ART-001');
INSERT INTO products (sku,barcode,supplier_id,name,category_id,cost_price,selling_price,stock_qty,reorder_level)
SELECT 'OFC-001','DEMO0006',(SELECT id FROM suppliers WHERE name='Demo Writing Supply Co.'),'Eraser',c.id,3.00,7.00,8,10 FROM categories c
WHERE c.name = 'Office & Desk Essentials' AND NOT EXISTS (SELECT 1 FROM products WHERE sku = 'OFC-001');
INSERT INTO stock_logs (product_id,user_id,change_qty,type,reason)
SELECT p.id,u.id,p.stock_qty,'initial','Demo opening stock' FROM products p CROSS JOIN users u
WHERE u.username='admin' AND p.sku IN ('WRT-001','WRT-002','PPR-001','PPR-002','ART-001','OFC-001') AND p.stock_qty>0
AND NOT EXISTS (SELECT 1 FROM stock_logs l WHERE l.product_id=p.id);
COMMIT;
