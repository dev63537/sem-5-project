<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/auth.php';

// Verify Admin role
require_role(1);

$current_page = basename($_SERVER['PHP_SELF']);
?>
<div class="col-md-3 col-lg-2 staff-sidebar d-flex flex-column p-3 no-print">
    <div class="text-center mb-4">
        <!-- Mini Mandala SVG -->
        <svg class="mb-2" width="45" height="45" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
            <circle cx="50" cy="50" r="45" stroke="#D4AF37" stroke-width="4"/>
            <circle cx="50" cy="50" r="30" stroke="#E67E22" stroke-width="3" stroke-dasharray="10 5"/>
            <path d="M50 5 L50 95 M5 50 L95 50 M18 18 L82 82 M18 82 L82 18" stroke="#D4AF37" stroke-width="2"/>
        </svg>
        <h6 class="text-gold-accent m-0 fw-bold" style="color: var(--gold-accent);">Radhika Admin</h6>
        <small class="text-white-50" style="font-size: 0.75rem;">Control Console</small>
    </div>

    <ul class="nav nav-pills flex-column mb-auto gap-2">
        <li class="nav-item">
            <a href="dashboard.php" class="nav-link <?php echo $current_page === 'dashboard.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-gauge-high me-2"></i> Dashboard
            </a>
        </li>
        <li class="nav-item">
            <a href="categories.php" class="nav-link <?php echo $current_page === 'categories.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-list me-2"></i> Categories
            </a>
        </li>
        <li class="nav-item">
            <a href="menu.php" class="nav-link <?php echo $current_page === 'menu.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-bowl-food me-2"></i> Menu Items
            </a>
        </li>
        <li class="nav-item">
            <a href="tables.php" class="nav-link <?php echo $current_page === 'tables.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-chair me-2"></i> Tables
            </a>
        </li>
        <li class="nav-item">
            <a href="qrcodes.php" class="nav-link <?php echo $current_page === 'qrcodes.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-qrcode me-2"></i> QR Codes
            </a>
        </li>
        <li class="nav-item">
            <a href="users.php" class="nav-link <?php echo $current_page === 'users.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-user-group me-2"></i> Staff Users
            </a>
        </li>
        <li class="nav-item">
            <a href="calls.php" class="nav-link <?php echo $current_page === 'calls.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-bell-concierge me-2"></i> Waiter Calls
            </a>
        </li>
        <li class="nav-item">
            <a href="reports.php" class="nav-link <?php echo $current_page === 'reports.php' ? 'active bg-warning text-dark fw-bold' : 'text-white'; ?>">
                <i class="fa-solid fa-chart-line me-2"></i> Sales Reports
            </a>
        </li>
    </ul>

    <hr class="border-secondary mt-3 mb-3">
    
    <div class="d-grid gap-2">
        <a href="../index.php" class="btn btn-sm btn-outline-gold"><i class="fa-solid fa-eye me-1"></i> Customer View</a>
        <a href="../logout.php" class="btn btn-sm btn-danger"><i class="fa-solid fa-sign-out-alt me-1"></i> Sign Out</a>
    </div>
</div>
