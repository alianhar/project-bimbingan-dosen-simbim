<?php
$user = Session::get('user');
$role = Session::getUserRole();
$userName = Session::getUserName();
$userId = Session::get(SESSION_USER_ID);

// Get unread notification count and recent notifications
$unreadNotifCount = 0;
$recentNotifications = [];
if ($userId) {
    require_once HELPER_PATH . '/Notification.php';
    $unreadNotifCount = Notification::getUnreadCount($userId);
    $recentNotifications = Notification::getRecent($userId, 5);
}
?>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg navbar-custom">
    <div class="container-fluid">
        <button class="btn btn-link text-white d-lg-none" id="sidebarToggle" type="button">
            <i class="fa fa-bars fa-lg"></i>
        </button>
        
        <a class="navbar-brand ms-2" href="<?= base_url($role . '/dashboard') ?>">
            <i class="fa fa-graduation-cap"></i> <?= APP_NAME ?>
        </a>
        
        <ul class="navbar-nav ms-auto d-flex flex-row align-items-center">
            <!-- Notifications -->
            <li class="nav-item dropdown me-3 position-relative">
                <a class="nav-link position-relative" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                    <i class="fa fa-bell fa-lg"></i>
                    <?php if ($unreadNotifCount > 0): ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" id="notificationBadge">
                            <?= $unreadNotifCount > 99 ? '99+' : $unreadNotifCount ?>
                        </span>
                    <?php else: ?>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger notification-badge" id="notificationBadge" style="display: none;">0</span>
                    <?php endif; ?>
                </a>
                <ul class="dropdown-menu dropdown-menu-end notification-dropdown" aria-labelledby="notificationsDropdown" style="min-width: 350px; max-height: 400px; overflow-y: auto;">
                    <li class="dropdown-header d-flex justify-content-between align-items-center px-3 py-2">
                        <span class="fw-bold">
                            <i class="fa fa-bell me-1"></i> Notifikasi
                            <?php if ($unreadNotifCount > 0): ?>
                                <span class="badge bg-danger"><?= $unreadNotifCount ?></span>
                            <?php endif; ?>
                        </span>
                        <?php if ($unreadNotifCount > 0): ?>
                            <a href="<?= base_url('notification/markAllRead') ?>" class="btn btn-link btn-sm text-primary p-0" 
                               onclick="event.preventDefault(); markAllNotificationsRead();">
                                <small>Tandai dibaca</small>
                            </a>
                        <?php endif; ?>
                    </li>
                    <li><hr class="dropdown-divider my-0"></li>
                    <li id="notificationList" class="notification-list">
                        <?php if (empty($recentNotifications)): ?>
                            <div class="text-center py-4 text-muted" id="noNotifications">
                                <i class="fa fa-bell-slash fa-2x mb-2"></i>
                                <p class="mb-0 small">Tidak ada notifikasi</p>
                            </div>
                        <?php else: ?>
                            <?php foreach ($recentNotifications as $notif): 
                                $icon = Notification::getIcon($notif['type']);
                                $color = Notification::getColor($notif['type']);
                                $isUnread = !$notif['is_read'];
                                $timeAgo = time() - strtotime($notif['created_at']);
                                if ($timeAgo < 60) $timeAgoStr = 'Baru saja';
                                elseif ($timeAgo < 3600) $timeAgoStr = floor($timeAgo/60) . ' menit lalu';
                                elseif ($timeAgo < 86400) $timeAgoStr = floor($timeAgo/3600) . ' jam lalu';
                                elseif ($timeAgo < 604800) $timeAgoStr = floor($timeAgo/86400) . ' hari lalu';
                                else $timeAgoStr = date('d M Y', strtotime($notif['created_at']));
                            ?>
                                <a href="<?= base_url('notification/markRead/' . $notif['id']) ?>" 
                                   class="dropdown-item py-2 <?= $isUnread ? 'bg-light border-start border-3 border-primary' : '' ?>" 
                                   style="white-space: normal;">
                                    <div class="d-flex align-items-start">
                                        <span class="badge bg-<?= $color ?> rounded-pill p-2 me-2">
                                            <i class="fa fa-<?= $icon ?>"></i>
                                        </span>
                                        <div class="flex-grow-1">
                                            <div class="fw-bold small"><?= e($notif['title']) ?></div>
                                            <div class="text-muted small text-truncate" style="max-width: 220px;">
                                                <?= e($notif['message']) ?>
                                            </div>
                                            <small class="text-muted"><?= $timeAgoStr ?></small>
                                        </div>
                                    </div>
                                </a>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </li>
                    <li><hr class="dropdown-divider my-0"></li>
                    <li>
                        <a class="dropdown-item text-center py-2" href="<?= base_url('notification') ?>">
                            <small class="text-primary"><i class="fa fa-external-link me-1"></i> Lihat Semua Notifikasi</small>
                        </a>
                    </li>
                </ul>
            </li>
            
            <!-- User Profile -->
            <li class="nav-item dropdown">
                <a class="nav-link dropdown-toggle" href="#" id="userDropdown" role="button" data-bs-toggle="dropdown">
                    <i class="fa fa-user-circle fa-lg me-1"></i>
                    <span class="d-none d-md-inline"><?= e($userName) ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userDropdown">
                    <li><h6 class="dropdown-header">
                        <?= ucfirst($role) ?>
                        <?php if (isset($user['identifier'])): ?>
                            <br><small class="text-muted"><?= e($user['identifier']) ?></small>
                        <?php endif; ?>
                    </h6></li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url($role . '/profile') ?>">
                            <i class="fa fa-user me-2"></i> Profil Saya
                        </a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="<?= base_url($role . '/settings') ?>">
                            <i class="fa fa-cog me-2"></i> Pengaturan
                        </a>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-danger" href="<?= base_url('auth/logout') ?>">
                            <i class="fa fa-sign-out me-2"></i> Logout
                        </a>
                    </li>
                </ul>
            </li>
        </ul>
    </div>
</nav>