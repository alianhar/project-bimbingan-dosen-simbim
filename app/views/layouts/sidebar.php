<?php
$role = Session::getUserRole();
$userName = Session::getUserName();
$userProdi = $user['prodi'] ?? '-';
?>

<!-- Sidebar -->
<aside class="sidebar">
    <div class="sidebar-header">
        <h5><i class="fa fa-user-circle"></i> <?= e($userName) ?></h5>
        <p><?= ucfirst($role) ?> - <?= e($userProdi) ?></p>
    </div>
    
    <ul class="sidebar-menu">
        <?php if ($role === ROLE_ADMIN): ?>
            <!-- Admin Menu -->
            <li>
                <a href="<?= base_url('admin/dashboard') ?>">
                    <i class="fa fa-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/dosen') ?>">
                    <i class="fa fa-user-md"></i>
                    <span>Kelola Dosen</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/mahasiswa') ?>">
                    <i class="fa fa-graduation-cap"></i>
                    <span>Kelola Mahasiswa</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/users') ?>">
                    <i class="fa fa-users"></i>
                    <span>Kelola Pengguna</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/appointments') ?>">
                    <i class="fa fa-calendar"></i>
                    <span>Monitoring Bimbingan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/reports') ?>">
                    <i class="fa fa-file-text"></i>
                    <span>Laporan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('admin/settings') ?>">
                    <i class="fa fa-cog"></i>
                    <span>Pengaturan</span>
                </a>
            </li>
            
        <?php elseif ($role === ROLE_DOSEN): ?>
            <!-- Dosen Menu -->
            <li>
                <a href="<?= base_url('dosen/dashboard') ?>">
                    <i class="fa fa-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('dosen/availability') ?>">
                    <i class="fa fa-clock-o"></i>
                    <span>Jadwal Ketersediaan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('dosen/appointments') ?>">
                    <i class="fa fa-calendar"></i>
                    <span>Jadwal Bimbingan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('dosen/mahasiswa') ?>">
                    <i class="fa fa-users"></i>
                    <span>Mahasiswa Bimbingan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('dosen/logbook') ?>">
                    <i class="fa fa-book"></i>
                    <span>Logbook Bimbingan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('dosen/calendar') ?>">
                    <i class="fa fa-calendar-check-o"></i>
                    <span>Kalender</span>
                </a>
            </li>
            
        <?php elseif ($role === ROLE_MAHASISWA): ?>
            <!-- Mahasiswa Menu -->
            <li>
                <a href="<?= base_url('mahasiswa/dashboard') ?>">
                    <i class="fa fa-dashboard"></i>
                    <span>Dashboard</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('mahasiswa/booking') ?>">
                    <i class="fa fa-calendar-plus-o"></i>
                    <span>Booking Bimbingan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('mahasiswa/appointments') ?>">
                    <i class="fa fa-calendar"></i>
                    <span>Jadwal Bimbingan</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('mahasiswa/logbook') ?>">
                    <i class="fa fa-book"></i>
                    <span>Logbook Saya</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('mahasiswa/dosen') ?>">
                    <i class="fa fa-user-md"></i>
                    <span>Dosen Pembimbing</span>
                </a>
            </li>
            <li>
                <a href="<?= base_url('mahasiswa/calendar') ?>">
                    <i class="fa fa-calendar-check-o"></i>
                    <span>Kalender</span>
                </a>
            </li>
        <?php endif; ?>
        
        <li>
            <a href="<?= base_url('auth/logout') ?>" class="text-danger">
                <i class="fa fa-sign-out"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</aside>