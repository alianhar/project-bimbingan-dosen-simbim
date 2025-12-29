<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<?php
$isEdit = isset($dosen);
$pageTitle = $isEdit ? 'Edit Dosen' : 'Tambah Dosen';
?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i> <?= $pageTitle ?></h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dosen') ?>">Kelola Dosen</a></li>
                <li class="breadcrumb-item active"><?= $pageTitle ?></li>
            </ol>
        </nav>
    </div>
    
    <!-- Flash Messages -->
    <?php
    $flash = Session::getFlash();
    if ($flash):
        $alertClass = 'alert-' . ($flash['type'] === MSG_SUCCESS ? 'success' : 
                                 ($flash['type'] === MSG_ERROR ? 'danger' : 'warning'));
    ?>
        <div class="alert <?= $alertClass ?> alert-dismissible fade show" role="alert">
            <i class="fa fa-exclamation-circle"></i>
            <?= e($flash['message']) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    <?php endif; ?>
    
    <!-- Form Card -->
    <div class="card">
        <div class="card-header">
            <h5><i class="fa fa-user-md"></i> <?= $pageTitle ?></h5>
        </div>
        <div class="card-body">
            <form action="<?= base_url('admin/dosenSave') ?>" method="POST" id="dosenForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $dosen['id'] ?>">
                <?php endif; ?>
                
                <div class="row">
                    <!-- Account Information -->
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3"><i class="fa fa-key"></i> Informasi Akun</h6>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?= e($dosen['username'] ?? '') ?>" required>
                            <small class="text-muted">Username untuk login</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= e($dosen['email'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="password" class="form-label">
                                Password <?= $isEdit ? '' : '<span class="text-danger">*</span>' ?>
                            </label>
                            <input type="password" class="form-control" id="password" name="password" 
                                   <?= $isEdit ? '' : 'required' ?> minlength="6">
                            <?php if ($isEdit): ?>
                                <small class="text-muted">Kosongkan jika tidak ingin mengubah password</small>
                            <?php else: ?>
                                <small class="text-muted">Minimal 6 karakter</small>
                            <?php endif; ?>
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="is_active" name="is_active" 
                                       <?= ($isEdit && !$dosen['is_active']) ? '' : 'checked' ?>>
                                <label class="form-check-label" for="is_active">
                                    Akun Aktif
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Dosen Information -->
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3"><i class="fa fa-user"></i> Informasi Dosen</h6>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?= e($dosen['full_name'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nidn" class="form-label">NIDN <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nidn" name="nidn" 
                                   value="<?= e($dosen['nidn'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="prodi" class="form-label">Program Studi <span class="text-danger">*</span></label>
                            <select class="form-select" id="prodi" name="prodi" required>
                                <option value="">-- Pilih Program Studi --</option>
                                <?php foreach ($prodiList as $prodi): ?>
                                    <option value="<?= e($prodi) ?>" 
                                            <?= (isset($dosen['prodi']) && $dosen['prodi'] === $prodi) ? 'selected' : '' ?>>
                                        <?= e($prodi) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   value="<?= e($dosen['phone'] ?? '') ?>">
                        </div>
                        
                        <div class="mb-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="auto_approve" name="auto_approve" 
                                       <?= ($isEdit && !$dosen['auto_approve']) ? '' : 'checked' ?>>
                                <label class="form-check-label" for="auto_approve">
                                    Auto Approve Booking
                                </label>
                            </div>
                            <small class="text-muted">Jika dicentang, booking mahasiswa otomatis dikonfirmasi</small>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-between">
                    <a href="<?= base_url('admin/dosen') ?>" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Dosen' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
