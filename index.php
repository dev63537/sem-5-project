<?php
// Check if installer needs to run (config.php is the new config file)
if (!file_exists(__DIR__ . '/config.php')) {
    header("Location: install.php");
    exit;
}

require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/auth.php';

$page_title = "Menu & Ordering";
require_once __DIR__ . '/includes/header.php';

// Fetch active categories
try {
    $cat_stmt = $db->query("SELECT * FROM categories ORDER BY sort_order ASC");
    $categories = $cat_stmt->fetchAll();

    // Fetch featured menu items
    $feat_stmt = $db->query("SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON m.category_id = c.id WHERE m.is_featured = 1 AND m.is_available = 1 ORDER BY m.id DESC");
    $featured_items = $feat_stmt->fetchAll();

    // Fetch all available menu items
    $menu_stmt = $db->query("SELECT m.*, c.name AS category_name FROM menu_items m JOIN categories c ON m.category_id = c.id ORDER BY c.sort_order ASC, m.name ASC");
    $menu_items = $menu_stmt->fetchAll();
} catch (PDOException $e) {
    die("Database query failed: " . $e->getMessage());
}
?>

<div class="container py-4">
    <!-- Table Detection Notice -->
    <?php if (isset($_GET['table_detected'])): ?>
        <div class="alert alert-success alert-dismissible fade show border-success bg-dark text-light mb-4 shadow" role="alert">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-chair text-success fs-4 me-2"></i>
                <div>
                    <strong>Welcome to Radhika Restaurant!</strong> You are ordering from <strong><?php echo htmlspecialchars($_SESSION['table_number'] ?? 'your table'); ?></strong>.
                </div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <?php if (isset($_GET['invalid_table'])): ?>
        <div class="alert alert-warning alert-dismissible fade show border-warning bg-dark text-light mb-4 shadow" role="alert">
            <div class="d-flex align-items-center">
                <i class="fa-solid fa-circle-exclamation text-warning fs-4 me-2"></i>
                <div>
                    <strong>Notice:</strong> We couldn't lock your table number automatically. You can still browse the menu, but please scan the QR code at your table to place orders.
                </div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        </div>
    <?php endif; ?>

    <!-- Active Order Tracker Bar (Visible if active order exists) -->
    <div id="active-order-tracker" class="card border-warning bg-dark mb-4 shadow-lg d-none">
        <div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between">
            <div class="d-flex align-items-center">
                <div class="spinner-grow text-warning spinner-grow-sm me-2" role="status"></div>
                <div>
                    <span class="text-white-50 small d-block">Active Order Status</span>
                    <strong class="text-white" id="tracker-order-num">RAD-XXXXXX</strong>
                    <span class="badge ms-2" id="tracker-order-badge" style="background-color: var(--gold-accent); color: #000;">Pending</span>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-gold mt-2 mt-sm-0" data-bs-toggle="modal" data-bs-target="#trackingModal">
                <i class="fa-solid fa-clock-rotate-left me-1"></i> Track Live Status
            </button>
        </div>
    </div>

    <!-- Search & Filter Area -->
    <div class="row g-3 align-items-center mb-4">
        <div class="col-md-8">
            <div class="input-group">
                <span class="input-group-text bg-dark border-secondary text-gold-accent" style="color: var(--gold-accent);">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input type="text" id="menuSearch" class="form-control bg-dark border-secondary text-white" placeholder="Search delicious dishes (e.g. Dhokla, Paneer)...">
            </div>
        </div>
        <div class="col-md-4 d-flex justify-content-start justify-content-md-end align-items-center">
            <div class="form-check form-switch m-0">
                <input class="form-check-input" type="checkbox" id="vegOnlyFilter">
                <label class="form-check-label text-light fw-bold" for="vegOnlyFilter">
                    <i class="fa-solid fa-leaf text-success me-1"></i> Veg Only
                </label>
            </div>
        </div>
    </div>

    <!-- Horizontal Category Scroll Menu -->
    <div class="d-flex overflow-auto pb-3 mb-4 no-print" style="white-space: nowrap; -webkit-overflow-scrolling: touch;">
        <button class="btn btn-outline-gold active me-2 px-4 py-2 category-pill" data-category="all">
            All Items
        </button>
        <?php foreach ($categories as $cat): ?>
            <button class="btn btn-outline-gold me-2 px-4 py-2 category-pill" data-category="<?php echo htmlspecialchars($cat['name']); ?>">
                <?php echo htmlspecialchars($cat['name']); ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Featured Section (Horizontal Scrolling Cards) -->
    <?php if (!empty($featured_items)): ?>
        <div class="mb-5 no-print" id="featuredSection">
            <h3 class="mb-3 traditional-border"><i class="fa-solid fa-star text-warning me-2"></i>Chef's Recommendations</h3>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 g-4">
                <?php foreach ($featured_items as $item): ?>
                    <div class="col featured-card-container" data-veg="<?php echo $item['is_veg']; ?>">
                        <div class="premium-card h-100 d-flex flex-column" style="border-color: var(--gold-accent);">
                            <div class="position-relative overflow-hidden">
                                <img src="<?php echo !empty($item['image_path']) ? htmlspecialchars($item['image_path']) : '/assets/images/placeholder.jpg'; ?>" 
                                     class="menu-card-img w-100" alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                     onerror="this.src='/assets/images/placeholder.jpg';">
                                <span class="position-absolute top-2 left-2 badge <?php echo $item['is_veg'] ? 'badge-veg' : 'badge-nonveg'; ?> bg-dark" style="z-index: 10;">
                                    <?php echo $item['is_veg'] ? 'Veg' : 'Egg/Non-Veg'; ?>
                                </span>
                                <span class="position-absolute top-2 right-2 badge bg-warning text-dark fw-bold">
                                    <i class="fa-solid fa-fire me-1"></i>Featured
                                </span>
                            </div>
                            <div class="menu-card-body flex-grow-1 d-flex flex-column justify-content-between">
                                <div>
                                    <h5 class="card-title text-gold mb-1" style="color: var(--gold-accent);"><?php echo htmlspecialchars($item['name']); ?></h5>
                                    <p class="text-white-50 small mb-2 text-truncate-2"><?php echo htmlspecialchars($item['description']); ?></p>
                                </div>
                                <div class="d-flex align-items-center justify-content-between mt-3">
                                    <span class="fs-5 fw-bold text-white">₹<?php echo number_format($item['price'], 2); ?></span>
                                    <button class="btn btn-gold btn-sm px-3 add-to-cart-btn" data-id="<?php echo $item['id']; ?>" data-name="<?php echo htmlspecialchars($item['name']); ?>" data-price="<?php echo $item['price']; ?>">
                                        <i class="fa-solid fa-plus me-1"></i> Add to Cart
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- Main Menu List -->
    <div id="mainMenuList">
        <?php 
        $current_cat = '';
        foreach ($menu_items as $item): 
            if ($current_cat !== $item['category_name']): 
                $current_cat = $item['category_name'];
        ?>
            <!-- Category Group Title -->
            <div class="category-group-header mt-5 mb-3" data-category-group="<?php echo htmlspecialchars($current_cat); ?>">
                <h3 class="traditional-border text-gold-accent" style="color: var(--gold-accent);"><?php echo htmlspecialchars($current_cat); ?></h3>
            </div>
            <div class="row row-cols-1 row-cols-sm-2 row-cols-md-3 row-cols-lg-4 g-4 category-group-row" data-category-group="<?php echo htmlspecialchars($current_cat); ?>">
        <?php endif; ?>

                <!-- Individual Menu Card -->
                <div class="col menu-item-card" data-veg="<?php echo $item['is_veg']; ?>" data-name="<?php echo htmlspecialchars(strtolower($item['name'] . ' ' . $item['description'])); ?>">
                    <div class="premium-card h-100 d-flex flex-column <?php echo $item['is_available'] ? '' : 'opacity-50'; ?>">
                        <div class="position-relative overflow-hidden">
                            <img src="<?php echo !empty($item['image_path']) ? htmlspecialchars($item['image_path']) : '/assets/images/placeholder.jpg'; ?>" 
                                 class="menu-card-img w-100" alt="<?php echo htmlspecialchars($item['name']); ?>" 
                                 onerror="this.src='/assets/images/placeholder.jpg';">
                            <span class="position-absolute top-2 left-2 badge <?php echo $item['is_veg'] ? 'badge-veg' : 'badge-nonveg'; ?> bg-dark" style="z-index: 10;">
                                <?php echo $item['is_veg'] ? 'Veg' : 'Egg/Non-Veg'; ?>
                            </span>
                            <?php if (!$item['is_available']): ?>
                                <div class="position-absolute top-0 start-0 w-100 h-100 bg-dark bg-opacity-75 d-flex align-items-center justify-content-center" style="z-index: 15;">
                                    <span class="badge bg-danger fs-6 py-2 px-3"><i class="fa-solid fa-ban me-1"></i>Out of Stock</span>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="menu-card-body flex-grow-1 d-flex flex-column justify-content-between">
                            <div>
                                <h5 class="card-title text-gold mb-1" style="color: var(--gold-accent);"><?php echo htmlspecialchars($item['name']); ?></h5>
                                <p class="text-white-50 small mb-2" style="font-size: 0.8rem; height: 38px; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical;"><?php echo htmlspecialchars($item['description']); ?></p>
                            </div>
                            <div class="d-flex align-items-center justify-content-between mt-2">
                                <span class="fs-5 fw-bold text-white">₹<?php echo number_format($item['price'], 2); ?></span>
                                <?php if ($item['is_available']): ?>
                                    <button class="btn btn-gold btn-sm px-3 add-to-cart-btn" data-id="<?php echo $item['id']; ?>" data-name="<?php echo htmlspecialchars($item['name']); ?>" data-price="<?php echo $item['price']; ?>">
                                        <i class="fa-solid fa-plus me-1"></i> Add
                                    </button>
                                <?php else: ?>
                                    <button class="btn btn-secondary btn-sm px-3" disabled>
                                        Unavailable
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                </div>

        <?php 
        // Close row if next item belongs to a different category, or if it is the end of items
        $next_index = array_search($item, $menu_items) + 1;
        if ($next_index === count($menu_items) || $menu_items[$next_index]['category_name'] !== $current_cat):
        ?>
            </div> <!-- End row -->
        <?php 
            endif;
        endforeach; 
        ?>
    </div>
