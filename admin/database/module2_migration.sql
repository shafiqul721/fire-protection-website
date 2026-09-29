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

