<?php
// ============================================================
// includes/db.php — Database Connection
// Loads credentials from config.php (project root)
// ============================================================

$config_path = __DIR__ . '/../config.php';

if (!file_exists($config_path)) {
    // If config.php is missing, redirect to installer
    header('Location: ../install.php');
    exit;
}

require_once $config_path;

try {
    $db = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    if (defined('DEBUG_MODE') && DEBUG_MODE) {
        die('<b>Database connection failed:</b> ' . $e->getMessage());
    } else {
        die('Database connection failed. Please contact the administrator.');
    }
}
