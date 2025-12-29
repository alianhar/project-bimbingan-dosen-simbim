<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-graduation-cap"></i> Kelola Mahasiswa</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Kelola Mahasiswa</li>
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
                <a href="<?= base_url('admin/mahasiswaAdd') ?>" class="btn btn-primary">
                    <i class="fa fa-plus"></i> Tambah Mahasiswa
                </a>
            </div>
            <div>
                <?php if ($showAll): ?>
                    <a href="<?= base_url('admin/mahasiswa') ?>" class="btn btn-outline-secondary">
                        <i class="fa fa-eye"></i> Tampilkan Aktif Saja
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('admin/mahasiswa?show=all') ?>" class="btn btn-outline-secondary">
                        <i class="fa fa-eye"></i> Tampilkan Semua
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <!-- Mahasiswa Table -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fa fa-list"></i> Daftar Mahasiswa</h5>
        </div>
        <div class="card-body">
            <?php if (empty($mahasiswaList)): ?>
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> Belum ada data mahasiswa.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="mahasiswaTable">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>NIM</th>
                                <th>Nama Lengkap</th>
                                <th>Prodi</th>
                                <th>Angkatan</th>
                                <th>Dosen Pembimbing 1</th>
                                <th>Dosen Pembimbing 2</th>
                                <th>Status</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($mahasiswaList as $index => $mhs): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><code><?= e($mhs['nim']) ?></code></td>
                                    <td>
                                        <strong><?= e($mhs['full_name']) ?></strong>
                                        <br><small class="text-muted"><?= e($mhs['email']) ?></small>
                                    </td>
                                    <td><?= e($mhs['prodi']) ?></td>
                                    <td><?= e($mhs['angkatan']) ?></td>
                                    <td>
                                        <span class="badge bg-primary"><?= e($mhs['dosen1_name']) ?></span>
                                        <br><small class="text-muted"><?= e($mhs['dosen1_nidn']) ?></small>
                                    </td>
                                    <td>
                                        <?php if ($mhs['dosen2_name']): ?>
                                            <span class="badge bg-info"><?= e($mhs['dosen2_name']) ?></span>
                                            <br><small class="text-muted"><?= e($mhs['dosen2_nidn']) ?></small>
                                        <?php else: ?>
                                            <span class="text-muted">-</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <?php if ($mhs['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= base_url('admin/mahasiswaEdit/' . $mhs['id']) ?>" 
                                               class="btn btn-warning" title="Edit">
                                                <i class="fa fa-edit"></i>
                                            </a>
                                            <a href="<?= base_url('admin/mahasiswaToggle/' . $mhs['id']) ?>" 
                                               class="btn btn-<?= $mhs['is_active'] ? 'danger' : 'success' ?>"
                                               onclick="return confirm('<?= $mhs['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> akun mahasiswa ini?')"
                                               title="<?= $mhs['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                <i class="fa fa-<?= $mhs['is_active'] ? 'ban' : 'check' ?>"></i>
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
