<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<?php
$isEdit = isset($mahasiswa);
$pageTitle = $isEdit ? 'Edit Mahasiswa' : 'Tambah Mahasiswa';
?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-<?= $isEdit ? 'edit' : 'plus' ?>"></i> <?= $pageTitle ?></h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('admin/mahasiswa') ?>">Kelola Mahasiswa</a></li>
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
            <h5><i class="fa fa-graduation-cap"></i> <?= $pageTitle ?></h5>
        </div>
        <div class="card-body">
            <form action="<?= base_url('admin/mahasiswaSave') ?>" method="POST" id="mahasiswaForm">
                <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
                <?php if ($isEdit): ?>
                    <input type="hidden" name="id" value="<?= $mahasiswa['id'] ?>">
                <?php endif; ?>
                
                <div class="row">
                    <!-- Account Information -->
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3"><i class="fa fa-key"></i> Informasi Akun</h6>
                        
                        <div class="mb-3">
                            <label for="username" class="form-label">Username <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="username" name="username" 
                                   value="<?= e($mahasiswa['username'] ?? '') ?>" required>
                            <small class="text-muted">Username untuk login</small>
                        </div>
                        
                        <div class="mb-3">
                            <label for="email" class="form-label">Email <span class="text-danger">*</span></label>
                            <input type="email" class="form-control" id="email" name="email" 
                                   value="<?= e($mahasiswa['email'] ?? '') ?>" required>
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
                                       <?= ($isEdit && !$mahasiswa['is_active']) ? '' : 'checked' ?>>
                                <label class="form-check-label" for="is_active">
                                    Akun Aktif
                                </label>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Mahasiswa Information -->
                    <div class="col-md-6">
                        <h6 class="text-primary mb-3"><i class="fa fa-user"></i> Informasi Mahasiswa</h6>
                        
                        <div class="mb-3">
                            <label for="full_name" class="form-label">Nama Lengkap <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="full_name" name="full_name" 
                                   value="<?= e($mahasiswa['full_name'] ?? '') ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="nim" class="form-label">NIM <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="nim" name="nim" 
                                   value="<?= e($mahasiswa['nim'] ?? '') ?>" required>
                        </div>
                        
                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="prodi" class="form-label">Program Studi <span class="text-danger">*</span></label>
                                    <select class="form-select" id="prodi" name="prodi" required>
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($prodiList as $prodi): ?>
                                            <option value="<?= e($prodi) ?>" 
                                                    <?= (isset($mahasiswa['prodi']) && $mahasiswa['prodi'] === $prodi) ? 'selected' : '' ?>>
                                                <?= e($prodi) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="angkatan" class="form-label">Angkatan <span class="text-danger">*</span></label>
                                    <select class="form-select" id="angkatan" name="angkatan" required>
                                        <option value="">-- Pilih --</option>
                                        <?php foreach ($angkatanList as $year): ?>
                                            <option value="<?= $year ?>" 
                                                    <?= (isset($mahasiswa['angkatan']) && $mahasiswa['angkatan'] == $year) ? 'selected' : '' ?>>
                                                <?= $year ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="phone" class="form-label">No. Telepon</label>
                            <input type="text" class="form-control" id="phone" name="phone" 
                                   value="<?= e($mahasiswa['phone'] ?? '') ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Dosen Pembimbing Section -->
                <hr>
                <h6 class="text-primary mb-3"><i class="fa fa-users"></i> Dosen Pembimbing</h6>
                
                <div class="row">
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="dosen_pembimbing_1" class="form-label">
                                Dosen Pembimbing 1 <span class="text-danger">*</span>
                            </label>
                            <select class="form-select" id="dosen_pembimbing_1" name="dosen_pembimbing_1" required>
                                <option value="">-- Pilih Dosen Pembimbing --</option>
                                <?php foreach ($dosenList as $dosen): ?>
                                    <option value="<?= $dosen['id'] ?>" 
                                            <?= (isset($mahasiswa['dosen_pembimbing_1']) && $mahasiswa['dosen_pembimbing_1'] == $dosen['id']) ? 'selected' : '' ?>>
                                        <?= e($dosen['full_name']) ?> (<?= e($dosen['nidn']) ?>) - <?= e($dosen['prodi']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Pembimbing utama (wajib)</small>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="mb-3">
                            <label for="dosen_pembimbing_2" class="form-label">
                                Dosen Pembimbing 2
                            </label>
                            <select class="form-select" id="dosen_pembimbing_2" name="dosen_pembimbing_2">
                                <option value="">-- Tidak Ada / Pilih Dosen --</option>
                                <?php foreach ($dosenList as $dosen): ?>
                                    <option value="<?= $dosen['id'] ?>" 
                                            <?= (isset($mahasiswa['dosen_pembimbing_2']) && $mahasiswa['dosen_pembimbing_2'] == $dosen['id']) ? 'selected' : '' ?>>
                                        <?= e($dosen['full_name']) ?> (<?= e($dosen['nidn']) ?>) - <?= e($dosen['prodi']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="text-muted">Pembimbing kedua (opsional)</small>
                        </div>
                    </div>
                </div>
                
                <hr>
                
                <div class="d-flex justify-content-between">
                    <a href="<?= base_url('admin/mahasiswa') ?>" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary">
                        <i class="fa fa-save"></i> <?= $isEdit ? 'Simpan Perubahan' : 'Tambah Mahasiswa' ?>
                    </button>
                </div>
            </form>
        </div>
    </div>
</main>

<script>
// Validate that dosen pembimbing 1 and 2 are not the same
document.getElementById('mahasiswaForm').addEventListener('submit', function(e) {
    var dp1 = document.getElementById('dosen_pembimbing_1').value;
    var dp2 = document.getElementById('dosen_pembimbing_2').value;
    
    if (dp2 && dp1 === dp2) {
        e.preventDefault();
        alert('Dosen Pembimbing 1 dan 2 tidak boleh sama!');
    }
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
