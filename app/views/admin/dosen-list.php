<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-user-md"></i> Kelola Dosen</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Kelola Dosen</li>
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
        <div class="alert <?= $alertClass ?> alert-dismissible fade show" role="alert">
            <i class="fa fa-<?= $flash['type'] === MSG_SUCCESS ? 'check-circle' : 'exclamation-circle' ?>"></i>
            <?= $flash['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Action Bar -->
    <div class="card mb-4">
        <div class="card-body d-flex justify-content-between align-items-center">
            <div>
                <a href="<?= base_url('admin/dosenAdd') ?>" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Tambah Dosen
                </a>
            </div>
            <div>
                <?php if ($showAll): ?>
                    <a href="<?= base_url('admin/dosen') ?>" class="btn btn-outline-secondary">
                        <i class="fa fa-eye"></i> Tampilkan Aktif Saja
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('admin/dosen?show=all') ?>" class="btn btn-outline-secondary">
                        <i class="fa fa-eye"></i> Tampilkan Semua
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Dosen Table -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fa fa-list"></i> Daftar Dosen</h5>
        </div>
        <div class="card-body">
            <?php if (empty($dosenList)): ?>
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> Belum ada data dosen.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="dosenTable">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>NIDN</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Prodi</th>
                                <th>No. Telepon</th>
                                <th>Auto Approve</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($dosenList as $index => $dosen): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><code><?= e($dosen['nidn']) ?></code></td>
                                    <td>
                                        <strong><?= e($dosen['full_name']) ?></strong>
                                        <br><small class="text-muted">@<?= e($dosen['username']) ?></small>
                                    </td>
                                    <td><?= e($dosen['email']) ?></td>
                                    <td><?= e($dosen['prodi']) ?></td>
                                    <td><?= e($dosen['phone'] ?: '-') ?></td>
                                    <td>
                                        <?php if ($dosen['auto_approve']): ?>
                                            <span class="badge bg-success">Ya</span>
                                        <?php else: ?>
                                            <span class="badge bg-warning">Manual</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($dosen['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= base_url('admin/dosenEdit/' . $dosen['id']) ?>" 
                                               class="btn btn-warning" title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/dosenToggle/' . $dosen['id']) ?>" 
                                               class="btn btn-<?= $dosen['is_active'] ? 'danger' : 'success' ?>"
                                               onclick="return confirm('<?= $dosen['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> akun dosen ini?')"
                                               title="<?= $dosen['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="fa fa-<?= $dosen['is_active'] ? 'ban' : 'check' ?>"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
