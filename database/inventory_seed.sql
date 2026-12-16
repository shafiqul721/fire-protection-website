-- =========================================================
-- KAISER Fire Protection - Inventory catalogue seed
-- Run AFTER schema.sql and after you have opened the admin
-- Inventory page at least once (that creates the categories table).
--
-- What it does (safe to re-run any number of times):
--   1. Creates / renames the 7 product categories.
--   2. Updates the 24 catalogue items: professional name, category,
--      description and a clean product photo.
--   3. Inserts any item that is missing.
--
-- It NEVER overwrites price or stock on items that already exist,
-- so quantities you have counted or prices you have changed are kept.
--
-- Import with phpMyAdmin (Import tab) or:
--   mysql -u root kaiser_fire < database/inventory_seed.sql
-- =========================================================
SET NAMES utf8mb4;
USE kaiser_fire;

-- Safety net: columns the admin pages rely on (MariaDB / XAMPP)
CREATE TABLE IF NOT EXISTS categories (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
ALTER TABLE products ADD COLUMN IF NOT EXISTS category_id INT NULL DEFAULT NULL;
ALTER TABLE products ADD COLUMN IF NOT EXISTS reorder_level INT NOT NULL DEFAULT 5;

-- 1. Categories: rename the two old names, then make sure all 7 exist
UPDATE categories SET name = 'Fire Alarm Systems'
  WHERE name = 'Fire Alarms'
    AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM categories WHERE name = 'Fire Alarm Systems') x);
UPDATE categories SET name = 'Emergency Lighting & Signage'
  WHERE name IN ('Emergency Lightings', 'Emergency Lighting')
    AND NOT EXISTS (SELECT 1 FROM (SELECT id FROM categories WHERE name = 'Emergency Lighting & Signage') x);

INSERT IGNORE INTO categories (name) VALUES
  ('Fire Alarm Systems'),
  ('Fire Extinguishers'),
  ('Hose Reel Systems'),
  ('Hydrant Systems'),
  ('Sprinkler Systems'),
  ('Suppression Systems'),
  ('Emergency Lighting & Signage');

