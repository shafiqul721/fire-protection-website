-- =========================================================
-- KAISER Fire Protection — Admin Webpage (Module 2)
-- Migration: extends the SAME `kaiser_fire` database used by
-- the customer webpage (Module 1). Run this AFTER schema.sql.
-- Import via phpMyAdmin, or:
--   mysql -u root kaiser_fire < module2_migration.sql
-- =========================================================
USE kaiser_fire;

-- ---------------------------------------------------------
-- Products: add a category (Inventory page groups/filters by this)
-- and a reorder threshold used to flag "Low stock".
-- ---------------------------------------------------------
ALTER TABLE products
  ADD COLUMN category VARCHAR(100) NOT NULL DEFAULT 'General' AFTER name,
  ADD COLUMN reorder_level INT NOT NULL DEFAULT 5 AFTER stock;

UPDATE products SET category = 'Extinguishers' WHERE name LIKE '%Extinguisher%';
UPDATE products SET category = 'Emergency Lighting' WHERE name LIKE '%Exit Sign%' OR name LIKE '%Emergency%Light%';
UPDATE products SET category = 'Suppression Systems' WHERE name LIKE '%Dry Riser%' OR name LIKE '%FM-200%';

-- ---------------------------------------------------------
-- Orders: separate the ADMIN fulfilment workflow (approve /
-- reject / dispatch) from the Stripe payment status, so
-- Module 1's checkout flow keeps working untouched.
-- ---------------------------------------------------------
ALTER TABLE orders
  ADD COLUMN fulfillment_status ENUM('pending','approved','rejected','dispatched') NOT NULL DEFAULT 'pending' AFTER status,
  ADD COLUMN rejection_reason VARCHAR(255) DEFAULT NULL AFTER fulfillment_status;

-- ---------------------------------------------------------
-- Appointments: let admin/staff assign a lead engineer/inspector
-- ---------------------------------------------------------
ALTER TABLE appointments
  ADD COLUMN assigned_staff_id INT NULL AFTER user_id,
  ADD CONSTRAINT fk_appt_staff FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL;

