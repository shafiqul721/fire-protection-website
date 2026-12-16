<?php
/**
 * Database connection.
 * Optional local overrides belong in config/local.php (copy config/local.example.php).
 */
$localConfig = __DIR__ . '/local.php';
if (is_file($localConfig)) {
    require_once $localConfig;
}

define('DB_HOST', defined('LOCAL_DB_HOST') ? LOCAL_DB_HOST : (getenv('DB_HOST') ?: 'localhost'));
define('DB_NAME', defined('LOCAL_DB_NAME') ? LOCAL_DB_NAME : (getenv('DB_NAME') ?: 'kaiser_fire'));
define('DB_USER', defined('LOCAL_DB_USER') ? LOCAL_DB_USER : (getenv('DB_USER') ?: 'root'));
define('DB_PASS', defined('LOCAL_DB_PASS') ? LOCAL_DB_PASS : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : ''));

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed. Check your local database configuration and confirm that the database has been imported.');
}
