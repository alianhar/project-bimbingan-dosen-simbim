<!-- Bootstrap 5 JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- jQuery (for AJAX) -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- SweetAlert2 JS -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    
    <!-- FullCalendar JS -->
    <script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.10/index.global.min.js"></script>
    
    <!-- SweetAlert2 Helper -->
    <script src="<?= asset('js/swal-helper.js') ?>"></script>
    
    <!-- Custom Dashboard JS -->
    <script src="<?= asset('js/dashboard.js') ?>"></script>
    
    <!-- Notification System -->
    <script>
    const BASE_URL = '<?= BASE_URL ?>';
    
    // Load notifications on dropdown open
    document.getElementById('notificationsDropdown')?.addEventListener('show.bs.dropdown', function() {
        loadNotifications();
    });
    
    // Load notifications periodically (every 60 seconds)
    setInterval(function() {
        updateNotificationBadge();
    }, 60000);
    
    // Initial load
    document.addEventListener('DOMContentLoaded', function() {
        updateNotificationBadge();
    });
    
    function loadNotifications() {
        fetch(BASE_URL + 'notification/getRecent', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                renderNotifications(data.notifications);
                updateBadgeCount(data.unreadCount);
            }
        })
        .catch(err => console.error('Failed to load notifications:', err));
    }
    
    function updateNotificationBadge() {
        fetch(BASE_URL + 'notification/getUnreadCount', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                updateBadgeCount(data.count);
            }
        })
        .catch(err => console.error('Failed to update badge:', err));
    }
    
    function updateBadgeCount(count) {
        const badge = document.getElementById('notificationBadge');
        if (badge) {
            if (count > 0) {
                badge.textContent = count > 99 ? '99+' : count;
                badge.style.display = 'inline';
            } else {
                badge.style.display = 'none';
            }
        }
    }
    
    function renderNotifications(notifications) {
        const container = document.getElementById('notificationList');
        const noNotif = document.getElementById('noNotifications');
        
        if (!container) return;
        
        if (notifications.length === 0) {
            container.innerHTML = `
                <div class="text-center py-4 text-muted" id="noNotifications">
                    <i class="fa fa-bell-slash fa-2x mb-2"></i>
                    <p class="mb-0 small">Tidak ada notifikasi</p>
                </div>
            `;
            return;
        }
        
        let html = '';
        notifications.forEach(notif => {
            const unreadClass = notif.is_read == 0 ? 'bg-light border-start border-3 border-primary' : '';
            const iconClass = getNotificationIcon(notif.type);
            const colorClass = getNotificationColor(notif.type);
            
            html += `
                <a href="${BASE_URL}notification/markRead/${notif.id}" 
                   class="dropdown-item py-2 ${unreadClass}" 
                   style="white-space: normal;">
                    <div class="d-flex align-items-start">
                        <span class="badge bg-${colorClass} rounded-pill p-2 me-2">
                            <i class="fa fa-${iconClass}"></i>
                        </span>
                        <div class="flex-grow-1">
                            <div class="fw-bold small">${escapeHtml(notif.title)}</div>
                            <div class="text-muted small text-truncate" style="max-width: 220px;">
                                ${escapeHtml(notif.message)}
                            </div>
                            <small class="text-muted">${notif.time_ago}</small>
                        </div>
                    </div>
                </a>
            `;
        });
        
        container.innerHTML = html;
    }
    
    function getNotificationIcon(type) {
        const icons = {
            'booking': 'calendar-check',
            'reminder': 'clock',
            'logbook': 'book',
            'reschedule': 'calendar',
            'cancellation': 'times-circle'
        };
        return icons[type] || 'bell';
    }
    
    function getNotificationColor(type) {
        const colors = {
            'booking': 'primary',
            'reminder': 'warning',
            'logbook': 'info',
            'reschedule': 'secondary',
            'cancellation': 'danger'
        };
        return colors[type] || 'secondary';
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    function markAllNotificationsRead() {
        fetch(BASE_URL + 'notification/markAllRead', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                loadNotifications();
                updateBadgeCount(0);
            }
        });
    }
    </script>
    
    <!-- Additional JS -->
    <?php if (isset($additional_js)): ?>
        <?php foreach ($additional_js as $js): ?>
            <script src="<?= asset($js) ?>"></script>
        <?php endforeach; ?>
    <?php endif; ?>
</body>
</html>