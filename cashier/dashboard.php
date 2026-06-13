<?php
require_once '../includes/db.php';
require_once '../includes/auth.php';

// Require Cashier (2) or Admin (1)
require_role([1, 2]);

$page_title = "Cashier Console";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cashier Console | Radhika Restaurant</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,600;0,700;1,600&display=swap" rel="stylesheet">
    <!-- Custom CSS -->
    <link href="../assets/css/style.css" rel="stylesheet">
    <style>
        .dashboard-container {
            padding: 20px;
        }
        .order-col {
            background-color: #1a1a1a;
            border: 1px solid rgba(255,255,255,0.05);
            border-radius: 10px;
            padding: 15px;
            min-height: 70vh;
        }
        .waiter-call-card {
            border-left: 5px solid var(--danger-color);
            background-color: rgba(231, 76, 60, 0.1) !important;
            animation: pulse-border 1.5s infinite;
        }
        @keyframes pulse-border {
            0% { border-color: #e74c3c; }
            50% { border-color: #f1c40f; }
            100% { border-color: #e74c3c; }
        }
        .order-card {
            border: 1px solid rgba(255,255,255,0.08);
            border-radius: 8px;
            background-color: var(--card-bg);
            transition: all 0.2s ease;
        }
        .order-card:hover {
            border-color: var(--gold-accent);
        }
        .badge-pending { background-color: var(--warning-color); color: #000; }
        .badge-accepted { background-color: var(--info-color); color: #fff; }
        .badge-preparing { background-color: var(--warm-orange); color: #fff; }
        .badge-ready { background-color: var(--success-color); color: #000; font-weight: bold; }
    </style>
</head>
<body>

<nav class="navbar navbar-expand-lg navbar-dark custom-navbar sticky-top">
    <div class="container-fluid px-4">
        <a class="navbar-brand d-flex align-items-center" href="#">
            <span class="brand-title h4 m-0 d-block" style="color: var(--gold-accent);"><i class="fa-solid fa-cash-register me-2"></i>Radhika Cashier Desk</span>
        </a>
        <div class="ms-auto d-flex align-items-center">
            <span class="text-white-50 small me-3"><i class="fa-solid fa-user-circle me-1"></i><?php echo htmlspecialchars($_SESSION['name']); ?></span>
            <?php if (intval($_SESSION['role_id']) === 1): ?>
                <a href="../admin/dashboard.php" class="btn btn-sm btn-outline-gold me-2"><i class="fa-solid fa-gauge me-1"></i> Admin Panel</a>
            <?php endif; ?>
            <a href="../logout.php" class="btn btn-sm btn-danger"><i class="fa-solid fa-sign-out-alt me-1"></i> Logout</a>
        </div>
    </div>
</nav>

<div class="container-fluid dashboard-container">
    <!-- Notification Banner for Waiter Calls -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card bg-dark border-secondary">
                <div class="card-header border-secondary d-flex align-items-center justify-content-between">
                    <h5 class="text-danger m-0"><i class="fa-solid fa-bell-concierge me-2"></i> Active Waiter Assistance Requests</h5>
                    <span class="badge bg-danger" id="waiter-call-count">0 Calls</span>
                </div>
                <div class="card-body p-2">
                    <div id="waiter-calls-list" class="d-flex flex-wrap gap-2">
                        <div class="text-white-50 p-2 small">No active calls from tables.</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Orders Board -->
    <div class="row g-3">
        <!-- 1. PENDING APPROVAL -->
        <div class="col-lg-4">
            <div class="order-col">
                <h5 class="border-bottom pb-2 mb-3 text-warning"><i class="fa-solid fa-hourglass-start me-2"></i>New Pending Orders <span class="badge bg-warning text-dark float-end" id="pending-count">0</span></h5>
                <div id="pending-orders-container" class="d-flex flex-column gap-3 overflow-auto" style="max-height: 65vh;">
                    <!-- Dynamic pending orders -->
                </div>
            </div>
        </div>

        <!-- 2. ACTIVE ORDERS -->
        <div class="col-lg-4">
            <div class="order-col">
                <h5 class="border-bottom pb-2 mb-3 text-info"><i class="fa-solid fa-fire-burner me-2"></i>Active Orders <span class="badge bg-info float-end" id="active-count">0</span></h5>
                <div id="active-orders-container" class="d-flex flex-column gap-3 overflow-auto" style="max-height: 65vh;">
                    <!-- Dynamic active orders -->
                </div>
            </div>
        </div>

        <!-- 3. COMPLETED TODAY -->
        <div class="col-lg-4">
            <div class="order-col">
                <h5 class="border-bottom pb-2 mb-3 text-success"><i class="fa-solid fa-circle-check me-2"></i>Completed Today <span class="badge bg-success text-dark float-end" id="completed-count">0</span></h5>
                <div id="completed-orders-container" class="d-flex flex-column gap-3 overflow-auto" style="max-height: 65vh;">
                    <!-- Dynamic completed orders -->
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Rejection Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1" aria-labelledby="rejectModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content bg-dark text-white border-secondary">
            <div class="modal-header border-secondary">
                <h5 class="modal-title text-danger" id="rejectModalLabel"><i class="fa-solid fa-ban me-2"></i>Reject Order</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="reject-order-id">
                <p>Provide a reason for rejecting order <strong id="reject-order-num">RAD-XXXX</strong>:</p>
                <div class="mb-3">
                    <label for="reject-reason" class="form-label text-white-50">Reason (shown to customer)</label>
                    <select class="form-select" id="reject-reason">
                        <option value="Kitchen is closing">Kitchen is closing</option>
                        <option value="Items out of stock">Items out of stock</option>
                        <option value="Restaurant too busy">Restaurant too busy</option>
                        <option value="Custom">Other Reason...</option>
                    </select>
                </div>
                <div class="mb-3 d-none" id="custom-reason-container">
                    <label for="custom-reject-reason" class="form-label text-white-50">Custom Reason</label>
                    <input type="text" class="form-control" id="custom-reject-reason" placeholder="Enter custom reason">
                </div>
            </div>
            <div class="modal-footer border-secondary">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-danger btn-sm" onclick="submitRejectOrder()">Confirm Reject</button>
            </div>
        </div>
    </div>
</div>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
let lastPendingCount = 0;
let lastWaiterCallsCount = 0;
let waiterCallAlarmInterval = null;

document.addEventListener('DOMContentLoaded', () => {
    // Dropdown reason toggle
    document.getElementById('reject-reason').addEventListener('change', function() {
        const customContainer = document.getElementById('custom-reason-container');
        if (this.value === 'Custom') {
            customContainer.classList.remove('d-none');
        } else {
            customContainer.classList.add('d-none');
        }
    });

    // Start background polling
    pollCashierData();
    setInterval(pollCashierData, 4000);
});

function pollCashierData() {
    fetchOrders();
    fetchWaiterCalls();
}

function fetchOrders() {
    fetch('../api/cashier_orders.php')
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderOrders(data.pending, data.active, data.completed);
            
            // Alarm logic for new pending orders
            const curPendingCount = data.pending.length;
            if (curPendingCount > lastPendingCount) {
                playChimeAlarm();
            }
            lastPendingCount = curPendingCount;
        }
    })
    .catch(err => console.log('Order fetch error:', err));
}

function fetchWaiterCalls() {
    fetch('../api/get_waiter_calls.php')
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            renderWaiterCalls(data.calls);
            
            const curCallsCount = data.calls.length;
            if (curCallsCount > 0) {
                if (!waiterCallAlarmInterval) {
                    playWaiterSiren();
                    waiterCallAlarmInterval = setInterval(playWaiterSiren, 6000);
                }
            } else {
                if (waiterCallAlarmInterval) {
                    clearInterval(waiterCallAlarmInterval);
                    waiterCallAlarmInterval = null;
                }
            }
            lastWaiterCallsCount = curCallsCount;
        }
    })
    .catch(err => console.log('Waiter calls error:', err));
}

function renderOrders(pending, active, completed) {
    // 1. Pending Column
    const pendContainer = document.getElementById('pending-orders-container');
    document.getElementById('pending-count').textContent = pending.length;
    if (pending.length === 0) {
        pendContainer.innerHTML = '<div class="text-white-50 text-center py-4 small">No pending orders.</div>';
    } else {
        let html = '';
        pending.forEach(ord => {
            html += generateOrderCardHtml(ord, true);
        });
        pendContainer.innerHTML = html;
    }

    // 2. Active Column
    const actContainer = document.getElementById('active-orders-container');
    document.getElementById('active-count').textContent = active.length;
    if (active.length === 0) {
        actContainer.innerHTML = '<div class="text-white-50 text-center py-4 small">No active orders.</div>';
    } else {
        let html = '';
        active.forEach(ord => {
            html += generateOrderCardHtml(ord, false, true);
        });
        actContainer.innerHTML = html;
    }

    // 3. Completed Column
    const compContainer = document.getElementById('completed-orders-container');
    document.getElementById('completed-count').textContent = completed.length;
    if (completed.length === 0) {
        compContainer.innerHTML = '<div class="text-white-50 text-center py-4 small">No completed orders today.</div>';
    } else {
        let html = '';
        completed.forEach(ord => {
            html += generateOrderCardHtml(ord, false, false, true);
        });
        compContainer.innerHTML = html;
    }
}

function generateOrderCardHtml(ord, isPending = false, isActive = false, isCompleted = false) {
    let itemsHtml = '';
    ord.items.forEach(it => {
        itemsHtml += `<div><span class="text-white-50">•</span> ${it.name} <strong class="text-warning">x${it.quantity}</strong></div>`;
    });

    let statusBadge = '';
    let actionButtons = '';

    if (isPending) {
        actionButtons = `
            <div class="d-flex gap-2 mt-3">
                <button class="btn btn-sm btn-success w-50" onclick="updateOrderStatus(${ord.id}, 'Accepted')"><i class="fa-solid fa-check me-1"></i> Accept</button>
                <button class="btn btn-sm btn-danger w-50" onclick="promptRejectOrder(${ord.id}, '${ord.order_number}')"><i class="fa-solid fa-xmark me-1"></i> Reject</button>
            </div>
        `;
    } else if (isActive) {
        const badgeClasses = {
            'Accepted': 'badge-accepted',
            'Preparing': 'badge-preparing',
            'Ready': 'badge-ready'
        };
        const statusLabel = {
            'Accepted': 'In Kitchen Queue',
            'Preparing': 'Cooking',
            'Ready': 'Food Ready!'
        };
        statusBadge = `<span class="badge ${badgeClasses[ord.status]}">${statusLabel[ord.status]}</span>`;
        
        // Show serve button only if order is ready
        if (ord.status === 'Ready') {
            actionButtons = `
                <button class="btn btn-sm btn-gold w-100 mt-3" onclick="updateOrderStatus(${ord.id}, 'Completed')">
                    <i class="fa-solid fa-bowl-rice me-1"></i> Serve & Mark Complete
                </button>
            `;
        }
    } else {
        // Completed or Rejected
        const badgeClass = ord.status === 'Completed' ? 'bg-success text-dark' : 'bg-danger text-light';
        statusBadge = `<span class="badge ${badgeClass}">${ord.status}</span>`;
    }

    return `
        <div class="card order-card p-3 shadow-sm">
            <div class="d-flex justify-content-between align-items-center border-bottom border-secondary pb-2 mb-2">
                <div>
                    <h6 class="m-0 text-white fw-bold">${ord.order_number}</h6>
                    <small class="text-white-50">${ord.time_formatted}</small>
                </div>
                <div class="text-end">
                    <span class="badge bg-gold text-dark fw-bold px-2 py-1 mb-1 d-block"><i class="fa-solid fa-chair"></i> ${ord.table_number}</span>
                    ${statusBadge}
                </div>
            </div>
            <div class="small mb-2" style="max-height: 120px; overflow-y: auto;">
                ${itemsHtml}
            </div>
            ${ord.notes ? `<div class="bg-black bg-opacity-25 p-2 rounded small text-warning mb-1"><i class="fa-solid fa-message me-1"></i><strong>Note:</strong> ${ord.notes}</div>` : ''}
            <div class="d-flex justify-content-between align-items-center mt-2 fw-bold text-white">
                <span>Total Amount:</span>
                <span>₹${parseFloat(ord.total_amount).toFixed(2)}</span>
            </div>
            ${actionButtons}
        </div>
    `;
}

function renderWaiterCalls(calls) {
    const container = document.getElementById('waiter-calls-list');
    document.getElementById('waiter-call-count').textContent = `${calls.length} Call${calls.length === 1 ? '' : 's'}`;
    
    if (calls.length === 0) {
        container.innerHTML = '<div class="text-white-50 p-2 small">No active calls from tables.</div>';
        return;
    }

    let html = '';
    calls.forEach(call => {
        html += `
            <div class="card waiter-call-card p-2 d-flex flex-row align-items-center justify-content-between shadow-sm" style="min-width: 200px;">
                <div>
                    <strong class="text-danger"><i class="fa-solid fa-bell-concierge me-1 animate-bounce"></i>${call.table_number}</strong>
                    <div class="text-white-50" style="font-size: 0.75rem;">Called: ${call.time_formatted}</div>
                </div>
                <button class="btn btn-sm btn-outline-danger ms-3 py-1 px-2 fw-bold" onclick="resolveWaiterCall(${call.id})">
                    Resolve
                </button>
            </div>
        `;
    });
    container.innerHTML = html;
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
            fetchOrders();
        } else {
            alert('Failed to update order: ' + data.message);
        }
    })
    .catch(err => console.log(err));
}

