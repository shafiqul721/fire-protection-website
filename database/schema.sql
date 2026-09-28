-- =========================================================
-- KAISER Fire Protection - Customer Webpage (Module 1)
-- Database schema for XAMPP (MySQL / MariaDB)
-- Import this via phpMyAdmin or:
--   mysql -u root -p < schema.sql
-- =========================================================

CREATE DATABASE IF NOT EXISTS kaiser_fire CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE kaiser_fire;

-- ---------------------------------------------------------
-- Users (customer / staff / admin)
-- Module 1 only actively uses 'customer'. Staff/Admin roles
-- and their dashboards are out of scope for this module and
-- will be built in Module 2 (back office).
-- ---------------------------------------------------------
CREATE TABLE users (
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
CREATE TABLE service_categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    slug VARCHAR(60) NOT NULL UNIQUE,
    name VARCHAR(150) NOT NULL,
    tagline VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO service_categories (slug, name, tagline) VALUES
('installation', 'Project Engineering & Installation', 'Custom mechanical and electrical (M&E) design, layout integration, wiring, piping, and full turn-key setup to meet local and international authority standards (e.g., Bomba / NFPA).'),
('maintenance', 'Maintenance & Inspection Services', 'Routine testing, authority compliance inspections, safety audits, and scheduled upkeep to ensure all systems perform reliably during an emergency.'),
('supply', 'Fire Equipment Supply & Sales', 'Hardware, standalone units, emergency safety devices, and portable equipment supplied for building fire protection.');

CREATE TABLE service_items (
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
CREATE TABLE appointments (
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
CREATE TABLE products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    description TEXT DEFAULT NULL,
    price DECIMAL(10,2) NOT NULL,
    image VARCHAR(255) DEFAULT NULL,
    category VARCHAR(100) NOT NULL DEFAULT 'General',
    stock INT NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO products (name, description, price, image, category, stock) VALUES
('ABC Dry Powder Fire Extinguisher (2kg)', 'Portable dry powder extinguisher suitable for Class A, B & C fires.', 89.00, 'product-extinguisher.jpg', 'Fire Extinguishers', 50),
('CO2 Fire Extinguisher (4.5kg)', 'Clean-agent CO2 extinguisher, ideal for electrical fires.', 149.00, 'product-co2.jpg', 'Fire Extinguishers', 30),
('Emergency Exit Sign (LED, Battery Backup)', 'Battery-backed illuminated exit sign for power-outage guidance.', 65.00, 'product-exitsign.jpg', 'Emergency Lighting & Signage', 40),
('Emergency Directional Light', 'Battery-backed emergency lamp for evacuation routes.', 55.00, 'product-emergencylight.jpg', 'Emergency Lighting & Signage', 40),
('Dry Riser Inlet Breeching (4-way)', 'External breeching inlet for dry riser fire-fighting mains.', 620.00, 'product-dryriser.jpg', 'Dry Riser Systems', 10),
('FM-200 Cylinder Set (Small Room)', 'Clean-agent gaseous suppression hardware for server/enclosure rooms.', 3200.00, 'product-fm200.jpg', 'Suppression Systems', 5);

-- ---------------------------------------------------------
-- Orders / Cart checkout (Stripe)
-- refund_status tracks the refund itself separately from the order's
-- status: a cancelled order's refund may still be "processing" for
-- several business days before it's actually "completed".
-- ---------------------------------------------------------
CREATE TABLE orders (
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
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE order_items (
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
-- ---------------------------------------------------------
CREATE TABLE order_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    rating TINYINT NOT NULL,
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Job applications
-- ---------------------------------------------------------
CREATE TABLE job_applications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    email VARCHAR(150) NOT NULL,
    phone VARCHAR(30) NOT NULL,
    job_position VARCHAR(150) NOT NULL,
    notes TEXT DEFAULT NULL,
    cv_filename VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

---------------------------------------------------------
--Update existing products to add a category column and set appropriate categories based on product names
---------------------------------------------------------
ALTER TABLE products
  ADD COLUMN category VARCHAR(100) NOT NULL DEFAULT 'General' AFTER image;

UPDATE products SET category = 'Fire Extinguishers'
  WHERE name LIKE '%Extinguisher%';
UPDATE products SET category = 'Emergency Lighting & Signage'
  WHERE name LIKE '%Exit Sign%' OR name LIKE '%Emergency%Light%';
UPDATE products SET category = 'Dry Riser Systems'
  WHERE name LIKE '%Dry Riser%';
UPDATE products SET category = 'Suppression Systems'
  WHERE name LIKE '%FM-200%';

-- 1. Missing table (the current error)
CREATE TABLE IF NOT EXISTS order_feedback (
    id INT AUTO_INCREMENT PRIMARY KEY,
    order_id INT NOT NULL UNIQUE,
    rating TINYINT NOT NULL,
    comment TEXT DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (order_id) REFERENCES orders(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 2. Columns the order pages also need on `orders`
ALTER TABLE orders
  MODIFY COLUMN status ENUM('pending','paid','failed','cancelled','refunded') NOT NULL DEFAULT 'pending',
  ADD COLUMN IF NOT EXISTS delivery_status ENUM('processing','shipped','out_for_delivery','delivered') NOT NULL DEFAULT 'processing',
  ADD COLUMN IF NOT EXISTS refund_status ENUM('none','processing','completed') NOT NULL DEFAULT 'none',
  ADD COLUMN IF NOT EXISTS cancel_reason VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS stripe_session_id VARCHAR(255) DEFAULT NULL,
  ADD COLUMN IF NOT EXISTS stripe_payment_intent_id VARCHAR(255) DEFAULT NULL;