// Radhika Restaurant Customer JS Logic
document.addEventListener('DOMContentLoaded', () => {
    // Initialise PWA & Cart
    initCart();
    initMenuFilters();
    initOrderTracking();
});

/* ==========================================================================
   1. Cart System (LocalStorage Persisted)
   ========================================================================== */
let cart = [];

function initCart() {
    // Load cart from localStorage
    const savedCart = localStorage.getItem('radhika_cart');
    if (savedCart) {
        try {
            cart = JSON.parse(savedCart);
        } catch (e) {
            cart = [];
        }
    }
    updateCartUI();

    // Bind Add to Cart buttons
    document.querySelectorAll('.add-to-cart-btn').forEach(btn => {
        btn.addEventListener('click', (e) => {
            const id = parseInt(btn.dataset.id);
            const name = btn.dataset.name;
            const price = parseFloat(btn.dataset.price);
            addToCart(id, name, price);
        });
    });
}

function saveCart() {
    localStorage.setItem('radhika_cart', JSON.stringify(cart));
    updateCartUI();
}

function addToCart(id, name, price) {
    const existing = cart.find(item => item.id === id);
    if (existing) {
        existing.qty += 1;
    } else {
        cart.push({ id, name, price, qty: 1 });
    }
    saveCart();
    
    // Web Audio micro-interaction (soft feedback click)
    playSoftClickTone();
    
    // Show quick feedback visual
    showAlert('success', `${name} added to your basket!`);
}

function updateCartUI() {
    const cartList = document.getElementById('cartItemsList');
    const badge = document.getElementById('cartCountBadge');
    const subtotalEl = document.getElementById('cartSubtotal');
    const totalEl = document.getElementById('cartTotal');

    if (!cartList) return;

    // Update Badge
    const totalQty = cart.reduce((sum, item) => sum + item.qty, 0);
    if (totalQty > 0) {
        badge.textContent = totalQty;
        badge.classList.remove('d-none');
    } else {
        badge.classList.add('d-none');
    }

    if (cart.length === 0) {
        cartList.innerHTML = `
            <div class="text-center text-white-50 py-5">
                <i class="fa-solid fa-clipboard-list fs-1 mb-3"></i>
                <p>Your basket is empty.</p>
                <button class="btn btn-sm btn-outline-gold" data-bs-dismiss="offcanvas">Browse Menu</button>
            </div>
        `;
        subtotalEl.textContent = '₹0.00';
        totalEl.textContent = '₹0.00';
        return;
    }

    // Render items
    let listHtml = '<div class="list-group list-group-flush bg-transparent">';
    let subtotal = 0;

    cart.forEach(item => {
        const itemTotal = item.price * item.qty;
        subtotal += itemTotal;
        
        listHtml += `
            <div class="list-group-item bg-transparent text-white border-secondary px-0 py-3 d-flex justify-content-between align-items-center">
                <div style="max-width: 60%;">
                    <h6 class="mb-0 fw-bold">${item.name}</h6>
                    <small class="text-gold-accent" style="color: var(--gold-accent);">₹${item.price.toFixed(2)} each</small>
                </div>
                <div class="d-flex align-items-center">
                    <div class="input-group input-group-sm me-2" style="width: 100px;">
                        <button class="btn btn-outline-gold px-2" type="button" onclick="adjustQty(${item.id}, -1)">-</button>
                        <span class="form-control text-center bg-dark text-white border-secondary px-1">${item.qty}</span>
                        <button class="btn btn-outline-gold px-2" type="button" onclick="adjustQty(${item.id}, 1)">+</button>
                    </div>
                    <span class="fw-bold me-2" style="min-width: 65px; text-align: right;">₹${itemTotal.toFixed(2)}</span>
                    <button class="btn btn-sm btn-outline-danger border-0" onclick="removeFromCart(${item.id})">
                        <i class="fa-solid fa-trash-can"></i>
                    </button>
                </div>
            </div>
        `;
    });

    listHtml += '</div>';
    cartList.innerHTML = listHtml;
    
    subtotalEl.textContent = `₹${subtotal.toFixed(2)}`;
    totalEl.textContent = `₹${subtotal.toFixed(2)}`;
}