</div>

<!-- Floating Cart Trigger Button -->
<button class="cart-float-btn shadow-lg" type="button" data-bs-toggle="offcanvas" data-bs-target="#cartDrawer" aria-controls="cartDrawer">
    <i class="fa-solid fa-basket-shopping fs-4"></i>
    <span class="cart-badge-count d-none" id="cartCountBadge">0</span>
</button>

<!-- Cart Offcanvas Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="cartDrawer" aria-labelledby="cartDrawerLabel">
    <div class="offcanvas-header">
        <h5 class="offcanvas-title text-gold-accent" id="cartDrawerLabel" style="color: var(--gold-accent);">
            <i class="fa-solid fa-basket-shopping me-2"></i> Your Basket
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body d-flex flex-column">
        <!-- Cart Items list -->
        <div id="cartItemsList" class="flex-grow-1 overflow-auto mb-3">
            <!-- Dynamic elements loaded via app.js -->
            <div class="text-center text-white-50 py-5">
                <i class="fa-solid fa-clipboard-list fs-1 mb-3"></i>
                <p>Your cart is empty.</p>
                <button class="btn btn-sm btn-outline-gold" data-bs-dismiss="offcanvas">Browse Menu</button>
            </div>
        </div>

        <!-- Special Instructions Notes -->
        <div class="mb-3">
            <label for="orderNotes" class="form-label text-white-50 small"><i class="fa-solid fa-pen-clip me-1"></i> Cooking Instructions / Notes</label>
            <textarea class="form-control" id="orderNotes" rows="2" placeholder="e.g. Less Spicy, No onion, Extra butter..."></textarea>
        </div>

        <!-- Price Summary & Checkout -->
        <div class="offcanvas-footer mt-auto bg-dark p-3 rounded" style="border: 1px solid var(--border-color);">
            <div class="d-flex justify-content-between mb-2">
                <span class="text-white-50">Subtotal</span>
                <span class="fw-bold text-white" id="cartSubtotal">₹0.00</span>
            </div>
            <div class="d-flex justify-content-between mb-3 border-top pt-2 border-secondary">
                <strong class="text-gold-accent" style="color: var(--gold-accent);">Total Amount</strong>
                <strong class="text-white fs-5" id="cartTotal">₹0.00</strong>
            </div>
            <div class="d-grid">
                <?php if (isset($_SESSION['table_id'])): ?>
                    <button class="btn btn-gold py-2" id="checkoutBtn" onclick="checkoutCart()">
                        <i class="fa-solid fa-bowl-rice me-2"></i> Place Order
                    </button>
                <?php else: ?>
                    <button class="btn btn-secondary py-2" disabled>
                        Scan QR Code to Order
                    </button>
                    <small class="text-warning text-center mt-2" style="font-size: 0.75rem;">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i> Orders disabled in View Only mode.
                    </small>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Order Status Tracking Modal -->
