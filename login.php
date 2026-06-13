<?php
session_start();

// Redirect if already logged in
if (isset($_SESSION['user_id']) && isset($_SESSION['role_id'])) {
    $role = intval($_SESSION['role_id']);
    if ($role === 1) {
        header("Location: admin/dashboard.php");
    } elseif ($role === 2) {
        header("Location: cashier/dashboard.php");
    } elseif ($role === 3) {
        header("Location: kitchen/dashboard.php");
    }
    exit;
}

if (!file_exists(__DIR__ . '/includes/db.php')) {
    header("Location: install.php");
    exit;
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // CSRF verification
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!verify_csrf_token($csrf_token)) {
        $error = 'Invalid request verification token.';
    } else {
        $username = clean($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($username) || empty($password)) {
            $error = 'Please enter both username and password.';
        } else {
            try {
                $stmt = $db->prepare("SELECT u.*, r.name AS role_name FROM users u JOIN roles r ON u.role_id = r.id WHERE u.username = ?");
                $stmt->execute([$username]);
                $user = $stmt->fetch();

                if ($user && password_verify($password, $user['password'])) {
                    // Password matches! Generate session
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    $_SESSION['role_id'] = intval($user['role_id']);
                    $_SESSION['role_name'] = $user['role_name'];
                    $_SESSION['name'] = $user['name'];
                    
                    // Regenerate session ID for security (session fixation protection)
                    session_regenerate_id(true);

                    // Redirect based on role
                    $role_id = intval($user['role_id']);
                    if ($role_id === 1) {
                        header("Location: admin/dashboard.php");
                    } elseif ($role_id === 2) {
                        header("Location: cashier/dashboard.php");
                    } elseif ($role_id === 3) {
                        header("Location: kitchen/dashboard.php");
                    }
                    exit;
                } else {
                    $error = 'Invalid username or password.';
                }
            } catch (PDOException $e) {
                $error = 'Database error. Please contact admin.';
            }
        }
    }
}

$page_title = "Staff Login";
// Generate token for form
$token = generate_csrf_token();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Radhika Restaurant - Staff Login</title>
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <style>
        :root {
            --bg-color: #121212;
            --card-bg: #1E1E1E;
            --gold-accent: #D4AF37;
            --warm-orange: #E67E22;
            --text-color: #FFFFFF;
            --text-muted: #A0A0A0;
            --border-color: rgba(212, 175, 55, 0.15);
        }
        body {
            background-color: var(--bg-color);
            color: var(--text-color);
            font-family: 'Outfit', sans-serif;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }
        .login-card {
            background-color: var(--card-bg);
            border: 1px solid var(--border-color);
            border-top: 5px solid var(--gold-accent);
            border-radius: 12px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.5);
            max-width: 420px;
            width: 100%;
            padding: 35px 25px;
        }
        .brand-title {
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
            padding: 10px 12px;
        }
        .form-control:focus {
            background-color: #1a1a1a;
            border-color: var(--gold-accent);
            color: #FFFFFF;
            box-shadow: 0 0 0 0.25rem rgba(212, 175, 55, 0.25);
        }
        .alert-danger {
            background-color: rgba(220, 53, 69, 0.15);
            border: 1px solid #dc3545;
            color: #ff6b7a;
            font-size: 0.9rem;
        }
    </style>
</head>
<body>

<div class="login-card">
    <div class="text-center mb-4">
        <!-- Logo SVG -->
        <svg class="mb-3" width="60" height="60" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="50" cy="50" r="45" stroke="#D4AF37" stroke-width="4"/>
            <circle cx="50" cy="50" r="30" stroke="#E67E22" stroke-width="3" stroke-dasharray="10 5"/>
            <path d="M50 5 L50 95 M5 50 L95 50 M18 18 L82 82 M18 82 L82 18" stroke="#D4AF37" stroke-width="2"/>
        </svg>
        <h2 class="brand-title mb-1">Radhika Restaurant</h2>
        <p class="text-muted small">Staff Portal - Login to access your console</p>
    </div>

    <?php if ($error): ?>
        <div class="alert alert-danger py-2 px-3 mb-3" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i> <?php echo htmlspecialchars($error); ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($token); ?>">
        
        <div class="mb-3">
            <label for="username" class="form-label text-white-50">Username</label>
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary text-white-50"><i class="fa-solid fa-user"></i></span>
                <input type="text" class="form-control" id="username" name="username" placeholder="Enter username" required autocomplete="username">
            </div>
        </div>

        <div class="mb-4">
            <label for="password" class="form-label text-white-50">Password</label>
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary text-white-50"><i class="fa-solid fa-lock"></i></span>
                <input type="password" class="form-control" id="password" name="password" placeholder="Enter password" required autocomplete="current-password">
            </div>
        </div>

        <div class="d-grid mb-3">
            <button type="submit" class="btn btn-gold py-2">Sign In</button>
        </div>
        
        <div class="text-center">
            <a href="index.php" class="text-white-50 small text-decoration-none"><i class="fa-solid fa-arrow-left me-1"></i> Back to Customer Menu</a>
        </div>
    </form>
</div>

</body>
</html>
