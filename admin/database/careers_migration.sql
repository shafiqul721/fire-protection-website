-- Careers: job openings managed from Admin > Careers and shown on the public site.
-- OPTIONAL: the admin panel creates this table automatically the first time it is needed.
USE kaiser_fire;

CREATE TABLE IF NOT EXISTS careers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(150) NOT NULL,
    type VARCHAR(60) NOT NULL DEFAULT 'Full-Time',
    location VARCHAR(150) NOT NULL DEFAULT '',
    duration VARCHAR(80) NOT NULL DEFAULT '',
    salary VARCHAR(80) NOT NULL DEFAULT 'Negotiable',
    description TEXT NULL,
    requirements TEXT NULL,
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_by INT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO careers (title, type, location, duration, salary, description, requirements)
SELECT 'Admin & Accounts Assistant', 'Intern / Part-Time', 'USJ 10, Taipan', '6 months', 'Negotiable',
       'Support the team with day-to-day administrative and accounts tasks.',
       'Currently studying or recently completed a diploma/degree\nBasic knowledge of Microsoft Office\nOrganised, detail-oriented and willing to learn'
WHERE NOT EXISTS (SELECT 1 FROM careers);