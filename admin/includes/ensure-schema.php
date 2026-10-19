<?php
/**
 * Self-healing schema guard for the Module 2 admin pages.
 * Adds any column / table the admin pages need if it is missing.
 * Works on MySQL and MariaDB. $pdo must be connected to kaiser_fire.
 */

if (!function_exists('schema_column_exists')) {
    function schema_column_exists(PDO $pdo, string $table, string $column): bool {
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?"
        );
        $st->execute([$table, $column]);
        return (int) $st->fetchColumn() > 0;
    }

    function schema_table_exists(PDO $pdo, string $table): bool {
        $st = $pdo->prepare(
            "SELECT COUNT(*) FROM information_schema.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?"
        );
        $st->execute([$table]);
        return (int) $st->fetchColumn() > 0;
    }

    function schema_add_column(PDO $pdo, string $table, string $column, string $definition): void {
        if (schema_table_exists($pdo, $table) && !schema_column_exists($pdo, $table, $column)) {
            $pdo->exec("ALTER TABLE `$table` ADD COLUMN `$column` $definition");
        }
    }
}

function ensure_admin_schema(PDO $pdo): void {
    // products
    schema_add_column($pdo, 'products', 'category', "VARCHAR(100) NOT NULL DEFAULT 'General'");
    schema_add_column($pdo, 'products', 'reorder_level', "INT NOT NULL DEFAULT 5");

    // orders (the columns that caused the fatal error)
    schema_add_column($pdo, 'orders', 'fulfillment_status',
        "ENUM('pending','approved','rejected','dispatched') NOT NULL DEFAULT 'pending'");
    schema_add_column($pdo, 'orders', 'rejection_reason', "VARCHAR(255) DEFAULT NULL");

    // cancellation request workflow (customer requests, admin approves/rejects)
    schema_add_column($pdo, 'orders', 'cancel_reason', "VARCHAR(255) DEFAULT NULL");
    schema_add_column($pdo, 'orders', 'cancel_status',
        "ENUM('none','requested','approved','rejected') NOT NULL DEFAULT 'none'");
    schema_add_column($pdo, 'orders', 'cancel_requested_at', "DATETIME DEFAULT NULL");
    schema_add_column($pdo, 'orders', 'cancel_reject_reason', "VARCHAR(255) DEFAULT NULL");

    // appointments
    schema_add_column($pdo, 'appointments', 'assigned_staff_id', "INT NULL");

    // staff_tasks
    if (!schema_table_exists($pdo, 'staff_tasks')) {
        $pdo->exec("CREATE TABLE staff_tasks (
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
            FOREIGN KEY (staff_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB");
    }

    // maintenance_tickets
    if (!schema_table_exists($pdo, 'maintenance_tickets')) {
        $pdo->exec("CREATE TABLE maintenance_tickets (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NULL,
            title VARCHAR(200) NOT NULL,
            description TEXT DEFAULT NULL,
            status ENUM('open','in_progress','resolved') NOT NULL DEFAULT 'open',
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (product_id) REFERENCES products(id) ON DELETE SET NULL
        ) ENGINE=InnoDB");
    }
}