window.adjustQty = function(id, delta) {
    const item = cart.find(item => item.id === id);
    if (item) {
        item.qty += delta;
        if (item.qty <= 0) {
            cart = cart.filter(i => i.id !== id);
        }
        saveCart();
    }
}

window.removeFromCart = function(id) {
    cart = cart.filter(item => item.id !== id);
    saveCart();
}

/* ==========================================================================
   2. Menu Filtering & Searching
   ========================================================================== */
function initMenuFilters() {
    const searchInput = document.getElementById('menuSearch');
    const vegSwitch = document.getElementById('vegOnlyFilter');
    const categoryPills = document.querySelectorAll('.category-pill');

    if (!searchInput) return;

    // Text Search Filter
    searchInput.addEventListener('input', filterMenu);

    // Veg Only Toggle
    vegSwitch.addEventListener('change', filterMenu);

    // Category Pill Filter
    categoryPills.forEach(pill => {
        pill.addEventListener('click', () => {
            categoryPills.forEach(p => p.classList.remove('active'));
            pill.classList.add('active');
            filterMenu();
        });
    });
}

function filterMenu() {
    const query = document.getElementById('menuSearch').value.toLowerCase();
    const vegOnly = document.getElementById('vegOnlyFilter').checked;
    
    let activeCategory = 'all';
    const activePill = document.querySelector('.category-pill.active');
    if (activePill) {
        activeCategory = activePill.dataset.category;
    }

    // 1. Hide/Show Items based on Search text + Veg Filter
    document.querySelectorAll('.menu-item-card').forEach(card => {
        const matchesSearch = card.dataset.name.includes(query);
        const matchesVeg = !vegOnly || parseInt(card.dataset.veg) === 1;
        
        if (matchesSearch && matchesVeg) {
            card.classList.remove('d-none');
        } else {
            card.classList.add('d-none');
        }
    });

    // 2. Hide/Show Category Group Rows based on category pill
    document.querySelectorAll('.category-group-header, .category-group-row').forEach(container => {
        const catName = container.dataset.categoryGroup;
        const matchesPill = activeCategory === 'all' || catName === activeCategory;
        
        // Count visible items in this group row
        let visibleItems = 0;
        if (container.classList.contains('category-group-row')) {
            visibleItems = container.querySelectorAll('.menu-item-card:not(.d-none)').length;
        }

        if (matchesPill) {
            container.classList.remove('d-none');
        } else {
            container.classList.add('d-none');
        }
    });

    // 3. Hide category headers if they contain zero visible items (when searching or toggling veg)
    document.querySelectorAll('.category-group-header').forEach(header => {
        if (header.classList.contains('d-none')) return;
        
        const catName = header.dataset.categoryGroup;
        const matchingRow = document.querySelector(`.category-group-row[data-category-group="${catName}"]`);
        
        if (matchingRow) {
            const visibleItems = matchingRow.querySelectorAll('.menu-item-card:not(.d-none)').length;
            if (visibleItems === 0) {
                header.classList.add('d-none');
                matchingRow.classList.add('d-none');
            } else {
                header.classList.remove('d-none');
                matchingRow.classList.remove('d-none');
            }
        }
    });

    // 4. Hide/Show Chef's recommendation container
    const featuredSection = document.getElementById('featuredSection');
    if (featuredSection) {
        const matchingFeatured = featuredSection.querySelectorAll('.featured-card-container');
        let visibleFeatured = 0;
        
        matchingFeatured.forEach(card => {
            const matchesVeg = !vegOnly || parseInt(card.dataset.veg) === 1;
            if (matchesVeg && activeCategory === 'all' && query === '') {
                card.classList.remove('d-none');
                visibleFeatured++;
            } else {
                card.classList.add('d-none');
            }
        });
        
        if (visibleFeatured === 0 || activeCategory !== 'all' || query !== '') {
            featuredSection.classList.add('d-none');
        } else {
            featuredSection.classList.remove('d-none');
        }
    }
}

