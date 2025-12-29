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
                        <i class="fa fa-calendar"></i>
                    </div>
                    <h3><?= count($recentAppointments) ?></h3>
                    <p>Bimbingan Terbaru</p>
                    <a href="<?= base_url('admin/appointments') ?>" class="small">
                        Lihat Semua <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Recent Appointments Table -->
    <div class="row">
        <div class="col-12">
            <div class="card table-card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0"><i class="fa fa-calendar"></i> Bimbingan Terbaru</h5>
                    <a href="<?= base_url('admin/appointments') ?>" class="btn btn-sm btn-light">
                        Lihat Semua <i class="fa fa-arrow-right"></i>
                    </a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead>
                                <tr>
                                    <th>Tanggal</th>
                                    <th>Waktu</th>
                                    <th>Mahasiswa</th>
                                    <th>Dosen</th>
                                    <th>Topik</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (!empty($recentAppointments)): ?>
                                    <?php foreach ($recentAppointments as $appointment): ?>
                                        <tr>
                                            <td><?= format_date($appointment['appointment_date'], 'd M Y') ?></td>
                                            <td><?= format_time($appointment['start_time']) ?> - <?= format_time($appointment['end_time']) ?></td>
                                            <td>
                                                <strong><?= e($appointment['mahasiswa_name']) ?></strong><br>
                                                <small class="text-muted"><?= e($appointment['nim']) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= e($appointment['dosen_name']) ?></strong><br>
                                                <small class="text-muted"><?= e($appointment['nidn']) ?></small>
                                            </td>
                                            <td><?= e(substr($appointment['topic'], 0, 50)) ?><?= strlen($appointment['topic']) > 50 ? '...' : '' ?></td>
                                            <td>
                                                <span class="badge bg-<?= get_status_color($appointment['status']) ?> badge-status">
                                                    <?= ucfirst($appointment['status']) ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">
                                            <i class="fa fa-inbox fa-3x mb-3 d-block"></i>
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
    </div>
    
    <!-- Quick Actions -->
    <div class="row mt-4">
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-bolt"></i> Aksi Cepat</h5>
                    <div class="d-grid gap-2">
                        <a href="<?= base_url('admin/dosen/create') ?>" class="btn btn-outline-primary">
                            <i class="fa fa-plus"></i> Tambah Dosen Baru
                        </a>
                        <a href="<?= base_url('admin/mahasiswa/create') ?>" class="btn btn-outline-success">
                            <i class="fa fa-plus"></i> Tambah Mahasiswa Baru
                        </a>
                        <a href="<?= base_url('admin/reports') ?>" class="btn btn-outline-info">
                            <i class="fa fa-file-text"></i> Generate Laporan
                        </a>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-md-6 mb-3">
            <div class="card">
                <div class="card-body">
                    <h5 class="card-title"><i class="fa fa-info-circle"></i> Informasi Sistem</h5>
                    <ul class="list-unstyled mb-0">
                        <li class="mb-2">
                            <i class="fa fa-check-circle text-success"></i>
                            Versi Aplikasi: <strong><?= APP_VERSION ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="fa fa-server text-primary"></i>
                            PHP Version: <strong><?= phpversion() ?></strong>
                        </li>
                        <li class="mb-2">
                            <i class="fa fa-database text-info"></i>
                            Database: <strong>MySQL</strong>
                        </li>
                        <li>
                            <i class="fa fa-calendar text-warning"></i>
                            Tanggal: <strong><?= date('d F Y') ?></strong>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>