function promptRejectOrder(orderId, orderNum) {
    document.getElementById('reject-order-id').value = orderId;
    document.getElementById('reject-order-num').textContent = orderNum;
    
    const modal = new bootstrap.Modal(document.getElementById('rejectModal'));
    modal.show();
}

function submitRejectOrder() {
    const orderId = document.getElementById('reject-order-id').value;
    const reasonSelect = document.getElementById('reject-reason').value;
    const customReason = document.getElementById('custom-reject-reason').value;
    
    let reason = reasonSelect;
    if (reasonSelect === 'Custom') {
        reason = customReason ? customReason : 'Order rejected by restaurant';
    }

    const formData = new FormData();
    formData.append('order_id', orderId);
    formData.append('status', 'Rejected');
    formData.append('reason', reason);

    fetch('../api/update_order.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            // Close modal
            const modalEl = document.getElementById('rejectModal');
            const modal = bootstrap.Modal.getInstance(modalEl);
            if (modal) modal.hide();
            
            // Reset fields
            document.getElementById('custom-reject-reason').value = '';
            document.getElementById('reject-reason').value = 'Kitchen is closing';
            document.getElementById('custom-reason-container').classList.add('d-none');
            
            fetchOrders();
        } else {
            alert('Failed to reject order: ' + data.message);
        }
    })
    .catch(err => console.log(err));
}

