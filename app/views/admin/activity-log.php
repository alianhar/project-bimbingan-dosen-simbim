<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-history"></i> Activity Log</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Activity Log</li>
            </ol>
        </nav>
    </div>

    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>

    <!-- Filters -->
    <div class="card mb-4">
        <div class="card-header">
            <i class="fa fa-filter"></i> Filter
        </div>
        <div class="card-body">
            <form method="GET" action="<?= base_url('admin/activityLog') ?>" class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Aksi</label>
                    <select name="action" class="form-select">
                        <option value="">Semua Aksi</option>
                        <?php foreach ($actionTypes as $action): ?>
                            <option value="<?= e($action['action']) ?>" 
                                    <?= $filters['action'] === $action['action'] ? 'selected' : '' ?>>
                                <?= e($action['action']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">User</label>
                    <select name="user_id" class="form-select">
                        <option value="">Semua User</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= $u['id'] ?>" 
                                    <?= $filters['user_id'] == $u['id'] ? 'selected' : '' ?>>
                                <?= e($u['full_name']) ?> (<?= $u['role'] ?>)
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
                    <a href="<?= base_url('admin/activityLog') ?>" class="btn btn-secondary">
                        <i class="fa fa-refresh"></i>
                    </a>
                </div>
            </form>
        </div>
    </div>

    <!-- Activity Log Table -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fa fa-list"></i> Log Aktivitas (<?= number_format($pagination['total_records'] ?? 0) ?> record)</span>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover table-striped">
                    <thead class="table-dark">
                        <tr>
                            <th width="160">Waktu</th>
                            <th width="150">User</th>
                            <th width="140">Aksi</th>
                            <th>Deskripsi</th>
                            <th width="120">IP Address</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (!empty($logs)): ?>
                            <?php foreach ($logs as $log): ?>
                                <tr>
                                    <td>
                                        <small>
                                            <?= date('d M Y', strtotime($log['created_at'])) ?><br>
                                            <strong><?= date('H:i:s', strtotime($log['created_at'])) ?></strong>
                                        </small>
                                    </td>
                                    <td>
                                        <strong><?= e($log['full_name']) ?></strong><br>
                                        <span class="badge bg-<?= $log['role'] === 'admin' ? 'danger' : ($log['role'] === 'dosen' ? 'primary' : 'success') ?>">
                                            <?= ucfirst($log['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="badge bg-secondary"><?= e($log['action']) ?></span>
                                    </td>
                                    <td><?= e($log['description']) ?></td>
                                    <td>
                                        <small class="text-muted"><?= e($log['ip_address']) ?></small>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">
                                    <i class="fa fa-inbox fa-3x mb-3 d-block"></i>
                                    Tidak ada data aktivitas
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
                        $baseUrl = base_url('admin/activityLog') . '?' . http_build_query(array_filter($filters));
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
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