/* ==========================================================================
   3. Checkout / Place Order
   ========================================================================== */
window.checkoutCart = function() {
    if (cart.length === 0) {
        showAlert('danger', 'Your basket is empty!');
        return;
    }

    const checkoutBtn = document.getElementById('checkoutBtn');
    const notesInput = document.getElementById('orderNotes');
    const notes = notesInput ? notesInput.value : '';

    if (checkoutBtn) {
        checkoutBtn.disabled = true;
        checkoutBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Placing Order...';
    }

    const formData = new FormData();
    formData.append('cart', JSON.stringify(cart));
    formData.append('notes', notes);

    fetch('api/place_order.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', data.message);
            
            // Clear Cart
            cart = [];
            localStorage.removeItem('radhika_cart');
            updateCartUI();
            if (notesInput) notesInput.value = '';

            // Store active order info client-side
            localStorage.setItem('active_order_number', data.order_number);
            
            // Close Cart drawer
            const drawerEl = document.getElementById('cartDrawer');
            if (drawerEl) {
                const drawerInstance = bootstrap.Offcanvas.getInstance(drawerEl);
                if (drawerInstance) drawerInstance.hide();
            }

            // Play success sound and start tracking
            playOrderSuccessTone();
            startTracking(data.order_number);
        } else {
            showAlert('danger', 'Checkout failed: ' + data.message);
            if (checkoutBtn) {
                checkoutBtn.disabled = false;
                checkoutBtn.innerHTML = '<i class="fa-solid fa-bowl-rice me-2"></i> Place Order';
            }
        }
    })
    .catch(error => {
        showAlert('danger', 'Network connection error. Please try again.');
        if (checkoutBtn) {
            checkoutBtn.disabled = false;
            checkoutBtn.innerHTML = '<i class="fa-solid fa-bowl-rice me-2"></i> Place Order';
        }
    });
}

/* ==========================================================================
   4. Real-Time Order Tracking (AJAX Polling)
   ========================================================================== */
let trackingInterval = null;
let lastStatus = '';

function initOrderTracking() {
    // Check if there is an active order stored
    const activeOrderNum = localStorage.getItem('active_order_number');
    if (activeOrderNum) {
        startTracking(activeOrderNum);
    }
}

function startTracking(orderNumber) {
    localStorage.setItem('active_order_number', orderNumber);
    
    const trackerBar = document.getElementById('active-order-tracker');
    const trackerNum = document.getElementById('tracker-order-num');
    
    if (trackerBar && trackerNum) {
        trackerNum.textContent = orderNumber;
        trackerBar.classList.remove('d-none');
    }

    // Run first check immediately
    pollOrderStatus(orderNumber);

    // Set polling interval
    if (trackingInterval) clearInterval(trackingInterval);
    trackingInterval = setInterval(() => {
        pollOrderStatus(orderNumber);
    }, 5000);
}

