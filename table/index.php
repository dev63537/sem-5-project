<?php
session_start();

// If database is not configured yet, redirect to install wizard
if (!file_exists('../includes/db.php')) {
    header("Location: ../install.php");
    exit;
}

require_once '../includes/db.php';

$table_id = intval($_GET['id'] ?? 0);

if ($table_id > 0) {
    try {
        // Verify table in the database
        $stmt = $db->prepare("SELECT * FROM tables WHERE id = ? AND status = 'active'");
        $stmt->execute([$table_id]);
        $table = $stmt->fetch();
        
        if ($table) {
            $_SESSION['table_id'] = $table['id'];
            $_SESSION['table_number'] = $table['table_number'];
            
            // Redirect to customer menu page with table set
            header("Location: ../index.php?table_detected=" . $table_id);
            exit;
        }
    } catch (PDOException $e) {
        // Fallback in case table query fails
    }
}

// If invalid table, clear any existing session table and redirect
unset($_SESSION['table_id']);
unset($_SESSION['table_number']);
header("Location: ../index.php?invalid_table=1");
exit;
