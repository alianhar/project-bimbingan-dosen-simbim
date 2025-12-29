<?php
$user = Session::get('user');
$role = Session::getUserRole();
$userName = Session::getUserName();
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
                <a class="nav-link" href="#" id="notificationsDropdown" role="button" data-bs-toggle="dropdown">
                    <i class="fa fa-bell fa-lg"></i>
                    <span class="notification-badge" id="notificationBadge" style="display: none;">0</span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="notificationsDropdown" style="min-width: 300px;">
                    <li><h6 class="dropdown-header">Notifikasi</h6></li>
                    <li><hr class="dropdown-divider"></li>
                    <li id="notificationList">
                        <div class="dropdown-item text-center text-muted py-3">
                            <small>Tidak ada notifikasi baru</small>
                        </div>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <a class="dropdown-item text-center small" href="<?= base_url($role . '/notifications') ?>">
                            Lihat Semua Notifikasi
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