<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Admin role
require_role(1);

// Construct base URL dynamically for table scanning links
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off' || $_SERVER['SERVER_PORT'] == 443) ? "https://" : "http://";
$domain = $_SERVER['HTTP_HOST'];
$base_path = str_replace('/admin/qrcodes.php', '', $_SERVER['PHP_SELF']);
$base_url = $protocol . $domain . $base_path;

try {
    $tables = $db->query("SELECT * FROM tables WHERE status = 'active' ORDER BY id ASC")->fetchAll();
} catch (PDOException $e) {
    die("Database query failed: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Generate Table QR Codes | Radhika Restaurant</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        /* QR Card styling optimized for printing */
        .qr-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 20px;
            justify-content: center;
            padding: 20px 0;
        }
        .qr-print-card {
            width: 300px;
            background-color: #ffffff;
            color: #000000;
            border: 2px solid #D4AF37;
            border-radius: 12px;
            padding: 20px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            position: relative;
        }
        .qr-restaurant-title {
            font-family: 'Playfair Display', serif;
            font-weight: 800;
            color: #d4af37; /* Gold */
            margin-bottom: 2px;
            text-transform: uppercase;
        }
        .qr-table-num {
            font-size: 1.8rem;
            font-weight: 700;
            color: #000000;
            margin-bottom: 15px;
            border-bottom: 2px dashed #e67e22;
            padding-bottom: 5px;
        }
        .qr-code-wrapper {
            background-color: #ffffff;
            padding: 10px;
            display: inline-block;
            border-radius: 8px;
            border: 1px solid #eeeeee;
            margin-bottom: 15px;
        }
        .qr-instructions {
            font-size: 0.85rem;
            color: #555555;
            font-weight: 500;
        }
        .qr-link-text {
            font-size: 0.75rem;
            color: #888888;
            word-break: break-all;
            margin-top: 5px;
        }

        /* Print Override rules */
        @media print {
            body {
                background-color: #ffffff !important;
                color: #000000 !important;
            }
            .sidebar, .staff-sidebar, .no-print, nav, .navbar {
                display: none !important;
            }
            main {
                width: 100% !important;
                margin: 0 !important;
                padding: 0 !important;
            }
            .qr-grid {
                gap: 30px;
                padding: 0;
            }
            .qr-print-card {
                page-break-inside: avoid;
                border: 2px solid #000000 !important;
                box-shadow: none !important;
                margin: 10px;
                width: 45%;
                float: left;
            }
        }
    </style>
</head>
<body>

<div class="container-fluid">
    <div class="row">
        <!-- Sidebar Navigation -->
        <?php include_once 'sidebar.php'; ?>

        <!-- Main Content Area -->
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4 py-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom border-secondary no-print">
                <h1 class="h2 text-gold-accent" style="color: var(--gold-accent);">Generate Table QR Codes</h1>
                <button class="btn btn-gold btn-sm" onclick="window.print()">
                    <i class="fa-solid fa-print me-1"></i> Print QR Sheet
                </button>
            </div>

            <!-- Configuration Info (No print) -->
            <div class="card bg-dark text-white border-secondary mb-4 no-print">
                <div class="card-body">
                    <h5><i class="fa-solid fa-info-circle text-gold-accent me-2" style="color: var(--gold-accent);"></i> QR Code Dynamic Routing</h5>
                    <p class="text-white-50 small mb-2">The system generates scan links using your server's current address. If you move directories or domains, QR codes adapt automatically.</p>
                    <div class="small">
                        <strong class="text-white">Detected Scanning Link Template:</strong> 
                        <code class="text-warning"><?php echo htmlspecialchars($base_url); ?>/table/{table_id}</code>
                    </div>
                </div>
            </div>

            <!-- QR printable sheet grid -->
            <div class="qr-grid">
                <?php if (empty($tables)): ?>
                    <div class="text-center text-white-50 py-5 w-100 no-print">
                        <i class="fa-solid fa-qrcode fs-1 mb-3"></i>
                        <p>No active tables found. Enable tables in the "Tables" manager to generate codes.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($tables as $t): ?>
                        <?php $scan_url = $base_url . '/table/' . $t['id']; ?>
                        <div class="qr-print-card">
                            <!-- Traditional Header Icon -->
                            <div class="qr-restaurant-title">Radhika Restaurant</div>
                            <small style="font-size: 0.65rem; color: #777777; text-transform: uppercase; letter-spacing: 1px; display: block; margin-bottom: 5px;">Amreli, Gujarat</small>
                            <div class="qr-table-num"><?php echo htmlspecialchars($t['table_number']); ?></div>
                            
                            <div class="qr-code-wrapper">
                                <!-- Target div for qrcode.js -->
                                <div id="qrcode-<?php echo $t['id']; ?>"></div>
                            </div>
                            
                            <div class="qr-instructions">
                                <i class="fa-solid fa-mobile-screen-button me-1"></i> Scan QR code to view menu<br>and place order instantly!
                            </div>
                            <div class="qr-link-text"><?php echo htmlspecialchars($scan_url); ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</div>

<!-- Load Local QR Code generation library -->
<script src="../assets/js/qrcode.min.js"></script>

<!-- Build QR Codes -->
<script>
document.addEventListener('DOMContentLoaded', () => {
    <?php foreach ($tables as $t): ?>
        new QRCode(document.getElementById("qrcode-<?php echo $t['id']; ?>"), {
            text: "<?php echo $base_url . '/table/' . $t['id']; ?>",
            width: 170,
            height: 170,
            colorDark : "#000000",
            colorLight : "#ffffff",
            correctLevel : QRCode.CorrectLevel.H
        });
    <?php endforeach; ?>
});
</script>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
