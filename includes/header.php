<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
// Get restaurant metadata if DB is connected
$restaurant_name = 'Radhika Restaurant';
$restaurant_location = 'Amreli, Gujarat';
if (isset($db)) {
    try {
        $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'restaurant_name'");
        if ($res = $stmt->fetch()) {
            $restaurant_name = $res['setting_value'];
        }
        $stmt = $db->query("SELECT setting_value FROM settings WHERE setting_key = 'restaurant_location'");
        if ($loc = $stmt->fetch()) {
            $restaurant_location = $loc['setting_value'];
        }
    } catch (Exception $e) {}
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title><?php echo isset($page_title) ? htmlspecialchars($page_title) . " | " . htmlspecialchars($restaurant_name) : htmlspecialchars($restaurant_name) . " - QR Menu"; ?></title>
    
    <!-- Meta Descriptions for SEO -->
    <meta name="description" content="Browse our delicious traditional Gujarati, Punjabi, Chinese, and South Indian menu at <?php echo htmlspecialchars($restaurant_name); ?>. Order instantly from your table!">
    
    <!-- PWA Manifest -->
    <link rel="manifest" href="manifest.json" crossorigin="use-credentials">
    <meta name="theme-color" content="#121212">
    
    <!-- FontAwesome & Bootstrap 5 (Dark themed via Bootwatch or custom) -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;0,800;1,600&display=swap" rel="stylesheet">
    
    <!-- Custom Style -->
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body>

<!-- Global Waiter Call Alert Container -->
<div id="waiter-alert-container" class="floating-alert"></div>

<nav class="navbar navbar-expand-lg navbar-dark custom-navbar sticky-top">
    <div class="container">
        <a class="navbar-brand d-flex align-items-center" href="index.php">
            <!-- Dynamic Traditional Gujarati Accent Mini Mandala SVG -->
            <svg class="me-2" width="30" height="30" viewBox="0 0 100 100" fill="none" xmlns="http://www.w3.org/2000/svg">
                <circle cx="50" cy="50" r="45" stroke="#D4AF37" stroke-width="4"/>
                <circle cx="50" cy="50" r="30" stroke="#E67E22" stroke-width="3" stroke-dasharray="10 5"/>
                <path d="M50 5 L50 95 M5 50 L95 50 M18 18 L82 82 M18 82 L82 18" stroke="#D4AF37" stroke-width="2"/>
            </svg>
            <div>
                <span class="brand-title h4 m-0 d-block" style="color: var(--gold-accent);"><?php echo htmlspecialchars($restaurant_name); ?></span>
                <span class="text-white-50 small d-block" style="font-size: 0.65rem; letter-spacing: 1px;"><?php echo htmlspecialchars($restaurant_location); ?></span>
            </div>
        </a>

        <!-- Table Lock Indicator -->
        <div class="d-flex align-items-center ms-auto">
            <?php if (isset($_SESSION['table_id']) && isset($_SESSION['table_number'])): ?>
                <span class="badge bg-gold text-dark me-2 py-2 px-3 fw-bold" style="background: linear-gradient(135deg, var(--gold-accent), var(--warm-orange));">
                    <i class="fa-solid fa-chair me-1"></i> <?php echo htmlspecialchars($_SESSION['table_number']); ?>
                </span>
                <button type="button" class="btn btn-sm btn-outline-gold py-2 px-3 fw-bold" id="headerCallWaiterBtn" onclick="callWaiter(<?php echo intval($_SESSION['table_id']); ?>)">
                    <i class="fa-solid fa-bell-concierge me-1"></i> Call Waiter
                </button>
            <?php else: ?>
                <span class="badge bg-secondary text-light me-2 py-2 px-3">
                    <i class="fa-solid fa-eye me-1"></i> View Only
                </span>
            <?php endif; ?>
        </div>
    </div>
</nav>
