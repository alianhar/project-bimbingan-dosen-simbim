<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-users"></i> Kelola Pengguna</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Kelola Pengguna</li>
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
    
    <!-- Filter Bar -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-6">
                    <div class="btn-group" role="group">
                        <a href="<?= base_url('admin/users') ?>" 
                           class="btn btn-<?= !$filterRole ? 'primary' : 'outline-primary' ?>">
                            Semua
                        </a>
                        <a href="<?= base_url('admin/users?role=admin') ?>" 
                           class="btn btn-<?= $filterRole === 'admin' ? 'primary' : 'outline-primary' ?>">
                            Admin
                        </a>
                        <a href="<?= base_url('admin/users?role=dosen') ?>" 
                           class="btn btn-<?= $filterRole === 'dosen' ? 'primary' : 'outline-primary' ?>">
                            Dosen
                        </a>
                        <a href="<?= base_url('admin/users?role=mahasiswa') ?>" 
                           class="btn btn-<?= $filterRole === 'mahasiswa' ? 'primary' : 'outline-primary' ?>">
                            Mahasiswa
                        </a>
                    </div>
                </div>
                <div class="col-md-6 text-end">
                    <?php if ($showAll): ?>
                        <a href="<?= base_url('admin/users' . ($filterRole ? "?role=$filterRole" : '')) ?>" 
                           class="btn btn-outline-secondary">
                            <i class="fa fa-eye"></i> Tampilkan Aktif Saja
                        </a>
                    <?php else: ?>
                        <a href="<?= base_url('admin/users?show=all' . ($filterRole ? "&role=$filterRole" : '')) ?>" 
                           class="btn btn-outline-secondary">
                            <i class="fa fa-eye"></i> Tampilkan Semua
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Users Table -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fa fa-list"></i> Daftar Pengguna</h5>
        </div>
        <div class="card-body">
            <?php if (empty($users)): ?>
                <div class="alert alert-info">
                    <i class="fa fa-info-circle"></i> Tidak ada data pengguna.
                </div>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-striped table-hover" id="usersTable">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Username</th>
                                <th>Nama Lengkap</th>
                                <th>Email</th>
                                <th>Role</th>
                                <th>Status</th>
                                <th>Terdaftar</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($users as $index => $usr): ?>
                                <tr>
                                    <td><?= $index + 1 ?></td>
                                    <td><code><?= e($usr['username']) ?></code></td>
                                    <td><strong><?= e($usr['full_name']) ?></strong></td>
                                    <td><?= e($usr['email']) ?></td>
                                    <td>
                                        <?php
                                        $badgeClass = $usr['role'] === 'admin' ? 'bg-danger' : 
                                                     ($usr['role'] === 'dosen' ? 'bg-primary' : 'bg-success');
                                        ?>
                                        <span class="badge <?= $badgeClass ?>">
                                            <?= ucfirst($usr['role']) ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($usr['is_active']): ?>
                                            <span class="badge bg-success">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge bg-danger">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= format_date($usr['created_at'], 'd M Y') ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <!-- Reset Password -->
                                            <a href="<?= base_url('admin/userResetPassword/' . $usr['id']) ?>" 
                                               class="btn btn-info" 
                                               title="Reset Password"
                                               onclick="return confirm('Reset password untuk <?= e($usr['full_name']) ?>?')">
                                                <i class="fa fa-key"></i>
                                            </a>
                                            
                                            <!-- Toggle Active (not for self) -->
                                            <?php if ($usr['id'] != Session::getUserId()): ?>
                                                <a href="<?= base_url('admin/userToggle/' . $usr['id']) ?>" 
                                                   class="btn btn-<?= $usr['is_active'] ? 'danger' : 'success' ?>"
                                                   onclick="return confirm('<?= $usr['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?> akun ini?')"
                                                   title="<?= $usr['is_active'] ? 'Nonaktifkan' : 'Aktifkan' ?>">
                                                    <i class="fa fa-<?= $usr['is_active'] ? 'ban' : 'check' ?>"></i>
                                                </a>
                                            <?php endif; ?>
                                            
                                            <!-- Link to specific edit page -->
                                            <?php if ($usr['role'] === 'dosen'): ?>
                                                <a href="<?= base_url('admin/dosen') ?>" 
                                                   class="btn btn-secondary" title="Kelola Dosen">
                                                    <i class="fa fa-external-link"></i>
                                                </a>
                                            <?php elseif ($usr['role'] === 'mahasiswa'): ?>
                                                <a href="<?= base_url('admin/mahasiswa') ?>" 
                                                   class="btn btn-secondary" title="Kelola Mahasiswa">
                                                    <i class="fa fa-external-link"></i>
                                                </a>
                                            <?php endif; ?>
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
    
    <!-- Help Card -->
    <div class="card mt-4">
        <div class="card-header bg-info text-white">
            <h6 class="mb-0"><i class="fa fa-info-circle"></i> Informasi</h6>
        </div>
        <div class="card-body">
            <ul class="mb-0">
                <li><strong>Reset Password:</strong> Generate password baru secara acak. Password baru akan ditampilkan di notifikasi.</li>
                <li><strong>Aktifkan/Nonaktifkan:</strong> User yang dinonaktifkan tidak bisa login ke sistem.</li>
                <li>Untuk mengedit data lengkap Dosen atau Mahasiswa, gunakan menu <strong>Kelola Dosen</strong> atau <strong>Kelola Mahasiswa</strong>.</li>
                <li>Anda tidak dapat menonaktifkan akun Anda sendiri.</li>
            </ul>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
