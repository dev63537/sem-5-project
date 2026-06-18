<?php
// ============================================================
// configloc.php — LOCAL XAMPP Configuration
// ============================================================
// HOW TO USE:
//   1. Delete (or rename away) configin.php from your XAMPP folder
//   2. Rename THIS file to: config.php
//   Then run the site at: http://localhost/sem-5-project/
// ============================================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'radhika_db');
define('DB_USER', 'root');
define('DB_PASS', '');              // XAMPP default — no password

define('SITE_NAME', 'Radhika Restaurant');
define('SITE_URL', 'http://localhost/sem-5-project'); // NO trailing slash
define('SITE_LOCATION', 'Amreli, Gujarat');

// Session configuration
define('SESSION_TIMEOUT', 3600); // 1 hour

// Upload settings
define('UPLOAD_DIR', __DIR__ . '/assets/images/uploads/');
define('UPLOAD_URL', SITE_URL . '/assets/images/uploads/');
define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024); // 2 MB
define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);

// Status mask delay (seconds before customer sees "Ready")
define('READY_DELAY', 15);

// Show errors locally for easy debugging
define('DEBUG_MODE', true);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
