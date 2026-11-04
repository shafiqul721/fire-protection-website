-- =========================================================
-- KAISER Fire Protection — Admin Webpage (Module 2)
-- Migration (RE-RUNNABLE): extends the SAME `kaiser_fire` database
-- used by the customer webpage (Module 1). Run AFTER schema.sql.
--
-- Safe to run more than once: every statement checks whether the
-- column / constraint / table / row already exists, so a partly
-- applied earlier run will simply be completed.
--
-- Requires MariaDB 10.0.2+ (this is what XAMPP ships with).
-- Import via phpMyAdmin (select nothing first, the USE below handles it), or:
--   mysql -u root kaiser_fire < module2_migration.sql
-- =========================================================
USE kaiser_fire;

-- ---------------------------------------------------------
-- Products: category (Inventory page groups/filters by this)
-- and a reorder threshold used to flag "Low stock".
-- ---------------------------------------------------------
ALTER TABLE products
  ADD COLUMN IF NOT EXISTS category VARCHAR(100) NOT NULL DEFAULT 'General' AFTER name,
  ADD COLUMN IF NOT EXISTS reorder_level INT NOT NULL DEFAULT 5 AFTER stock;

UPDATE products SET category = 'Extinguishers'       WHERE name LIKE '%Extinguisher%';
UPDATE products SET category = 'Emergency Lighting'  WHERE name LIKE '%Exit Sign%' OR name LIKE '%Emergency%Light%';
UPDATE products SET category = 'Suppression Systems' WHERE name LIKE '%Dry Riser%' OR name LIKE '%FM-200%';

-- ---------------------------------------------------------
-- Orders: separate the ADMIN fulfilment workflow (approve /
-- reject / dispatch) from the Stripe payment status, so
-- Module 1's checkout flow keeps working untouched.
-- (This is the block whose absence caused the
--  "Unknown column 'fulfillment_status'" error.)
-- ---------------------------------------------------------
ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS fulfillment_status ENUM('pending','approved','rejected','dispatched') NOT NULL DEFAULT 'pending' AFTER status,
  ADD COLUMN IF NOT EXISTS rejection_reason VARCHAR(255) DEFAULT NULL AFTER fulfillment_status;

-- ---------------------------------------------------------
-- Appointments: let admin/staff assign a lead engineer/inspector
-- ---------------------------------------------------------
ALTER TABLE appointments
  ADD COLUMN IF NOT EXISTS assigned_staff_id INT NULL AFTER user_id;

-- -- ALTER TABLE appointments
-- --   ADD CONSTRAINT fk_appt_staff
-- --   FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL;

-- ---------------------------------------------------------
-- Staff tasks (Staff Management "Assign Task" modal)
-- Can optionally link to a job_applications row (ATS screening)
-- or an appointments row (field service), or stand alone.
-- ---------------------------------------------------------
CREATE TABLE IF NOT EXISTS staff_tasks (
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
CREATE TABLE IF NOT EXISTS maintenance_tickets (
    id INT AUTO_INCREMENT PRIMARY KEY,
    product_id INT NULL,
    title VARCHAR(200) NOT NULL,
    description TEXT DEFAULT NULL,
    status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ---------------------------------------------------------
-- Seed staff/admin accounts (only if the email isn't already there).
-- Default password for ALL seeded accounts: Password123!
-- CHANGE THESE before putting the site anywhere near production.
-- ---------------------------------------------------------
INSERT INTO users (name, email, password_hash, role)
SELECT s.name, s.email, s.password_hash, s.role
FROM (
    SELECT 'Admin User' AS name, 'admin@kaiser.com' AS email, '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2' AS password_hash, 'admin' AS role
    UNION ALL SELECT 'Alex Smith',    'alex@kaiser.com',  '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'
    UNION ALL SELECT 'John Doe',      'john@kaiser.com',  '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'
    UNION ALL SELECT 'Sarah Jenkins', 'sarah@kaiser.com', '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'
    UNION ALL SELECT 'Mike Ross',     'mike@kaiser.com',  '$2y$10$P/vhCYYShdKuRB8J.99OqetPYNGvC2zqkXlBGFcImMNQ1ZeluMzN2', 'staff'
) AS s
WHERE NOT EXISTS (SELECT 1 FROM users u WHERE u.email = s.email);

-- ---------------------------------------------------------
-- Quick check: this should list fulfillment_status and rejection_reason
-- ---------------------------------------------------------
SHOW COLUMNS FROM orders LIKE 'fulfillment_status';
-- Adds applicant contact + CV columns to job_applications for resume.php.
ALTER TABLE job_applications ADD COLUMN IF NOT EXISTS email VARCHAR(150) NULL, ADD COLUMN IF NOT EXISTS phone VARCHAR(20) NULL, ADD COLUMN IF NOT EXISTS cover_note TEXT NULL, ADD COLUMN IF NOT EXISTS cv_path VARCHAR(255) NULL, ADD COLUMN IF NOT EXISTS cv_original_name VARCHAR(200) NULL;

  -- Adds a photo column to products (used by the Inventory card view).
-- Run once:  mysql -u root kaiser_fire < admin/database/module5_product_images_migration.sql
-- (IF NOT EXISTS works on MariaDB/XAMPP. On MySQL 8, remove it.)
USE kaiser_fire;
ALTER TABLE products ADD COLUMN IF NOT EXISTS image VARCHAR(255) NULL;

  ALTER TABLE appointments
    ADD CONSTRAINT fk_appt_staff
    FOREIGN KEY (assigned_staff_id) REFERENCES users(id) ON DELETE SET NULL;