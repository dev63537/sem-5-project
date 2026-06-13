<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Kitchen (3) or Admin (1)
require_role([1, 3]);

$page_title = "Kitchen Console";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Console | Radhika Restaurant</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .kitchen-container {
            padding: 20px;
        }
        .kitchen-col {
            background-color: #161616;
            border: 1px solid rgba(214, 175, 55, 0.08);
            border-radius: 10px;
            padding: 15px;
            min-height: 75vh;
        }
        .kitchen-card {
            border: 1px solid rgba(255, 255, 255, 0.08);
            border-radius: 8px;
            background-color: var(--card-bg);
            box-shadow: 0 4px 6px rgba(0,0,0,0.25);
        }
        .food-item-row {
            font-size: 1.15rem;
            font-weight: 600;
            padding: 4px 0;
            border-bottom: 1px dashed rgba(255,255,255,0.05);
        }
        .food-item-row:last-child {
            border-bottom: none;
        }
        .cooking-notes {
            background-color: rgba(230, 126, 34, 0.15) !important;
            border: 1px solid var(--warm-orange);
            color: #ff9f43;
            font-size: 0.95rem;
            font-weight: 500;
        }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark custom-navbar sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <span class="brand-title h4 m-0 d-block" style="color: var(--gold-accent);"><i class="fa-solid fa-fire-burner me-2"></i>Radhika Kitchen Team</span>
        </a>
        <div class="ms-auto d-flex align-items-center">
            <span class="text-white-50 small me-3"><i class="fa-solid fa-users me-1"></i><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <a href="../logout.php" class="btn btn-sm btn-danger"><i class="fa-solid fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid kitchen-container">
    <!-- Active Waiter Calls Alert (Kitchen view only) -->
    <div id="kitchen-waiter-alert" class="alert alert-danger d-none mb-3 py-2 px-3 shadow align-items-center">
        <i class="fa-solid fa-bell-concierge fa-fade fs-5 me-2"></i>
        <div class="flex-grow-1">
            <strong>Waiter Called:</strong> Help is needed at <strong id="kitchen-waiter-tables">Table X</strong>!
        </div>
    </div>

    <!-- Kitchen columns -->
    <div class="row g-3">
        <!-- 1. ACCEPTED (QUEUED) -->
        <div class="col-md-4">
            <div class="kitchen-col">
                <h5 class="border-bottom pb-2 mb-3 text-info"><i class="fa-solid fa-list-check me-2"></i>New Orders (Queue) <span class="badge bg-info float-end" id="accepted-count">0</span></h5>
                <div id="accepted-orders-container" class="d-flex flex-column gap-3 overflow-auto" style="max-height: 70vh;">
                    <!-- dynamic -->
                </div>
            </div>
        </div>

        <!-- 2. PREPARING (COOKING) -->
        <div class="col-md-4">
            <div class="kitchen-col" style="border-color: rgba(230, 126, 34, 0.15);">
                <h5 class="border-bottom pb-2 mb-3 text-warning"><i class="fa-solid fa-kitchen-set me-2"></i>Preparing (Cooking) <span class="badge bg-warning text-dark float-end" id="preparing-count">0</span></h5>
                <div id="preparing-orders-container" class="d-flex flex-column gap-3 overflow-auto" style="max-height: 70vh;">
                    <!-- dynamic -->
                </div>
            </div>
        </div>

        <!-- 3. READY TO SERVE -->
        <div class="col-md-4">
            <div class="kitchen-col" style="border-color: rgba(46, 204, 113, 0.15);">
                <h5 class="border-bottom pb-2 mb-3 text-success"><i class="fa-solid fa-bell me-2"></i>Ready to Serve <span class="badge bg-success text-dark float-end" id="ready-count">0</span></h5>
                <div id="ready-orders-container" class="d-flex flex-column gap-3 overflow-auto" style="max-height: 70vh;">
                    <!-- dynamic -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let lastAcceptedCount = 0;

document.addEventListener('DOMContentLoaded', () => {
    pollKitchenData();
    setInterval(pollKitchenData, 4000);
});

function pollKitchenData() {
    fetchKitchenOrders();
    fetchWaiterCalls();
}

function fetchKitchenOrders() {
    fetch('../api/kitchen_orders.php')
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderKitchenOrders(data.accepted, data.preparing, data.ready);
            
            // Alarm logic for new queued orders
            const curAcceptedCount = data.accepted.length;
            if (curAcceptedCount > lastAcceptedCount) {
                playKitchenBell();
            }
            lastAcceptedCount = curAcceptedCount;
        }
    })
    .catch(err => console.log('Kitchen fetch error:', err));
}

function fetchWaiterCalls() {
    fetch('../api/get_waiter_calls.php')
    .then(res => res.json())
    .then(data => {
        if (data.success && data.calls.length > 0) {
            const tables = data.calls.map(c => c.table_number).join(', ');
            document.getElementById('kitchen-waiter-tables').textContent = tables;
            document.getElementById('kitchen-waiter-alert').classList.remove('d-none');
            document.getElementById('kitchen-waiter-alert').classList.add('d-flex');
        } else {
            document.getElementById('kitchen-waiter-alert').classList.add('d-none');
            document.getElementById('kitchen-waiter-alert').classList.remove('d-flex');
        }
    })
    .catch(() => {});
}

