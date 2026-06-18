<?php
// ============================================================
// config.php — ACTIVE Database & Site Configuration
// ============================================================
// ► FOR LOCAL XAMPP:  Use the values below as-is.
//                     Run at: http://localhost/sem-5-project/
// ► FOR INFINITYFREE: Replace ALL values below with your
//                     InfinityFree control panel DB details.
//                     Then upload THIS file to htdocs/.
// ============================================================
// HOW TO SWITCH ENVIRONMENTS:
//   LOCAL  → rename configloc.php  to config.php and upload nothing extra
//   ONLINE → rename configin.php   to config.php and fill in your DB values
// ============================================================

define('DB_HOST', 'localhost');        // InfinityFree: sqlXXX.infinityfree.com
define('DB_NAME', 'radhika_db');       // InfinityFree: if0_XXXXXXXX_radhika_db
define('DB_USER', 'root');             // InfinityFree: if0_XXXXXXXX
define('DB_PASS', '');                 // InfinityFree: your MySQL password

define('SITE_NAME', 'Radhika Restaurant');
define('SITE_URL', 'http://localhost/sem-5-project'); // InfinityFree: https://yourname.great-site.net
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

// Debug mode: true = show errors (local dev), false = hide errors (live server)
define('DEBUG_MODE', true); // ← Set to FALSE before uploading to InfinityFree!

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