function pollOrderStatus(orderNumber) {
    fetch(`api/get_order_status.php?order_number=${encodeURIComponent(orderNumber)}`)
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            const status = data.status;
            
            // Update UI components
            updateTrackerUI(data);
            
            // Check status change for audio chimes
            if (status !== lastStatus) {
                if (lastStatus !== '') {
                    // Play alert sound on actual status updates
                    playStatusUpdateTone();
                    showAlert('info', `Order ${orderNumber} status changed to: ${status}`);
                }
                lastStatus = status;
            }

            // Stop polling if Completed or Rejected
            if (status === 'Completed' || status === 'Rejected') {
                clearInterval(trackingInterval);
                trackingInterval = null;
                // Leave tracking reference in storage but remove bar after a delay
                setTimeout(() => {
                    const bar = document.getElementById('active-order-tracker');
                    if (bar) bar.classList.add('d-none');
                    localStorage.removeItem('active_order_number');
                    lastStatus = '';
                }, 60000); // Hide banner 1 min after completion
            }
        } else {
            // If order not found, clear tracker
            clearInterval(trackingInterval);
            trackingInterval = null;
            const bar = document.getElementById('active-order-tracker');
            if (bar) bar.classList.add('d-none');
            localStorage.removeItem('active_order_number');
            lastStatus = '';
        }
    })
    .catch(() => {
        // Suppress network errors in background polling
    });
}

function updateTrackerUI(data) {
    const badge = document.getElementById('tracker-order-badge');
    const modalNum = document.getElementById('track-order-number');
    const modalStatus = document.getElementById('track-order-status');
    const modalItemsList = document.getElementById('track-items-list');
    const modalTotal = document.getElementById('track-total-amount');
    const timelineSteps = document.getElementById('timeline-steps');

    const statusColors = {
        'Pending': '#f1c40f',
        'Accepted': '#3498db',
        'Preparing': '#e67e22',
        'Ready': '#2ecc71',
        'Completed': '#2ecc71',
        'Rejected': '#e74c3c'
    };

    const statusText = {
        'Pending': 'Awaiting Approval',
        'Accepted': 'Accepted by Cashier',
        'Preparing': 'Preparing in Kitchen',
        'Ready': 'Ready to Serve',
        'Completed': 'Served & Completed',
        'Rejected': 'Order Rejected'
    };

    const color = statusColors[data.status] || '#a0a0a0';
    const text = statusText[data.status] || data.status;

    // Update Banner Badge
    if (badge) {
        badge.textContent = text;
        badge.style.backgroundColor = color;
        badge.style.color = (data.status === 'Pending' || data.status === 'Ready') ? '#000000' : '#ffffff';
    }

    // Update Modal Fields
    if (modalNum) modalNum.textContent = data.order_number;
    if (modalStatus) {
        modalStatus.textContent = text;
        modalStatus.style.backgroundColor = color;
        modalStatus.style.color = (data.status === 'Pending' || data.status === 'Ready') ? '#000000' : '#ffffff';
    }
    if (modalTotal) modalTotal.textContent = `₹${parseFloat(data.total_amount).toFixed(2)}`;

    // Update Itemized details in modal
    if (modalItemsList && data.items) {
        let itemsHtml = '';
        data.items.forEach(item => {
            itemsHtml += `
                <div class="d-flex justify-content-between mb-1">
                    <span>${item.name} <span class="text-white-50">x ${item.quantity}</span></span>
                    <span>₹${(parseFloat(item.price) * parseInt(item.quantity)).toFixed(2)}</span>
                </div>
            `;
        });
        modalItemsList.innerHTML = itemsHtml;
    }

    // Update Timeline Steps
    if (timelineSteps && data.timeline) {
        let stepsHtml = '';
        const allSteps = ['Pending', 'Accepted', 'Preparing', 'Ready', 'Completed'];
        const currentActiveIndex = allSteps.indexOf(data.status);
        
        if (data.status === 'Rejected') {
            stepsHtml = `
                <li class="timeline-step-item active">
                    <span class="timeline-icon-dot" style="background-color: #e74c3c; box-shadow: 0 0 10px #e74c3c;"></span>
                    <strong class="text-danger d-block">Order Rejected</strong>
                    <p class="text-white-50 small mb-0">${data.notes ? 'Reason: ' + data.notes : 'Your order was declined by the restaurant.'}</p>
                </li>
            `;
        } else {
            allSteps.forEach((stepName, index) => {
                let stepClass = '';
                let stepTime = '';

                const matchedHistory = data.timeline.find(h => h.status === stepName);
                if (matchedHistory) {
                    stepTime = matchedHistory.time;
                }

                if (index === currentActiveIndex) {
                    stepClass = 'active';
                } else if (index < currentActiveIndex || (matchedHistory && currentActiveIndex === -1)) {
                    stepClass = 'completed';
                }

                stepsHtml += `
                    <li class="timeline-step-item ${stepClass}">
                        <span class="timeline-icon-dot"></span>
                        <div class="d-flex justify-content-between align-items-center">
                            <strong class="${stepClass === 'active' ? 'text-gold-accent' : 'text-white'}">${statusText[stepName]}</strong>
                            <?php if (!empty($stepTime)): ?>
                            <span class="text-white-50 small">${stepTime}</span>
                            <?php endif; ?>
                        </div>
                    </li>
                `;
            });
        }
        timelineSteps.innerHTML = stepsHtml;
    }
}

