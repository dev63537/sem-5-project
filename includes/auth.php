<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Checks if the current user is logged in.
 * @return bool
 */
function is_logged_in(): bool {
    return isset($_SESSION['user_id']) && isset($_SESSION['role_id']);
}

/**
 * Requires the user to be logged in. Redirects to login page if not.
 */
function require_login() {
    if (!is_logged_in()) {
        header("Location: ../login.php");
        exit;
    }
}

/**
 * Require a specific role.
 * Role IDs: 1 = Admin, 2 = Cashier, 3 = Kitchen
 * @param int|array $allowed_roles
 */
function require_role($allowed_roles) {
    require_login();
    
    $user_role = intval($_SESSION['role_id']);
    
    if (is_array($allowed_roles)) {
        if (!in_array($user_role, $allowed_roles)) {
            // Unauthorized
            header("HTTP/1.1 403 Forbidden");
            echo "Access Denied: You do not have permission to access this page.";
            exit;
        }
    } else {
        if ($user_role !== intval($allowed_roles)) {
            header("HTTP/1.1 403 Forbidden");
            echo "Access Denied: You do not have permission to access this page.";
            exit;
        }
    }
}

/**
 * Generates a CSRF token and stores it in the session if not already set.
 * @return string
 */
function generate_csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Verifies a submitted CSRF token.
 * @param string|null $token
 * @return bool
 */
function verify_csrf_token(?string $token): bool {
    if (empty($_SESSION['csrf_token']) || empty($token)) {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

/**
 * Outputs a hidden CSRF token input field.
 */
function csrf_input() {
    $token = generate_csrf_token();
    echo '<input type="hidden" name="csrf_token" value="' . $token . '">';
}

/**
 * Validates post requests for CSRF. Dies if invalid.
 */
function validate_post_csrf() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? '';
        if (!verify_csrf_token($token)) {
            header("HTTP/1.1 403 Forbidden");
            die("CSRF validation failed. Invalid request source.");
        }
    }
}

/**
 * Sanitizes input data to prevent XSS.
 * @param string $data
 * @return string
 */
function clean($data): string {
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}
