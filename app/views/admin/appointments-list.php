<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-calendar-check-o"></i> Monitoring Bimbingan</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Monitoring Bimbingan</li>
            </ol>
        </nav>
    </div>

    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>

    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-primary text-white h-100">
                <div class="card-body text-center">
                    <h2 class="mb-0"><?= number_format($stats['total']) ?></h2>
                    <p class="mb-0">Total Bimbingan</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-warning text-dark h-100">
                <div class="card-body text-center">
                    <h2 class="mb-0"><?= number_format($stats['pending']) ?></h2>
                    <p class="mb-0">Pending</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-success text-white h-100">
                <div class="card-body text-center">
                    <h2 class="mb-0"><?= number_format($stats['completed']) ?></h2>
                    <p class="mb-0">Selesai</p>
                </div>
            </div>
        </div>
        <div class="col-lg-3 col-md-6 mb-3">
            <div class="card bg-info text-white h-100">
                <div class="card-body text-center">
                    <h2 class="mb-0"><?= number_format($stats['logbook_approved']) ?></h2>
                    <p class="mb-0">Logbook Approved</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fa fa-filter"></i> Filter
        </div>
        <div class="card-body">
            <form method="GET" action="<?= base_url('admin/appointments') ?>" class="row g-3">
                <div class="col-md-2">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="">Semua Status</option>
                        <option value="pending" <?= $filters['status'] === 'pending' ? 'selected' : '' ?>>Pending</option>
                        <option value="confirmed" <?= $filters['status'] === 'confirmed' ? 'selected' : '' ?>>Confirmed</option>
                        <option value="completed" <?= $filters['status'] === 'completed' ? 'selected' : '' ?>>Completed</option>
                        <option value="cancelled" <?= $filters['status'] === 'cancelled' ? 'selected' : '' ?>>Cancelled</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Dosen</label>
                    <select name="dosen_id" class="form-select">
                        <option value="">Semua Dosen</option>
                        <?php foreach ($dosenList as $dosen): ?>
                            <option value="<?= $dosen['id'] ?>" 
                                    <?= $filters['dosen_id'] == $dosen['id'] ? 'selected' : '' ?>>
                                <?= e($dosen['full_name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Prodi</label>
                    <select name="prodi" class="form-select">
                        <option value="">Semua Prodi</option>
                        <?php foreach ($prodiList as $p): ?>
                            <option value="<?= e($p) ?>" <?= $filters['prodi'] === $p ? 'selected' : '' ?>>
                                <?= e($p) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label">Dari Tanggal</label>
                    <input type="date" name="date_from" class="form-control" 
                           value="<?= e($filters['date_from']) ?>">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Sampai Tanggal</label>
                    <input type="date" name="date_to" class="form-control" 
                           value="<?= e($filters['date_to']) ?>">
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">
                        <i class="fa fa-search"></i> Filter
                    </button>
                    <a href="<?= base_url('admin/appointments') ?>" class="btn btn-secondary">
                        <i class="fa fa-refresh"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Appointments Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fa fa-list"></i> Daftar Bimbingan (<?= number_format($pagination['total_records']) ?> record)</span>
            <a href="<?= base_url('admin/reports') ?>" class="btn btn-sm btn-info">
                <i class="fa fa-file-text"></i> Generate Laporan
            </a>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th width="110">Tanggal</th>
                            <th width="90">Waktu</th>
                            <th>Mahasiswa</th>
                            <th>Dosen</th>
                            <th>Topik</th>
                            <th width="100">Status</th>
                            <th width="100">Logbook</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($appointments)): ?>
                            <?php foreach ($appointments as $apt): ?>
                                <tr>
                                    <td>
                                        <?= date('d M Y', strtotime($apt['appointment_date'])) ?>
                                    </td>
                                    <td>
                                        <small>
                                            <?= date('H:i', strtotime($apt['start_time'])) ?> -
                                            <?= date('H:i', strtotime($apt['end_time'])) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= e($apt['mahasiswa_name']) ?></strong><br>
                                        <small class="text-muted">
                                            <?= e($apt['nim']) ?> - <?= e($apt['mahasiswa_prodi']) ?>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= e($apt['dosen_name']) ?></strong><br>
                                        <small class="text-muted"><?= e($apt['nidn']) ?></small>
                                    </td>
                                    <td>
                                        <?= e(substr($apt['topic'], 0, 40)) ?>
                                        <?= strlen($apt['topic']) > 40 ? '...' : '' ?>
                                    </td>
                                    <td>
                                        <?php
                                        $statusColors = [
                                            'pending' => 'warning',
                                            'confirmed' => 'primary',
                                            'completed' => 'success',
                                            'cancelled' => 'danger'
                                        ];
                                        ?>
                                        <span class="badge bg-<?= $statusColors[$apt['status']] ?? 'secondary' ?>">
                                            <?= ucfirst($apt['status']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($apt['status'] === 'completed'): ?>
                                            <?php if ($apt['logbook_approved']): ?>
                                                <span class="badge bg-success">
                                                    <i class="fa fa-check"></i> Approved
                                                </span>
                                            <?php elseif ($apt['logbook_notes']): ?>
                                                <span class="badge bg-info">
                                                    <i class="fa fa-clock-o"></i> Pending
                                                </span>
                                            <?php else: ?>
                                                <span class="badge bg-secondary">
                                                    <i class="fa fa-minus"></i> Belum Diisi
                                                </span>
                                            <?php endif; ?>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="text-center text-muted py-4">
                                    <i class="fa fa-inbox fa-3x mb-3 d-block"></i>
                                    Tidak ada data bimbingan
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <!-- Pagination -->
            <?php if ($pagination['total_pages'] > 1): ?>
                <nav class="mt-4">
                    <ul class="pagination justify-content-center">
                        <?php
                        $baseUrl = base_url('admin/appointments') . '?' . http_build_query(array_filter($filters));
                        ?>
                        
                        <li class="page-item <?= $pagination['current_page'] <= 1 ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $baseUrl ?>&page=<?= $pagination['current_page'] - 1 ?>">
                                <i class="fa fa-chevron-left"></i>
                            </a>
                        </li>
                        
                        <?php for ($i = max(1, $pagination['current_page'] - 2); $i <= min($pagination['total_pages'], $pagination['current_page'] + 2); $i++): ?>
                            <li class="page-item <?= $i === $pagination['current_page'] ? 'active' : '' ?>">
                                <a class="page-link" href="<?= $baseUrl ?>&page=<?= $i ?>"><?= $i ?></a>
                            </li>
                        <?php endfor; ?>
                        
                        <li class="page-item <?= $pagination['current_page'] >= $pagination['total_pages'] ? 'disabled' : '' ?>">
                            <a class="page-link" href="<?= $baseUrl ?>&page=<?= $pagination['current_page'] + 1 ?>">
                                <i class="fa fa-chevron-right"></i>
                            </a>
                        </li>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
    </div>

    <!-- Additional Stats -->
    <div class="row mt-4">
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fa fa-pie-chart"></i> Statistik Status
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-3">
                            <h4 class="text-warning"><?= $stats['pending'] ?></h4>
                            <small>Pending</small>
                        </div>
                        <div class="col-3">
                            <h4 class="text-primary"><?= $stats['confirmed'] ?></h4>
                            <small>Confirmed</small>
                        </div>
                        <div class="col-3">
                            <h4 class="text-success"><?= $stats['completed'] ?></h4>
                            <small>Completed</small>
                        </div>
                        <div class="col-3">
                            <h4 class="text-danger"><?= $stats['cancelled'] ?></h4>
                            <small>Cancelled</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-6">
            <div class="card">
                <div class="card-header">
                    <i class="fa fa-book"></i> Statistik Logbook
                </div>
                <div class="card-body">
                    <div class="row text-center">
                        <div class="col-4">
                            <h4 class="text-success"><?= $stats['logbook_approved'] ?></h4>
                            <small>Approved</small>
                        </div>
                        <div class="col-4">
                            <h4 class="text-warning"><?= $stats['pending_logbook'] ?></h4>
                            <small>Belum Diisi</small>
                        </div>
                        <div class="col-4">
                            <h4 class="text-info"><?= $stats['this_month'] ?></h4>
                            <small>Bulan Ini</small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