function resolveWaiterCall(callId) {
    const formData = new FormData();
    formData.append('call_id', callId);

    fetch('../api/resolve_waiter_call.php', {
        method: 'POST',
        body: formData
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            fetchWaiterCalls();
        } else {
            alert('Failed to resolve call: ' + data.message);
        }
    })
    .catch(err => console.log(err));
}

/* ==========================================================================
   Sound Notifications via Web Audio API
   ========================================================================== */
function playChimeAlarm() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        
        // Ding-Dong chime
        const osc1 = audioCtx.createOscillator();
        const gain1 = audioCtx.createGain();
        osc1.connect(gain1);
        gain1.connect(audioCtx.destination);
        osc1.type = 'sine';
        osc1.frequency.setValueAtTime(587.33, audioCtx.currentTime); // D5
        gain1.gain.setValueAtTime(0.4, audioCtx.currentTime);
        gain1.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.4);
        osc1.start();
        osc1.stop(audioCtx.currentTime + 0.4);

        const osc2 = audioCtx.createOscillator();
        const gain2 = audioCtx.createGain();
        osc2.connect(gain2);
        gain2.connect(audioCtx.destination);
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(440.00, audioCtx.currentTime + 0.15); // A4
        gain2.gain.setValueAtTime(0, audioCtx.currentTime);
        gain2.gain.setValueAtTime(0.4, audioCtx.currentTime + 0.15);
        gain2.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.6);
        osc2.start(audioCtx.currentTime + 0.15);
        osc2.stop(audioCtx.currentTime + 0.6);
    } catch(e){}
}

function playWaiterSiren() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        
        // Soft pulsing alarm tone for waiter alert
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        
        osc.type = 'triangle';
        osc.frequency.setValueAtTime(440, audioCtx.currentTime);
        // Pulse pitch
        osc.frequency.linearRampToValueAtTime(600, audioCtx.currentTime + 0.25);
        osc.frequency.linearRampToValueAtTime(440, audioCtx.currentTime + 0.5);
        
        gain.gain.setValueAtTime(0.2, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.6);
        
        osc.start();
        osc.stop(audioCtx.currentTime + 0.6);
    } catch(e){}
}
</script>
</body>
</html>
