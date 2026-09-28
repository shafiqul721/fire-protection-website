<?php
/**
 * Database connection (XAMPP defaults: user "root", empty password).
 * Edit these 4 lines to match your local MySQL setup.
 */
define('DB_HOST', 'localhost');
define('DB_NAME', 'kaiser_fire');
define('DB_USER', 'root');
define('DB_PASS', '');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Make sure XAMPP MySQL is running and the "kaiser_fire" database has been imported. (' . $e->getMessage() . ')');
}