function renderKitchenOrders(accepted, preparing, ready) {
    // 1. Queue Column
    const accContainer = document.getElementById('accepted-orders-container');
    document.getElementById('accepted-count').textContent = accepted.length;
    if (accepted.length === 0) {
        accContainer.innerHTML = '<div class="text-white-50 text-center py-4 small">Queue is empty.</div>';
    } else {
        let html = '';
        accepted.forEach(ord => {
            html += generateKitchenCardHtml(ord, 'Accepted');
        });
        accContainer.innerHTML = html;
    }

    // 2. Preparing Column
    const prepContainer = document.getElementById('preparing-orders-container');
    document.getElementById('preparing-count').textContent = preparing.length;
    if (preparing.length === 0) {
        prepContainer.innerHTML = '<div class="text-white-50 text-center py-4 small">No cooking items.</div>';
    } else {
        let html = '';
        preparing.forEach(ord => {
            html += generateKitchenCardHtml(ord, 'Preparing');
        });
        prepContainer.innerHTML = html;
    }

    // 3. Ready Column
    const rdyContainer = document.getElementById('ready-orders-container');
    document.getElementById('ready-count').textContent = ready.length;
    if (ready.length === 0) {
        rdyContainer.innerHTML = '<div class="text-white-50 text-center py-4 small">No ready items.</div>';
    } else {
        let html = '';
        ready.forEach(ord => {
            html += generateKitchenCardHtml(ord, 'Ready');
        });
        rdyContainer.innerHTML = html;
    }
}

function generateKitchenCardHtml(ord, columnStatus) {
    let itemsHtml = '';
    ord.items.forEach(it => {
        itemsHtml += `
            <div class="food-item-row d-flex justify-content-between">
                <span>${it.name}</span>
                <span class="text-warning fs-5">x${it.quantity}</span>
            </div>
        `;
    });

    let actionBtn = '';
    if (columnStatus === 'Accepted') {
        actionBtn = `
            <button class="btn btn-warning btn-sm w-100 mt-3 text-dark fw-bold" onclick="updateOrderStatus(${ord.id}, 'Preparing')">
                <i class="fa-solid fa-kitchen-set me-1"></i> Start Cooking
            </button>
        `;
    } else if (columnStatus === 'Preparing') {
        actionBtn = `
            <button class="btn btn-success btn-sm w-100 mt-3 text-dark fw-bold" onclick="updateOrderStatus(${ord.id}, 'Ready')">
                <i class="fa-solid fa-circle-check me-1"></i> Mark Ready
            </button>
        `;
    } else {
        actionBtn = `
            <div class="text-success text-center mt-3 small fw-bold">
                <i class="fa-solid fa-circle-check me-1 animate-bounce"></i> Waiting for waiter serving
            </div>
        `;
    }

    return `
        <div class="card kitchen-card p-3 shadow-sm">
            <div class="d-flex justify-content-between align-items-center border-bottom border-secondary pb-2 mb-3">
                <div>
                    <h5 class="m-0 text-white fw-bold">${ord.order_number}</h5>
                    <small class="text-white-50">Placed: ${ord.time_formatted}</small>
                </div>
                <span class="badge bg-gold text-dark fs-6 py-2 px-3 fw-bold"><i class="fa-solid fa-chair"></i> ${ord.table_number}</span>
            </div>
            <div class="food-items-container mb-2">
                ${itemsHtml}
            </div>
            ${ord.notes ? `
                <div class="card cooking-notes p-2 rounded mb-1">
                    <i class="fa-solid fa-circle-exclamation me-1"></i><strong>COOKING INSTRUCTIONS:</strong><br>${ord.notes}
                </div>
            ` : ''}
            ${actionBtn}
        </div>
    `;
}

function updateOrderStatus(orderId, status) {
    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('status', status);

    fetch('../api/update_order.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            fetchKitchenOrders();
        } else {
            alert('Error updating status: ' + data.message);
        }
    })
    .catch(err => console.log(err));
}

/* ==========================================================================
   Kitchen Notification Sound via Web Audio API
   ========================================================================== */
function playKitchenBell() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        
        // High pitched double ding (similar to kitchen bell)
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(880.00, audioCtx.currentTime); // A5
        gain.gain.setValueAtTime(0.4, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.3);
        
        const osc2 = audioCtx.createOscillator();
        const gain2 = audioCtx.createGain();
        osc2.connect(gain2);
        gain2.connect(audioCtx.destination);
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(880.00, audioCtx.currentTime + 0.15); // A5 second tap
        gain2.gain.setValueAtTime(0, audioCtx.currentTime);
        gain2.gain.setValueAtTime(0.4, audioCtx.currentTime + 0.15);
        gain2.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.45);
        
        osc.start();
        osc.stop(audioCtx.currentTime + 0.3);
        osc2.start(audioCtx.currentTime + 0.15);
        osc2.stop(audioCtx.currentTime + 0.45);
    } catch(e){}
}
</script>
</body>
</html>
