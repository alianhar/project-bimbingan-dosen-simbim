<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-dashboard"></i> Dashboard Dosen</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active">Dashboard</li>
            </ol>
        </nav>
    </div>
    
    <!-- Flash Messages -->
    <?php
    $flash = Session::getFlash();
    if ($flash):
        $alertClass = 'alert-' . ($flash['type'] === MSG_SUCCESS ? 'success' : 
                                 ($flash['type'] === MSG_ERROR ? 'danger' : 
                                 ($flash['type'] === MSG_WARNING ? 'warning' : 'info')));
    ?>
        <div class="alert <?= $alertClass ?> alert-dismissible fade show alert-custom" role="alert">
            <i class="fa fa-<?= $flash['type'] === MSG_SUCCESS ? 'check-circle' : 
                              ($flash['type'] === MSG_ERROR ? 'exclamation-circle' : 
                              ($flash['type'] === MSG_WARNING ? 'exclamation-triangle' : 'info-circle')) ?>"></i>
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon primary">
                        <i class="fa fa-users"></i>
                    </div>
                    <h3><?= $stats['total_mahasiswa'] ?></h3>
                    <p>Mahasiswa Bimbingan</p>
                    <a href="<?= base_url('dosen/mahasiswa') ?>" class="small">
                        Lihat Daftar <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon warning">
                        <i class="fa fa-clock-o"></i>
                    </div>
                    <h3><?= $stats['pending_appointments'] ?></h3>
                    <p>Perlu Disetujui</p>
                    <a href="<?= base_url('dosen/appointments?status=pending') ?>" class="small">
                        Lihat Detail <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon success">
                        <i class="fa fa-check-circle"></i>
                    </div>
                    <h3><?= $stats['completed_this_month'] ?></h3>
                    <p>Selesai Bulan Ini</p>
                    <a href="<?= base_url('dosen/appointments?status=completed') ?>" class="small">
                        Lihat History <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon info">
                        <i class="fa fa-book"></i>
                    </div>
                    <h3><?= $stats['pending_logbook'] ?></h3>
                    <p>Logbook Pending</p>
                    <a href="<?= base_url('dosen/logbook') ?>" class="small">
                        Review Logbook <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Today's Schedule -->
        <div class="col-lg-6 mb-4">
            <div class="card table-card">
                <div class="card-header">
                    <h5 class="mb-0"><i class="fa fa-calendar-check-o"></i> Jadwal Hari Ini</h5>
                </div>
                <div class="card-body">
                    <?php if (!empty($todayAppointments)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($todayAppointments as $appointment): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?= e($appointment['mahasiswa_name']) ?></h6>
                                            <p class="mb-1 small text-muted"><?= e($appointment['nim']) ?></p>
                                            <p class="mb-1 small"><?= e(substr($appointment['topic'], 0, 50)) ?><?= strlen($appointment['topic']) > 50 ? '...' : '' ?></p>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-<?= get_status_color($appointment['status']) ?> mb-1">
                                                <?= ucfirst($appointment['status']) ?>
                                            </span>
                                            <p class="small mb-0 text-muted">
                                                <i class="fa fa-clock-o"></i> 
                                                <?= format_time($appointment['start_time']) ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fa fa-calendar fa-3x mb-3 d-block"></i>
                            <p>Tidak ada jadwal hari ini</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Appointments -->
        <div class="col-lg-6 mb-4">
            <div class="card table-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-calendar"></i> Jadwal Mendatang</h5>
                    <a href="<?= base_url('dosen/calendar') ?>" class="btn btn-sm btn-light">
                        <i class="fa fa-calendar-check-o"></i> Kalender
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcomingAppointments)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcomingAppointments as $appointment): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?= e($appointment['mahasiswa_name']) ?></h6>
                                            <p class="mb-1 small text-muted"><?= e($appointment['nim']) ?></p>
                                            <p class="mb-1 small"><?= e(substr($appointment['topic'], 0, 40)) ?><?= strlen($appointment['topic']) > 40 ? '...' : '' ?></p>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-<?= get_status_color($appointment['status']) ?> mb-1">
                                                <?= ucfirst($appointment['status']) ?>
                                            </span>
                                            <p class="small mb-0 text-muted">
                                                <i class="fa fa-calendar"></i> 
                                                <?= format_date($appointment['appointment_date'], 'd M') ?>
                                            </p>
                                            <p class="small mb-0 text-muted">
                                                <i class="fa fa-clock-o"></i> 
                                                <?= format_time($appointment['start_time']) ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <div class="text-center text-muted py-4">
                            <i class="fa fa-inbox fa-3x mb-3 d-block"></i>
                            <p>Belum ada jadwal mendatang</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions -->
    <div class="row">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-bolt"></i> Aksi Cepat</h5>
                    <div class="row">
                        <div class="col-md-4 mb-2">
                            <a href="<?= base_url('dosen/availability') ?>" class="btn btn-outline-primary w-100">
                                <i class="fa fa-clock-o"></i> Atur Jadwal Ketersediaan
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?= base_url('dosen/appointments') ?>" class="btn btn-outline-success w-100">
                                <i class="fa fa-calendar"></i> Lihat Semua Jadwal
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?= base_url('dosen/logbook') ?>" class="btn btn-outline-info w-100">
                                <i class="fa fa-book"></i> Review Logbook
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>