/* ==========================================================================
   5. Web Audio API Sound Generation (No Static files needed!)
   ========================================================================== */
function playSoftClickTone() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = audioCtx.createOscillator();
        const gain = audioCtx.createGain();
        osc.connect(gain);
        gain.connect(audioCtx.destination);
        osc.type = 'sine';
        osc.frequency.setValueAtTime(600, audioCtx.currentTime);
        gain.gain.setValueAtTime(0.1, audioCtx.currentTime);
        gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.05);
        osc.start();
        osc.stop(audioCtx.currentTime + 0.05);
    } catch(e){}
}

function playOrderSuccessTone() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        
        // Success chord (C Maj arpeggio: C5 -> E5 -> G5)
        const notes = [523.25, 659.25, 783.99]; 
        notes.forEach((freq, idx) => {
            const osc = audioCtx.createOscillator();
            const gain = audioCtx.createGain();
            osc.connect(gain);
            gain.connect(audioCtx.destination);
            osc.type = 'triangle';
            osc.frequency.setValueAtTime(freq, audioCtx.currentTime + (idx * 0.08));
            gain.gain.setValueAtTime(0, audioCtx.currentTime);
            gain.gain.setValueAtTime(0.3, audioCtx.currentTime + (idx * 0.08));
            gain.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + (idx * 0.08) + 0.3);
            osc.start(audioCtx.currentTime + (idx * 0.08));
            osc.stop(audioCtx.currentTime + (idx * 0.08) + 0.3);
        });
    } catch(e){}
}

function playStatusUpdateTone() {
    try {
        const audioCtx = new (window.AudioContext || window.webkitAudioContext)();
        
        // Upward notification chime (E5 -> A5)
        const osc1 = audioCtx.createOscillator();
        const osc2 = audioCtx.createOscillator();
        const gain1 = audioCtx.createGain();
        const gain2 = audioCtx.createGain();
        
        osc1.connect(gain1);
        gain1.connect(audioCtx.destination);
        osc1.type = 'sine';
        osc1.frequency.setValueAtTime(659.25, audioCtx.currentTime);
        gain1.gain.setValueAtTime(0.2, audioCtx.currentTime);
        gain1.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.25);
        
        osc2.connect(gain2);
        gain2.connect(audioCtx.destination);
        osc2.type = 'sine';
        osc2.frequency.setValueAtTime(880.00, audioCtx.currentTime + 0.1);
        gain2.gain.setValueAtTime(0, audioCtx.currentTime);
        gain2.gain.setValueAtTime(0.2, audioCtx.currentTime + 0.1);
        gain2.gain.exponentialRampToValueAtTime(0.001, audioCtx.currentTime + 0.35);
        
        osc1.start();
        osc1.stop(audioCtx.currentTime + 0.25);
        osc2.start(audioCtx.currentTime + 0.1);
        osc2.stop(audioCtx.currentTime + 0.35);
    } catch(e){}
}