-- ---------------------------------------------------------
-- Staff tasks (Staff Management "Assign Task" modal)
-- Can optionally link to a job_applications row (ATS screening)
-- or an appointments row (field service), or stand alone.
-- ---------------------------------------------------------
CREATE TABLE staff_tasks (
    id INT AUTO_INCREMENT PRIMARY KEY,
    staff_id INT NOT NULL,
    category ENUM('Field Service / Inspection','ATS Applicant Screening','Project Installation') NOT NULL,
    title VARCHAR(200) NOT NULL,
    notes TEXT DEFAULT NULL,
    related_application_id INT NULL,
    related_appointment_id INT NULL,
    due_at DATETIME DEFAULT NULL,
    priority ENUM('Low','Medium','High') NOT NULL DEFAULT 'Medium',
    status ENUM('assigned','in_progress','completed') NOT NULL DEFAULT 'assigned',
    progress TINYINT UNSIGNED NOT NULL DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (related_application_id) REFERENCES job_applications(id) ON DELETE SET NULL,
    FOREIGN KEY (related_appointment_id) REFERENCES appointments(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Maintenance tickets (Inventory page "Log Maintenance")
-- ---------------------------------------------------------
CREATE TABLE maintenance_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Seed a couple of staff/admin accounts + sample operational
-- data so the dashboard isn't empty on first login.
-- Default password for BOTH seeded accounts: Password123!
-- (hash below is password_hash('Password123!', PASSWORD_DEFAULT))
-- CHANGE THESE before putting the site anywhere near production.
-- ---------------------------------------------------------
INSERT INTO users (name, email, password_hash, role) VALUES
('Admin User', 'admin@kaiser.com', '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'admin'),
('Alex Smith', 'alex@kaiser.com', '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'),
('John Doe', 'john@kaiser.com', '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'),
('Sarah Jenkins', 'sarah@kaiser.com', '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'),
('Mike Ross', 'mike@kaiser.com', '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff');

-- Adds applicant contact + CV columns to job_applications for resume.php.
-- Run once:  mysql -u root kaiser_fire < admin/database/module4_resume_migration.sql
-- (Uses IF NOT EXISTS — supported by MariaDB/XAMPP. On MySQL 8, remove "IF NOT EXISTS" and skip columns you already have.)
USE kaiser_fire;
ALTER TABLE job_applications
  ADD COLUMN IF NOT EXISTS email VARCHAR(150) NULL,
  ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL,
  ADD COLUMN IF NOT EXISTS cover_note TEXT NULL,
  ADD COLUMN IF NOT EXISTS cv_path VARCHAR(255) NULL,
  ADD COLUMN IF NOT EXISTS cv_original_name VARCHAR(200) NULL;

  -- Adds a photo column to products (used by the Inventory card view).
-- Run once:  mysql -u root kaiser_fire < admin/database/module5_product_images_migration.sql
-- (IF NOT EXISTS works on MariaDB/XAMPP. On MySQL 8, remove it.)
USE kaiser_fire;
ALTER TABLE products ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;

-- =========================================================
-- KAISER Fire Protection — Admin Webpage
-- Seed data: categorizes the client's product photo set (Fire_Equipment.zip)
-- into 5 categories and 20 products. Copy the uploads/products/ folder from
-- this delivery into your project root BEFORE running this file, or the
-- product photos will show as missing.
-- Requires module3_categories_migration.sql and module5_product_images_migration.sql
-- to have been run already.
--   mysql -u root kaiser_fire < admin/database/module6_product_seed.sql
-- =========================================================
USE kaiser_fire;

-- 1) Categories — INSERT IGNORE relies on categories.name being UNIQUE,
--    so this is safe to re-run and won't duplicate categories you already have.
INSERT IGNORE INTO categories (name) VALUES
  ('Fire Extinguisher'),
  ('Hose Reel System'),
  ('Hydrant System'),
  ('Sprinkler System'),
  ('Fire Alarm');

-- 2) Products (default stock 20, reorder level 5 — adjust after import as needed)
INSERT INTO products (name, category_id, description, price, stock, reorder_level, image)
VALUES
  ('2kg CO2 Fire Extinguisher', (SELECT id FROM categories WHERE name = 'Fire Extinguisher'), NULL, 180.00, 20, 5, 'uploads/products/fire-extinguisher-2kg-co2-fire-extinguisher.jpg'),
  ('9kg ABC Fire Extinguisher', (SELECT id FROM categories WHERE name = 'Fire Extinguisher'), NULL, 150.00, 20, 5, 'uploads/products/fire-extinguisher-9jg-abc-fire-extinguisher.jpg'),
  ('Hose Reel Cabinet', (SELECT id FROM categories WHERE name = 'Hose Reel System'), NULL, 200.00, 20, 5, 'uploads/products/hose-reel-hose-reel-cabinet.jpg'),
  ('Hose Reel Drum & Hose set', (SELECT id FROM categories WHERE name = 'Hose Reel System'), NULL, 500.00, 20, 5, 'uploads/products/hose-reel-hose-reel-drum-hose-set.jpg'),
  ('Hose Reel Drum', (SELECT id FROM categories WHERE name = 'Hose Reel System'), NULL, 300.00, 20, 5, 'uploads/products/hose-reel-hose-reel-drum.jpg'),
  ('Hose Reel nozzle', (SELECT id FROM categories WHERE name = 'Hose Reel System'), NULL, 80.00, 20, 5, 'uploads/products/hose-reel-hose-reel-nozzle.jpg'),
  ('Rubber Hose', (SELECT id FROM categories WHERE name = 'Hose Reel System'), NULL, 200.00, 20, 5, 'uploads/products/hose-reel-rubber-hose.jpg'),
  ('Breeching Inlet', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 590.00, 20, 5, 'uploads/products/hydrant-breeching-inlet.jpg'),
  ('Canvas Hose', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 250.00, 20, 5, 'uploads/products/hydrant-canvas-hose.jpg'),
  ('Hose Cradle', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 130.00, 20, 5, 'uploads/products/hydrant-hose-cradle.jpg'),
  ('Hydrant Cabinet', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 380.00, 20, 5, 'uploads/products/hydrant-hydrant-cabinet.jpg'),
  ('Hydrant Landing Valve', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 430.00, 20, 5, 'uploads/products/hydrant-hydrant-landing-valve.jpg'),
  ('Hydrant Nozzle', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 90.00, 20, 5, 'uploads/products/hydrant-hydrant-nozzle.jpg'),
  ('Hydrant Pillar', (SELECT id FROM categories WHERE name = 'Hydrant System'), NULL, 490.00, 20, 5, 'uploads/products/hydrant-hydrant-pillar.jpg'),
  ('Sprinkler Head', (SELECT id FROM categories WHERE name = 'Sprinkler System'), NULL, 15.00, 20, 5, 'uploads/products/sprinkler-sprinkler-head.jpg'),
  ('Sprinkler Rosette', (SELECT id FROM categories WHERE name = 'Sprinkler System'), NULL, 1.00, 20, 5, 'uploads/products/sprinkler-sprinkler-rossette.jpg'),
  ('Fire Alarm Panel', (SELECT id FROM categories WHERE name = 'Fire Alarm'), NULL, 13000.00, 20, 5, 'uploads/products/fire-alarm-fire-alarm-panel.jpg'),
  ('Manual Call Point', (SELECT id FROM categories WHERE name = 'Fire Alarm'), NULL, 330.00, 20, 5, 'uploads/products/fire-alarm-manual-call-point.jpg'),
  ('Smoke Detector', (SELECT id FROM categories WHERE name = 'Fire Alarm'), NULL, 420.00, 20, 5, 'uploads/products/fire-alarm-smoke-detetcor.jpg'),
  ('Sounder Strobe', (SELECT id FROM categories WHERE name = 'Fire Alarm'), NULL, 530.00, 20, 5, 'uploads/products/fire-alarm-sounder-strobe.jpg');