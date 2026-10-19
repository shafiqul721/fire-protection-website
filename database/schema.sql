-- =========================================================
-- KAISER Fire Protection - Customer Webpage (Module 1)
-- Database schema for XAMPP (MySQL / MariaDB)
-- Import this via phpMyAdmin or:
--   mysql -u root -p < schema
--
-- This file is safe to import more than once:
--   * every table uses CREATE TABLE IF NOT EXISTS
--   * seed data is only inserted if it isn't already there
--   * upgrade steps only add columns that are missing
-- Nothing is dropped, so existing data is never destroyed.
-- =========================================================

CREATE DATABASE IF NOT EXISTS kaiser_fire CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kaiser_fire;

-- ---------------------------------------------------------
-- Users (customer / staff / admin)
-- Module 1 only actively uses 'customer'. Staff/Admin roles
-- and their dashboards are out of scope for this module and
-- will be built in Module 2 (back office).
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    phone VARCHAR(30) DEFAULT NULL,
    role ENUM('customer','staff','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Services catalogue (the 3 core service categories)
-- Used to drive product.php tabs consistently from the DB
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS service_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    tagline VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

-- INSERT IGNORE: slug is UNIQUE, so re-importing won't create duplicates
INSERT IGNORE INTO service_categories (slug, name, tagline) VALUES
('installation', 'Project Engineering & Installation', 'Custom mechanical and electrical (M&E) design, layout integration, wiring, piping, and full turn-key setup to meet local and international authority standards (e.g., Bomba / NFPA).'),
('maintenance', 'Maintenance & Inspection Services', 'Routine testing, authority compliance inspections, safety audits, and scheduled upkeep to ensure all systems perform reliably during an emergency.'),
('supply', 'Fire Equipment Supply & Sales', 'Hardware, standalone units, emergency safety devices, and portable equipment supplied for building fire protection.');

CREATE TABLE IF NOT EXISTS service_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category_id INT NOT NULL,
    title VARCHAR(150) NOT NULL,
    description TEXT NOT NULL,
    sort_order INT DEFAULT 0,
    FOREIGN KEY (category_id) REFERENCES service_categories(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Appointments (Project Engineering & Installation / Maintenance & Inspection)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS appointments (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    service_type ENUM('Project Engineering & Installation','Maintenance & Inspection Service') NOT NULL,
    company_name VARCHAR(150) DEFAULT NULL,
    address TEXT DEFAULT NULL,
    comments TEXT DEFAULT NULL,
    status ENUM('pending','confirmed','completed','cancelled') NOT NULL DEFAULT 'pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Products (Fire Equipment Supply & Sales)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Upgrade helper: adds a column only if it doesn't exist yet.
-- Works on both MySQL and MariaDB (unlike ADD COLUMN IF NOT EXISTS,
-- which is MariaDB-only). Removed again at the end of this file.
-- ---------------------------------------------------------
DROP PROCEDURE IF EXISTS add_column_if_missing;

DELIMITER $$
CREATE PROCEDURE add_column_if_missing(
    IN p_table VARCHAR(64),
    IN p_column VARCHAR(64),
    IN p_definition TEXT
)
BEGIN
    IF NOT EXISTS (
        SELECT 1 FROM information_schema.COLUMNS
        WHERE TABLE_SCHEMA = DATABASE()
          AND TABLE_NAME = p_table
          AND COLUMN_NAME = p_column
    ) THEN
        SET @ddl = CONCAT('ALTER TABLE `', p_table, '` ADD COLUMN `', p_column, '` ', p_definition);
        PREPARE stmt FROM @ddl;
        EXECUTE stmt;
        DEALLOCATE PREPARE stmt;
    END IF;
END$$
DELIMITER ;

-- ---------------------------------------------------------
-- Update existing products: add a category column (only if an older
-- database is missing it) and set categories based on product names
-- ---------------------------------------------------------
CALL add_column_if_missing('products', 'category', 'VARCHAR(100) NOT NULL DEFAULT ''General'' AFTER image');

-- Seed products only if the table is empty (prevents duplicates on re-import)
INSERT INTO products (name, description, price, image, category, stock)
SELECT * FROM (
    SELECT 'ABC Dry Powder Fire Extinguisher (2kg)', 'Portable dry powder extinguisher suitable for Class A, B & C fires.', 89.00, 'product-extinguisher.jpg', 'Fire Extinguishers', 50
    UNION ALL
    SELECT 'CO2 Fire Extinguisher (4.5kg)', 'Clean-agent CO2 extinguisher, ideal for electrical fires.', 149.00, 'product-co2.jpg', 'Fire Extinguishers', 30
    UNION ALL
    SELECT 'Emergency Exit Sign (LED, Battery Backup)', 'Battery-backed illuminated exit sign for power-outage guidance.', 65.00, 'product-exitsign.jpg', 'Emergency Lighting & Signage', 40
    UNION ALL
    SELECT 'Emergency Directional Light', 'Battery-backed emergency lamp for evacuation routes.', 55.00, 'product-emergencylight.jpg', 'Emergency Lighting & Signage', 40
    UNION ALL
    SELECT 'Dry Riser Inlet Breeching (4-way)', 'External breeching inlet for dry riser fire-fighting mains.', 620.00, 'product-dryriser.jpg', 'Dry Riser Systems', 10
    UNION ALL
    SELECT 'FM-200 Cylinder Set (Small Room)', 'Clean-agent gaseous suppression hardware for server/enclosure rooms.', 3200.00, 'product-fm200.jpg', 'Suppression Systems', 5
) AS seed
WHERE NOT EXISTS (SELECT 1 FROM products);

-- Only touches rows still on the default 'General', so manual edits are kept
UPDATE products SET category = 'Fire Extinguishers'
  WHERE category = 'General' AND name LIKE '%Extinguisher%';
UPDATE products SET category = 'Emergency Lighting & Signage'
  WHERE category = 'General' AND (name LIKE '%Exit Sign%' OR name LIKE '%Emergency%Light%');
UPDATE products SET category = 'Dry Riser Systems'
  WHERE category = 'General' AND name LIKE '%Dry Riser%';
UPDATE products SET category = 'Suppression Systems'
  WHERE category = 'General' AND name LIKE '%FM-200%';

-- ---------------------------------------------------------
-- Orders / Cart checkout (Stripe)
-- refund_status tracks the refund itself separately from the order's
-- status: a cancelled order's refund may still be "processing" for
-- several business days before it's actually "completed".
--
-- Cancellation is a REQUEST workflow: the customer submits a mandatory
-- reason (cancel_reason, cancel_status = 'requested'); an admin then
-- approves (refund issued) or rejects (cancel_reject_reason). Approval is
-- only allowed while the order has not been delivered.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS orders (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NOT NULL,
    subtotal DECIMAL(10,2) NOT NULL,
    delivery_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
    tax DECIMAL(10,2) NOT NULL DEFAULT 0,
    total DECIMAL(10,2) NOT NULL,
    status ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
    delivery_status ENUM('processing','shipped','out_for_delivery','delivered') NOT NULL DEFAULT 'processing',
    refund_status ENUM('none','processing','completed') NOT NULL DEFAULT 'none',
    stripe_session_id VARCHAR(255) DEFAULT NULL,
    stripe_payment_intent_id VARCHAR(255) DEFAULT NULL,
    cancel_reason VARCHAR(255) DEFAULT NULL,
    cancel_status ENUM('none','requested','approved','rejected') NOT NULL DEFAULT 'none',
    cancel_requested_at DATETIME DEFAULT NULL,
    cancel_reject_reason VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS order_items (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL,
    product_id INT NOT NULL,
    quantity INT NOT NULL DEFAULT 1,
    price DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE,
    FOREIGN KEY (product_id) REFERENCES products(id)
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Customer feedback on a completed (delivered) order
-- (this also covers the "missing table" fix for older databases)
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS order_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    rating TINYINT NOT NULL,
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Columns the order pages also need on `orders`
-- (no-ops on a fresh install; adds anything missing on older databases)
-- ---------------------------------------------------------
ALTER TABLE orders
  MODIFY COLUMN status ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending';

CALL add_column_if_missing('orders', 'delivery_status', 'ENUM(''processing'',''shipped'',''out_for_delivery'',''delivered'') NOT NULL DEFAULT ''processing''');
CALL add_column_if_missing('orders', 'refund_status', 'ENUM(''none'',''processing'',''completed'') NOT NULL DEFAULT ''none''');
CALL add_column_if_missing('orders', 'cancel_reason', 'VARCHAR(255) DEFAULT NULL');
CALL add_column_if_missing('orders', 'stripe_session_id', 'VARCHAR(255) DEFAULT NULL');
CALL add_column_if_missing('orders', 'stripe_payment_intent_id', 'VARCHAR(255) DEFAULT NULL');

-- Cancellation REQUEST workflow (customer asks -> admin approves/rejects).
-- cancel_reason (above) holds the customer's mandatory reason.
CALL add_column_if_missing('orders', 'cancel_status', 'ENUM(''none'',''requested'',''approved'',''rejected'') NOT NULL DEFAULT ''none''');
CALL add_column_if_missing('orders', 'cancel_requested_at', 'DATETIME DEFAULT NULL');
CALL add_column_if_missing('orders', 'cancel_reject_reason', 'VARCHAR(255) DEFAULT NULL');

-- ---------------------------------------------------------
-- Job applications
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS job_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    job_position VARCHAR(150) NOT NULL,
    notes TEXT DEFAULT NULL,
    cv_filename VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Clean up the helper procedure
-- ---------------------------------------------------------
DROP PROCEDURE IF EXISTS add_column_if_missing;