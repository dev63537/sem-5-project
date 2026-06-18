<?php
session_start();

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $db_host = trim($_POST['db_host'] ?? 'localhost');
    $db_user = trim($_POST['db_user'] ?? '');
    $db_pass = $_POST['db_pass'] ?? '';
    $db_name = trim($_POST['db_name'] ?? 'radhika_db');
    
    $admin_user = trim($_POST['admin_user'] ?? 'admin');
    $admin_pass = $_POST['admin_pass'] ?? 'admin123';
    
    $cashier_user = trim($_POST['cashier_user'] ?? 'cashier');
    $cashier_pass = $_POST['cashier_pass'] ?? 'cashier123';
    
    $kitchen_user = trim($_POST['kitchen_user'] ?? 'kitchen');
    $kitchen_pass = $_POST['kitchen_pass'] ?? 'kitchen123';

    if (empty($db_user) || empty($db_name) || empty($admin_pass) || empty($cashier_pass) || empty($kitchen_pass)) {
        $error = 'Please fill in all required fields.';
    } else {
        try {
            // 1. Establish connection to MySQL server
            $dsn = "mysql:host=$db_host;charset=utf8mb4";
            $pdo = new PDO($dsn, $db_user, $db_pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
            ]);

            // 2. Create database if not exists (Try to create; ignore privilege errors if it already exists)
            try {
                $pdo->exec("CREATE DATABASE IF NOT EXISTS `$db_name` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            } catch (PDOException $e) {
                // Ignore privilege/syntax errors if host doesn't allow database creation
            }
            $pdo->exec("USE `$db_name`");

            // 3. Read and run database.sql
            $sql_file = __DIR__ . '/database.sql';
            if (!file_exists($sql_file)) {
                throw new Exception("database.sql file not found in the root directory.");
            }
            
            $sql = file_get_contents($sql_file);
            
            // Remove comments and execute statements
            $sql = preg_replace('/--.*\n/', '', $sql);
            $statements = array_filter(array_map('trim', explode(';', $sql)));
            
            foreach ($statements as $stmt) {
                if (!empty($stmt)) {
                    $pdo->exec($stmt);
                }
            }

            // 4. Insert Default Roles
            $stmt = $pdo->prepare("INSERT INTO roles (id, name) VALUES (?, ?) ON DUPLICATE KEY UPDATE name = VALUES(name)");
            $stmt->execute([1, 'admin']);
            $stmt->execute([2, 'cashier']);
            $stmt->execute([3, 'kitchen']);

            // 5. Hash passwords and insert users
            $hash_admin = password_hash($admin_pass, PASSWORD_DEFAULT);
            $hash_cashier = password_hash($cashier_pass, PASSWORD_DEFAULT);
            $hash_kitchen = password_hash($kitchen_pass, PASSWORD_DEFAULT);

            // Clean users table first to avoid duplicate primary key issues on fresh reinstall
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0; DELETE FROM users; ALTER TABLE users AUTO_INCREMENT = 1; SET FOREIGN_KEY_CHECKS = 1;");

            $stmt = $pdo->prepare("INSERT INTO users (username, password, role_id, name) VALUES (?, ?, ?, ?)");
            $stmt->execute([$admin_user, $hash_admin, 1, 'Radhika Owner/Admin']);
            $stmt->execute([$cashier_user, $hash_cashier, 2, 'Radhika Cashier Desk']);
            $stmt->execute([$kitchen_user, $hash_kitchen, 3, 'Radhika Kitchen Team']);

            // 6. Insert Default Tables (15 tables)
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0; DELETE FROM tables; ALTER TABLE tables AUTO_INCREMENT = 1; SET FOREIGN_KEY_CHECKS = 1;");
            $stmt = $pdo->prepare("INSERT INTO tables (id, table_number, status) VALUES (?, ?, 'active')");
            for ($i = 1; $i <= 15; $i++) {
                $stmt->execute([$i, "Table $i"]);
            }

            // 7. Insert Default Categories
            $pdo->exec("SET FOREIGN_KEY_CHECKS = 0; DELETE FROM categories; ALTER TABLE categories AUTO_INCREMENT = 1; SET FOREIGN_KEY_CHECKS = 1;");
            $categories = ['Gujarati', 'Punjabi', 'Chinese', 'South Indian', 'Fast Food', 'Beverages', 'Desserts'];
            $stmt = $pdo->prepare("INSERT INTO categories (name, sort_order) VALUES (?, ?)");
            foreach ($categories as $index => $cat) {
                $stmt->execute([$cat, $index + 1]);
            }

            // 8. Insert Default Settings
            $pdo->exec("DELETE FROM settings; ALTER TABLE settings AUTO_INCREMENT = 1;");
            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)");
            $stmt->execute(['restaurant_name', 'Radhika Restaurant']);
            $stmt->execute(['restaurant_location', 'Amreli, Gujarat']);
            $stmt->execute(['ready_delay', '15']); // Customer sees "Ready" 15 seconds after kitchen finishes

            // 9. Write config.php to project root
            $site_url = ((!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http')
                . '://' . $_SERVER['HTTP_HOST']
                . str_replace('/install.php', '', $_SERVER['PHP_SELF']);

            $config_content = "<?php\n"
                . "// ============================================================\n"
                . "// config.php — Generated by install.php on " . date('Y-m-d H:i:s') . "\n"
                . "// To switch environments:\n"
                . "//   LOCAL  → rename configloc.php to config.php\n"
                . "//   ONLINE → rename configin.php  to config.php (fill in DB values)\n"
                . "// ============================================================\n\n"
                . "define('DB_HOST', " . var_export($db_host, true) . ");\n"
                . "define('DB_NAME', " . var_export($db_name, true) . ");\n"
                . "define('DB_USER', " . var_export($db_user, true) . ");\n"
                . "define('DB_PASS', " . var_export($db_pass, true) . ");\n\n"
                . "define('SITE_NAME', 'Radhika Restaurant');\n"
                . "define('SITE_URL', " . var_export(rtrim($site_url, '/'), true) . ");\n"
                . "define('SITE_LOCATION', 'Amreli, Gujarat');\n\n"
                . "// Session configuration\n"
                . "define('SESSION_TIMEOUT', 3600);\n\n"
                . "// Upload settings\n"
                . "define('UPLOAD_DIR', __DIR__ . '/assets/images/uploads/');\n"
                . "define('UPLOAD_URL', SITE_URL . '/assets/images/uploads/');\n"
                . "define('MAX_UPLOAD_SIZE', 2 * 1024 * 1024);\n"
                . "define('ALLOWED_IMAGE_TYPES', ['image/jpeg', 'image/png', 'image/webp']);\n\n"
                . "// Status mask delay\n"
                . "define('READY_DELAY', 15);\n\n"
                . "// Debug mode: true = show errors (local), false = hide errors (live)\n"
                . "define('DEBUG_MODE', " . ($db_host === 'localhost' ? 'true' : 'false') . ");\n\n"
                . "if (DEBUG_MODE) {\n"
                . "    ini_set('display_errors', 1);\n"
                . "    error_reporting(E_ALL);\n"
                . "} else {\n"
                . "    ini_set('display_errors', 0);\n"
                . "    error_reporting(0);\n"
                . "}\n";

            file_put_contents(__DIR__ . '/config.php', $config_content);

            // 10. Create uploads folder
            $uploads_dir = __DIR__ . '/assets/images/uploads';
            if (!is_dir($uploads_dir)) {
                mkdir($uploads_dir, 0755, true);
            }

            $success = 'Installation completed successfully! Database initialized and <code>config.php</code> has been written.';
        } catch (Exception $e) {
            $error = 'Installation failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Radhika Restaurant - Installation Wizard</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600;700&family=Playfair+Display:ital,wght@0,600;0,800;1,600&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/style.css" rel="stylesheet">
    <style>
        :root {
            --bg-color: #121212;
            --card-bg: #1E1E1E;
            --gold-accent: #D4AF37;
            --warm-orange: #E67E22;
            --text-color: #FFFFFF;
            --text-muted: #A0A0A0;
        }
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: 'Outfit', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 40px 15px;
        }
        .install-container {
            max-width: 650px;
            width: 100%;
        }
        .card {
            background-color: var(--card-bg);
            border: 1px solid rgba(212, 175, 55, 0.15);
            border-top: 5px solid var(--gold-accent);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
        }
        .restaurant-title {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            color: var(--gold-accent);
            letter-spacing: 1px;
        }
        .btn-gold {
            background: linear-gradient(135deg, var(--gold-accent), var(--warm-orange));
            color: #000000;
            font-weight: 600;
            border: none;
            transition: all 0.3s ease;
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(230, 126, 34, 0.4);
            color: #000000;
        }
        .form-control {
            background-color: #151515;
            border: 1px solid #333333;
            color: #FFFFFF;
        }
        .form-control:focus {
            background-color: #1a1a1a;
            border-color: var(--gold-accent);
            color: #FFFFFF;
            box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.25);
        }
        .form-label {
            color: var(--text-muted);
            font-weight: 500;
        }
        .section-divider {
            border-top: 1px solid rgba(255, 255, 255, 0.1);
            margin: 25px 0;
        }
        .alert-success {
            background-color: rgba(40, 167, 69, 0.2);
            border: 1px solid #28a745;
            color: #2fed6d;
        }
        .alert-danger {
            background-color: rgba(220, 53, 69, 0.2);
            border: 1px solid #dc3545;
            color: #ff6b7a;
        }
    </style>
</head>
<body>

<div class="install-container">
    <div class="text-center mb-4">
        <h1 class="restaurant-title mb-1">Radhika Restaurant</h1>
        <p class="text-muted">Amreli, Gujarat — Setup & Database Installation Wizard</p>
    </div>

    <div class="card p-4 md-p-5">
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert">
                <strong>Error:</strong> <?php echo htmlspecialchars($error); ?>
            </div>
        <?php endif; ?>

        <?php if ($success): ?>
            <div class="alert alert-success" role="alert">
                <strong>Success!</strong> <?php echo htmlspecialchars($success); ?>
            </div>
            <div class="text-center mt-4">
                <p class="text-white-50">Please delete this file (<code>install.php</code>) from your server for security.</p>
                <div class="d-grid gap-2">
                    <a href="index.php" class="btn btn-gold py-2">Go to Customer Menu</a>
                    <a href="login.php" class="btn btn-outline-light py-2">Go to Admin/Staff Login</a>
                </div>
            </div>
        <?php else: ?>
            <form method="POST" action="">
                <h4 class="mb-3 text-gold-accent" style="color: var(--gold-accent);">1. Database Server Configuration</h4>
                <div class="row g-3">
                    <div class="col-md-6">
                        <label for="db_host" class="form-label">Database Host</label>
                        <input type="text" class="form-control" id="db_host" name="db_host" value="localhost" required>
                    </div>
                    <div class="col-md-6">
                        <label for="db_name" class="form-label">Database Name</label>
                        <input type="text" class="form-control" id="db_name" name="db_name" value="radhika_db" required>
                    </div>
                    <div class="col-md-6">
                        <label for="db_user" class="form-label">Database Username</label>
                        <input type="text" class="form-control" id="db_user" name="db_user" placeholder="e.g. root" required>
                    </div>
                    <div class="col-md-6">
                        <label for="db_pass" class="form-label">Database Password</label>
                        <input type="password" class="form-control" id="db_pass" name="db_pass" placeholder="Leave blank if none">
                    </div>
                </div>

                <div class="section-divider"></div>

                <h4 class="mb-3" style="color: var(--gold-accent);">2. System Users Configuration</h4>
                
                <div class="mb-3">
                    <h6 class="text-white">Admin (Full Control)</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="text" class="form-control" name="admin_user" value="admin" placeholder="Admin Username" required>
                        </div>
                        <div class="col-6">
                            <input type="password" class="form-control" name="admin_pass" value="admin123" placeholder="Admin Password" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <h6 class="text-white">Cashier (Order Validation)</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="text" class="form-control" name="cashier_user" value="cashier" placeholder="Cashier Username" required>
                        </div>
                        <div class="col-6">
                            <input type="password" class="form-control" name="cashier_pass" value="cashier123" placeholder="Cashier Password" required>
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <h6 class="text-white">Kitchen Staff (Food Preparation)</h6>
                    <div class="row g-2">
                        <div class="col-6">
                            <input type="text" class="form-control" name="kitchen_user" value="kitchen" placeholder="Kitchen Username" required>
                        </div>
                        <div class="col-6">
                            <input type="password" class="form-control" name="kitchen_pass" value="kitchen123" placeholder="Kitchen Password" required>
                        </div>
                    </div>
                </div>

                <div class="d-grid mt-4">
                    <button type="submit" class="btn btn-gold py-2">Install & Initialize Database</button>
                </div>
            </form>
        <?php endif; ?>
    </div>
</div>

</body>
</html>