<div class="modal fade" id="trackingModal" tabindex="-1" aria-labelledby="trackingModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary" style="border: 1px solid var(--border-color);">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-gold" id="trackingModalLabel" style="color: var(--gold-accent);">
                    <i class="fa-solid fa-clock-rotate-left me-2"></i> Order Tracking Timeline
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="text-center mb-4">
                    <span class="text-white-50 small d-block">ORDER NUMBER</span>
                    <h4 class="text-gold mb-1" id="track-order-number" style="color: var(--gold-accent);">RAD-XXXXXX</h4>
                    <span class="badge bg-gold text-dark fs-6 py-2 px-3 mt-1 fw-bold" id="track-order-status">Pending Approval</span>
                </div>

                <div class="p-3 bg-black bg-opacity-25 rounded mb-4">
                    <h6 class="text-gold-accent mb-2" style="color: var(--gold-accent);"><i class="fa-solid fa-list me-1"></i> Ordered Items</h6>
                    <div id="track-items-list" class="small">
                        <!-- Dynamic items -->
                    </div>
                    <div class="d-flex justify-content-between border-top pt-2 mt-2 border-secondary fw-bold">
                        <span>Total Paid (Pay Cash on Bill)</span>
                        <span id="track-total-amount">₹0.00</span>
                    </div>
                </div>

                <!-- Timeline Steps -->
                <div class="timeline-stepper">
                    <ul class="list-unstyled position-relative ps-4" id="timeline-steps">
                        <!-- Dynamic steps filled via app.js -->
                    </ul>
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-outline-gold btn-sm w-100" data-bs-dismiss="modal">Close & Keep Browsing</button>
            </div>
        </div>
    </div>
</div>

<!-- Custom Timeline CSS (scoped to tracking modal) -->
<style>
.timeline-stepper ul::before {
    content: '';
    position: absolute;
    top: 5px;
    left: 8px;
    height: calc(100% - 25px);
    width: 2px;
    background: #333333;
}
.timeline-step-item {
    position: relative;
    margin-bottom: 25px;
}
.timeline-step-item:last-child {
    margin-bottom: 0;
}
.timeline-icon-dot {
    position: absolute;
    left: -28px;
    top: 3px;
    width: 14px;
    height: 14px;
    border-radius: 50%;
    background-color: #333333;
    border: 3px solid #121212;
    z-index: 5;
    transition: all 0.3s ease;
}
.timeline-step-item.active .timeline-icon-dot {
    background-color: var(--gold-accent);
    box-shadow: 0 0 10px var(--gold-accent);
}
.timeline-step-item.completed .timeline-icon-dot {
    background-color: var(--warm-orange);
}
.text-truncate-2 {
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
</style>

<!-- Load Client JavaScript Logic -->
<script src="assets/js/app.js"></script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
