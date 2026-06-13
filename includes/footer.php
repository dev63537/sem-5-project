<footer class="footer mt-auto py-3 bg-dark border-top border-secondary text-center no-print" style="background-color: #0b0b0b !important; border-color: var(--border-color) !important;">
    <div class="container">
        <span class="text-white-50 small">© <?php echo date('Y'); ?> Radhika Restaurant (Amreli). Traditional Taste, Modern Ordering.</span>
    </div>
</footer>

<!-- Bootstrap 5 JS Bundle -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// Call Waiter AJAX Request
function callWaiter(tableId) {
    if (!tableId) return;
    
    const btn = document.getElementById('headerCallWaiterBtn');
    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span> Calling...';
    }
    
    fetch('api/call_waiter.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: 'table_id=' + encodeURIComponent(tableId)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showAlert('success', 'Waiter has been notified! A staff member will assist you shortly.');
            if (btn) {
                btn.innerHTML = '<i class="fa-solid fa-check me-1"></i> Called';
                btn.classList.remove('btn-outline-gold');
                btn.classList.add('btn-success');
                btn.style.color = '#ffffff';
                
                // Reset button after 30 seconds
                setTimeout(() => {
                    btn.disabled = false;
                    btn.innerHTML = '<i class="fa-solid fa-bell-concierge me-1"></i> Call Waiter';
                    btn.classList.remove('btn-success');
                    btn.classList.add('btn-outline-gold');
                    btn.style.color = '';
                }, 30000);
            }
        } else {
            showAlert('danger', 'Failed to call waiter: ' + data.message);
            if (btn) {
                btn.disabled = false;
                btn.innerHTML = '<i class="fa-solid fa-bell-concierge me-1"></i> Call Waiter';
            }
        }
    })
    .catch(error => {
        showAlert('danger', 'Network error. Please check your connection.');
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = '<i class="fa-solid fa-bell-concierge me-1"></i> Call Waiter';
        }
    });
}

// Global alert utility
function showAlert(type, message) {
    const container = document.getElementById('waiter-alert-container');
    if (!container) return;
    
    const alertHtml = `
        <div class="alert alert-${type === 'success' ? 'success' : 'danger'} alert-dismissible fade show shadow-lg" role="alert" style="background-color: #1e1e1e; color: #ffffff; border: 1px solid ${type === 'success' ? '#2ecc71' : '#e74c3c'}; min-width: 280px; max-width: 400px; border-radius: 10px;">
            <div class="d-flex align-items-center">
                <i class="fa-solid ${type === 'success' ? 'fa-circle-check text-success' : 'fa-triangle-exclamation text-danger'} fs-4 me-2"></i>
                <div class="small">${message}</div>
                <button type="button" class="btn-close btn-close-white ms-auto" data-bs-dismiss="alert" aria-label="Close" style="padding: 0.8rem;"></button>
            </div>
        </div>
    `;
    container.innerHTML = alertHtml;
    
    // Auto-dismiss alert after 6 seconds
    setTimeout(() => {
        const alertElement = container.querySelector('.alert');
        if (alertElement) {
            const bsAlert = new bootstrap.Alert(alertElement);
            bsAlert.close();
        }
    }, 6000);
}

// Register PWA Service Worker
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('sw.js')
            .then(reg => {
                console.log('PWA Service Worker registered successfully with scope: ', reg.scope);
            })
            .catch(err => {
                console.log('PWA Service Worker registration failed: ', err);
            });
    });
}
</script>
</body>
</html>
