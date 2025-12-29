<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-dashboard"></i> Dashboard Mahasiswa</h1>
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
                        <i class="fa fa-calendar"></i>
                    </div>
                    <h3><?= $stats['total_appointments'] ?></h3>
                    <p>Total Bimbingan</p>
                    <a href="<?= base_url('mahasiswa/appointments') ?>" class="small">
                        Lihat Semua <i class="fa fa-arrow-right"></i>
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
                    <h3><?= $stats['completed'] ?></h3>
                    <p>Bimbingan Selesai</p>
                    <a href="<?= base_url('mahasiswa/logbook') ?>" class="small">
                        Lihat Logbook <i class="fa fa-arrow-right"></i>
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
                    <h3><?= $stats['upcoming'] ?></h3>
                    <p>Jadwal Mendatang</p>
                    <a href="<?= base_url('mahasiswa/calendar') ?>" class="small">
                        Lihat Kalender <i class="fa fa-arrow-right"></i>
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
                    <h3><?= $stats['logbook_approved'] ?></h3>
                    <p>Logbook Approved</p>
                    <small class="text-muted">
                        Dari <?= $stats['completed'] ?> bimbingan selesai
                    </small>
                </div>
            </div>
        </div>
    </div>
    
    <div class="row">
        <!-- Dosen Pembimbing Info -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-gradient text-white">
                    <h5 class="mb-0"><i class="fa fa-user-md"></i> Dosen Pembimbing</h5>
                </div>
                <div class="card-body">
                    <!-- Dosen Pembimbing 1 -->
                    <div class="mb-4 pb-3 border-bottom">
                        <h6 class="text-primary mb-2">
                            <i class="fa fa-user-circle"></i> Pembimbing 1
                        </h6>
                        <h5 class="mb-1"><?= e($dosenPembimbing['dosen1_name']) ?></h5>
                        <p class="mb-1 text-muted"><small>NIDN: <?= e($dosenPembimbing['dosen1_nidn']) ?></small></p>
                        <?php if ($dosenPembimbing['dosen1_phone']): ?>
                            <p class="mb-0 text-muted">
                                <i class="fa fa-phone"></i> <?= e($dosenPembimbing['dosen1_phone']) ?>
                            </p>
                        <?php endif; ?>
                        <a href="<?= base_url('mahasiswa/booking?dosen=' . $dosenPembimbing['dosen1_id']) ?>" 
                           class="btn btn-sm btn-outline-primary mt-2">
                            <i class="fa fa-calendar-plus-o"></i> Book Bimbingan
                        </a>
                    </div>
                    
                    <!-- Dosen Pembimbing 2 -->
                    <?php if ($dosenPembimbing['dosen2_id']): ?>
                        <div>
                            <h6 class="text-success mb-2">
                                <i class="fa fa-user-circle"></i> Pembimbing 2
                            </h6>
                            <h5 class="mb-1"><?= e($dosenPembimbing['dosen2_name']) ?></h5>
                            <p class="mb-1 text-muted"><small>NIDN: <?= e($dosenPembimbing['dosen2_nidn']) ?></small></p>
                            <?php if ($dosenPembimbing['dosen2_phone']): ?>
                                <p class="mb-0 text-muted">
                                    <i class="fa fa-phone"></i> <?= e($dosenPembimbing['dosen2_phone']) ?>
                                </p>
                            <?php endif; ?>
                            <a href="<?= base_url('mahasiswa/booking?dosen=' . $dosenPembimbing['dosen2_id']) ?>" 
                               class="btn btn-sm btn-outline-success mt-2">
                                <i class="fa fa-calendar-plus-o"></i> Book Bimbingan
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Upcoming Appointments -->
        <div class="col-lg-6 mb-4">
            <div class="card">
                <div class="card-header bg-gradient text-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-calendar"></i> Jadwal Mendatang</h5>
                    <a href="<?= base_url('mahasiswa/appointments') ?>" class="btn btn-sm btn-light">
                        Lihat Semua
                    </a>
                </div>
                <div class="card-body">
                    <?php if (!empty($upcomingAppointments)): ?>
                        <div class="list-group list-group-flush">
                            <?php foreach ($upcomingAppointments as $appointment): ?>
                                <div class="list-group-item px-0">
                                    <div class="d-flex justify-content-between align-items-start">
                                        <div>
                                            <h6 class="mb-1"><?= e($appointment['dosen_name']) ?></h6>
                                            <p class="mb-1 small text-muted"><?= e($appointment['nidn']) ?></p>
                                            <p class="mb-1 small"><?= e(substr($appointment['topic'], 0, 40)) ?><?= strlen($appointment['topic']) > 40 ? '...' : '' ?></p>
                                        </div>
                                        <div class="text-end">
                                            <span class="badge bg-<?= get_status_color($appointment['status']) ?> mb-1">
                                                <?= ucfirst($appointment['status']) ?>
                                            </span>
                                            <p class="small mb-0 text-muted">
                                                <i class="fa fa-calendar"></i> 
                                                <?= format_date($appointment['appointment_date'], 'd M Y') ?>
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
                            <p class="mb-3">Belum ada jadwal mendatang</p>
                            <a href="<?= base_url('mahasiswa/booking') ?>" class="btn btn-gradient btn-custom">
                                <i class="fa fa-calendar-plus-o"></i> Book Bimbingan Sekarang
                            </a>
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
                            <a href="<?= base_url('mahasiswa/booking') ?>" class="btn btn-gradient btn-custom w-100">
                                <i class="fa fa-calendar-plus-o"></i> Book Bimbingan Baru
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?= base_url('mahasiswa/calendar') ?>" class="btn btn-outline-primary w-100">
                                <i class="fa fa-calendar-check-o"></i> Lihat Kalender
                            </a>
                        </div>
                        <div class="col-md-4 mb-2">
                            <a href="<?= base_url('mahasiswa/logbook') ?>" class="btn btn-outline-info w-100">
                                <i class="fa fa-book"></i> Lihat Logbook Saya
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>