<?php
// ============================================================
// configin.php — INFINITYFREE LIVE Hosting Configuration
// ============================================================
// HOW TO USE:
//   1. Delete configloc.php from your InfinityFree htdocs folder
//   2. Rename THIS file to: config.php
//   Then visit: https://yourname.great-site.net/ (or your custom domain)
// ============================================================
// ⚠ FILL IN YOUR REAL VALUES BELOW BEFORE UPLOADING!
//   Get DB_HOST, DB_NAME, DB_USER from:
//   InfinityFree Control Panel → MySQL Databases
// ============================================================

define('DB_HOST', 'sqlXXX.infinityfree.com');   // ← REPLACE with your exact MySQL hostname from panel
define('DB_NAME', 'if0_XXXXXXXX_radhika_db');   // ← REPLACE with your exact DB name (e.g. if0_12345678_radhika_db)
define('DB_USER', 'if0_XXXXXXXX');              // ← REPLACE with your exact DB username (e.g. if0_12345678)
define('DB_PASS', 'YOUR_DB_PASSWORD_HERE');     // ← REPLACE with your MySQL password

define('SITE_NAME', 'Radhika Restaurant');
define('SITE_URL', 'https://yoursubdomain.great-site.net'); // ← REPLACE with your InfinityFree URL. NO trailing slash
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

// ALWAYS false on live/production — never show PHP errors to visitors
define('DEBUG_MODE', false);

if (DEBUG_MODE) {
    ini_set('display_errors', 1);
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', 0);
    error_reporting(0);
}