-- 2. The catalogue (match_name = what the item is called in the database today)
DROP TEMPORARY TABLE IF EXISTS _inv_seed;
CREATE TEMPORARY TABLE _inv_seed (
    match_name  VARCHAR(150) NOT NULL,
    name        VARCHAR(150) NOT NULL,
    category    VARCHAR(100) NOT NULL,
    description TEXT NOT NULL,
    price       DECIMAL(10,2) NOT NULL,
    stock       INT NOT NULL,
    image       VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO _inv_seed (match_name, name, category, description, price, stock, image) VALUES
  ('Fire Alarm Panel', 'Fire Alarm Panel', 'Fire Alarm Systems', 'Central control unit that monitors detectors and call points, displays alarm and fault zones, and drives sounders and strobes throughout the building.', 13000.00, 20, 'assets/images/inventory/fire-alarm-panel.jpg'),
  ('Manual Call Point', 'Manual Call Point', 'Fire Alarm Systems', 'Wall-mounted manual device that lets occupants raise the fire alarm instantly. Installed at exits and along escape routes.', 330.00, 20, 'assets/images/inventory/manual-call-point.jpg'),
  ('Smoke Detector', 'Smoke Detector', 'Fire Alarm Systems', 'Ceiling-mounted detector that senses smoke and signals the alarm panel, giving early warning in offices, corridors and living areas.', 420.00, 20, 'assets/images/inventory/smoke-detector.jpg'),
  ('Sounder Strobe', 'Sounder Strobe', 'Fire Alarm Systems', 'Combined audible sounder and flashing strobe that alerts occupants to a fire, including in noisy areas and for the hearing impaired.', 530.00, 20, 'assets/images/inventory/sounder-strobe.jpg'),
  ('9kg ABC Fire Extinguisher', 'ABC Dry Powder Fire Extinguisher (9kg)', 'Fire Extinguishers', 'Portable 9 kg dry powder extinguisher for Class A, B and C fires. A dependable all-round choice for offices, workshops and warehouses.', 150.00, 20, 'assets/images/inventory/abc-fire-extinguisher-9kg.jpg'),
  ('CO2 Fire Extinguisher (4.5kg)', 'CO2 Fire Extinguisher (4.5kg)', 'Fire Extinguishers', 'Clean-agent CO2 extinguisher that leaves no residue. Ideal for electrical equipment, server rooms and flammable liquid fires.', 179.91, 20, 'assets/images/inventory/co2-fire-extinguisher-4-5kg.jpg'),
  ('Hose Reel Cabinet', 'Hose Reel Cabinet', 'Hose Reel Systems', 'Wall-mounted steel cabinet that houses and protects the hose reel, keeping it secure, visible and ready for use.', 200.00, 20, 'assets/images/inventory/hose-reel-cabinet.jpg'),
  ('Hose Reel Drum', 'Hose Reel Drum', 'Hose Reel Systems', 'Steel drum that stores the fire hose neatly and lets occupants unreel it quickly for first-aid fire fighting.', 300.00, 20, 'assets/images/inventory/hose-reel-drum.jpg'),
  ('Hose Reel Drum & Hose set', 'Hose Reel Drum & Hose Set', 'Hose Reel Systems', 'Complete first-aid fire fighting set: hose reel drum supplied with hose, ready to connect to the water supply.', 500.00, 20, 'assets/images/inventory/hose-reel-drum-hose-set.jpg'),
  ('Hose Reel nozzle', 'Hose Reel Nozzle', 'Hose Reel Systems', 'Hand-held nozzle that controls and directs the water jet from a hose reel during first-aid fire fighting.', 80.00, 20, 'assets/images/inventory/hose-reel-nozzle.jpg'),
  ('Rubber Hose', 'Rubber Hose', 'Hose Reel Systems', 'Flexible, reinforced rubber hose for hose reel systems. Durable, kink-resistant and built for repeated use.', 200.00, 20, 'assets/images/inventory/rubber-hose.jpg'),
  ('Breeching Inlet', 'Breeching Inlet', 'Hydrant Systems', 'Inlet connection through which the fire brigade pumps water into the building''s riser or hydrant pipework.', 590.00, 20, 'assets/images/inventory/breeching-inlet.jpg'),
  ('Canvas Hose', 'Canvas Hose', 'Hydrant Systems', 'Lay-flat canvas fire hose with couplings for hydrant and landing valve use. Easy to deploy and to store.', 250.00, 20, 'assets/images/inventory/canvas-hose.jpg'),
  ('Hose Cradle', 'Hose Cradle', 'Hydrant Systems', 'Wall-mounted cradle that holds the hose in position, ready for quick deployment at a hydrant or landing valve.', 130.00, 20, 'assets/images/inventory/hose-cradle.jpg'),
  ('Hydrant Cabinet', 'Hydrant Cabinet', 'Hydrant Systems', 'Steel cabinet that stores the hydrant hose, nozzle and accessories, keeping equipment protected and within easy reach.', 380.00, 20, 'assets/images/inventory/hydrant-cabinet.jpg'),
  ('Hydrant Landing Valve', 'Hydrant Landing Valve', 'Hydrant Systems', 'Hand-wheel operated valve that connects the fire hose to the building''s riser, giving controlled water supply on each floor.', 430.00, 20, 'assets/images/inventory/hydrant-landing-valve.jpg'),
  ('Hydrant Nozzle', 'Hydrant Nozzle', 'Hydrant Systems', 'Metal nozzle that attaches to the hydrant hose to deliver a directed water jet for fire fighting.', 90.00, 20, 'assets/images/inventory/hydrant-nozzle.jpg'),
  ('Hydrant Pillar', 'Hydrant Pillar', 'Hydrant Systems', 'Free-standing outdoor pillar hydrant giving fire fighters access to the external water main. High-visibility yellow finish.', 490.00, 20, 'assets/images/inventory/hydrant-pillar.jpg'),
  ('Sprinkler Head', 'Sprinkler Head', 'Sprinkler Systems', 'Glass-bulb sprinkler head that activates automatically at its rated temperature, discharging water over the fire area.', 15.00, 20, 'assets/images/inventory/sprinkler-head.jpg'),
  ('Sprinkler Rosette', 'Sprinkler Rosette', 'Sprinkler Systems', 'Chrome-finished cover plate that neatly conceals the ceiling opening around a sprinkler head for a clean, professional finish.', 1.00, 20, 'assets/images/inventory/sprinkler-rosette.jpg'),
  ('Dry Riser Inlet Breeching (4-way)', 'Dry Riser Inlet Breeching (4-way)', 'Suppression Systems', 'Four-way breeching inlet in a wall cabinet, allowing the fire brigade to pump water into the building''s dry riser main.', 620.00, 10, 'assets/images/inventory/dry-riser-inlet-breeching.jpg'),
  ('FM-200 Cylinder Set (Small Room)', 'FM-200 Cylinder Set (Small Room)', 'Suppression Systems', 'FM-200 clean-agent cylinder set for small server rooms and enclosed spaces. Extinguishes fire quickly with no water damage or residue.', 3200.00, 20, 'assets/images/inventory/fm200-cylinder-set.jpg'),
  ('Emergency Directional Light', 'Emergency Directional Light', 'Emergency Lighting & Signage', 'Battery-backed illuminated directional sign that guides occupants along evacuation routes during power outages.', 55.00, 20, 'assets/images/inventory/emergency-directional-light.jpg'),
  ('Emergency Exit Sign (LED, Battery Backup)', 'Emergency Exit Sign (LED, Battery Backup)', 'Emergency Lighting & Signage', 'LED exit sign with battery backup that stays lit during power failures, clearly marking exits for safe evacuation.', 65.00, 20, 'assets/images/inventory/emergency-exit-sign.jpg');

-- 3a. Update items that already exist (price and stock are left alone)
UPDATE products p
JOIN _inv_seed s ON LOWER(p.name) = LOWER(s.match_name) OR LOWER(p.name) = LOWER(s.name)
JOIN categories c ON c.name = s.category
SET p.name = s.name,
    p.description = s.description,
    p.category_id = c.id,
    p.category = s.category,
    p.image = s.image;

-- 3b. Insert items that do not exist yet
INSERT INTO products (name, description, price, image, category, category_id, stock, reorder_level)
SELECT s.name, s.description, s.price, s.image, s.category, c.id, s.stock, 5
FROM _inv_seed s
JOIN categories c ON c.name = s.category
WHERE NOT EXISTS (
    SELECT 1 FROM products p
    WHERE LOWER(p.name) = LOWER(s.name) OR LOWER(p.name) = LOWER(s.match_name)
);

DROP TEMPORARY TABLE IF EXISTS _inv_seed;

-- Quick check: should list 7 categories (24 items in total)
SELECT c.name AS category, COUNT(p.id) AS items
FROM categories c LEFT JOIN products p ON p.category_id = c.id
GROUP BY c.id, c.name ORDER BY c.name;
