<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-dashboard"></i> Dashboard Admin</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item active">Dashboard</li>
            </ol>
        </nav>
    </div>
    
    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>
    
    <!-- Statistics Cards Row 1 - Users -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon primary">
                        <i class="fa fa-users"></i>
                    </div>
                    <h3><?= $stats['total_users'] ?></h3>
                    <p>Total Pengguna</p>
                    <small class="text-muted">
                        <i class="fa fa-check-circle text-success"></i> 
                        <?= $stats['active_users'] ?> Aktif
                    </small>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon success">
                        <i class="fa fa-user-md"></i>
                    </div>
                    <h3><?= $stats['total_dosen'] ?></h3>
                    <p>Total Dosen</p>
                    <a href="<?= base_url('admin/dosen') ?>" class="small">
                        Kelola Dosen <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon warning">
                        <i class="fa fa-graduation-cap"></i>
                    </div>
                    <h3><?= $stats['total_mahasiswa'] ?></h3>
                    <p>Total Mahasiswa</p>
                    <a href="<?= base_url('admin/mahasiswa') ?>" class="small">
                        Kelola Mahasiswa <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
        
        <div class="col-lg-3 col-md-6 mb-4">
            <div class="card stat-card">
                <div class="card-body">
                    <div class="stat-icon info">
                        <i class="fa fa-calendar-check-o"></i>
                    </div>
                    <h3><?= $appointmentStats['total'] ?? 0 ?></h3>
                    <p>Total Bimbingan</p>
                    <a href="<?= base_url('admin/appointments') ?>" class="small">
                        Monitoring <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards Row 2 - Appointment Status -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body text-center py-3">
                    <h2 class="mb-0"><?= $appointmentStats['pending'] ?? 0 ?></h2>
                    <small><i class="fa fa-clock-o"></i> Pending</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body text-center py-3">
                    <h2 class="mb-0"><?= $appointmentStats['confirmed'] ?? 0 ?></h2>
                    <small><i class="fa fa-check"></i> Confirmed</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center py-3">
                    <h2 class="mb-0"><?= $appointmentStats['completed'] ?? 0 ?></h2>
                    <small><i class="fa fa-check-circle"></i> Completed</small>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body text-center py-3">
                    <h2 class="mb-0"><?= $appointmentStats['logbook_approved'] ?? 0 ?></h2>
                    <small><i class="fa fa-book"></i> Logbook OK</small>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Appointments & Activity Log -->
    <div class="row">
        <div class="col-lg-8 mb-4">
            <div class="card table-card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-calendar"></i> Bimbingan Terbaru</h5>
                    <a href="<?= base_url('admin/appointments') ?>" class="btn btn-sm btn-light">
                        Lihat Semua <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover table-sm">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Mahasiswa</th>
                                    <th>Dosen</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentAppointments)): ?>
                                    <?php foreach ($recentAppointments as $appointment): ?>
                                        <tr>
                                            <td>
                                                <?= format_date($appointment['appointment_date'], 'd M') ?>
                                                <br>
                                                <small class="text-muted"><?= format_time($appointment['start_time']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= e($appointment['mahasiswa_name']) ?></strong><br>
                                                <small class="text-muted"><?= e($appointment['nim']) ?></small>
                                            </td>
                                            <td><?= e($appointment['dosen_name']) ?></td>
                                            <td>
                                                <span class="badge bg-<?= get_status_color($appointment['status']) ?>">
                                                    <?= ucfirst($appointment['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-3">
                                            <i class="fa fa-inbox fa-2x mb-2 d-block"></i>
                                            Belum ada data bimbingan
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Recent Activity Log -->
        <div class="col-lg-4 mb-4">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-history"></i> Aktivitas Terbaru</h5>
                    <a href="<?= base_url('admin/activityLog') ?>" class="btn btn-sm btn-light" title="Lihat Semua">
                        <i class="fa fa-external-link"></i>
                    </a>
                </div>
                <div class="card-body p-0">
                    <div class="list-group list-group-flush" style="max-height: 320px; overflow-y: auto;">
                        <?php if (!empty($recentActivities)): ?>
                            <?php foreach (array_slice($recentActivities, 0, 8) as $activity): ?>
                                <div class="list-group-item py-2">
                                    <div class="d-flex w-100 justify-content-between">
                                        <small class="text-primary fw-bold"><?= e($activity['full_name'] ?? 'System') ?></small>
                                        <small class="text-muted"><?= date('H:i', strtotime($activity['created_at'])) ?></small>
                                    </div>
                                    <small class="text-muted">
                                        <span class="badge bg-secondary"><?= e($activity['action']) ?></span>
                                        <?= e(substr($activity['description'] ?? '', 0, 40)) ?><?= strlen($activity['description'] ?? '') > 40 ? '...' : '' ?>
                                    </small>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="list-group-item text-center text-muted py-4">
                                <i class="fa fa-history fa-2x mb-2 d-block"></i>
                                Belum ada aktivitas
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Quick Actions & System Info -->
    <div class="row mt-4">
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-bolt"></i> Aksi Cepat</h5>
                    <div class="row">
                        <div class="col-6 mb-2">
                            <a href="<?= base_url('admin/dosenAdd') ?>" class="btn btn-outline-primary w-100">
                                <i class="fa fa-plus"></i> Tambah Dosen
                            </a>
                        </div>
                        <div class="col-6 mb-2">
                            <a href="<?= base_url('admin/mahasiswaAdd') ?>" class="btn btn-outline-success w-100">
                                <i class="fa fa-plus"></i> Tambah Mahasiswa
                            </a>
                        </div>
                        <div class="col-6 mb-2">
                            <a href="<?= base_url('admin/reports') ?>" class="btn btn-outline-info w-100">
                                <i class="fa fa-file-text"></i> Laporan
                            </a>
                        </div>
                        <div class="col-6 mb-2">
                            <a href="<?= base_url('admin/settings') ?>" class="btn btn-outline-secondary w-100">
                                <i class="fa fa-cog"></i> Pengaturan
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-info-circle"></i> Informasi Sistem</h5>
                    <div class="row">
                        <div class="col-6">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2">
                                    <i class="fa fa-check-circle text-success"></i>
                                    Versi: <strong><?= APP_VERSION ?></strong>
                                </li>
                                <li class="mb-2">
                                    <i class="fa fa-server text-primary"></i>
                                    PHP: <strong><?= phpversion() ?></strong>
                                </li>
                            </ul>
                        </div>
                        <div class="col-6">
                            <ul class="list-unstyled mb-0">
                                <li class="mb-2">
                                    <i class="fa fa-calendar text-warning"></i>
                                    <?= date('d M Y') ?>
                                </li>
                                <li class="mb-2">
                                    <i class="fa fa-clock-o text-info"></i>
                                    <?= date('H:i') ?> WIB
                                </li>
                            </ul>
                        </div>
                    </div>
                    
                    <?php if (!empty($monthlyStats)): ?>
                        <hr class="my-2">
                        <h6 class="mb-2"><i class="fa fa-bar-chart"></i> Tren 6 Bulan Terakhir</h6>
                        <div class="d-flex justify-content-between small">
                            <?php foreach ($monthlyStats as $m): ?>
                                <div class="text-center">
                                    <div class="text-primary fw-bold"><?= $m['total'] ?></div>
                                    <small class="text-muted"><?= date('M', strtotime($m['month'] . '-01')) ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>