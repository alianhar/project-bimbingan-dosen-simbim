<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-cog"></i> Pengaturan Sistem</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Pengaturan</li>
            </ol>
        </nav>
    </div>

    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>

    <div class="row">
        <!-- Application Settings -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-desktop"></i> Pengaturan Aplikasi
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td width="40%"><strong>Nama Aplikasi</strong></td>
                            <td><?= e($settings['app_name']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Versi</strong></td>
                            <td><span class="badge bg-success"><?= e($settings['app_version']) ?></span></td>
                        </tr>
                        <tr>
                            <td><strong>Max Upload</strong></td>
                            <td><?= $settings['max_file_size'] ?> MB</td>
                        </tr>
                        <tr>
                            <td><strong>Ekstensi File</strong></td>
                            <td><small><?= e($settings['allowed_extensions']) ?></small></td>
                        </tr>
                        <tr>
                            <td><strong>Durasi Slot Default</strong></td>
                            <td><?= $settings['default_slot_duration'] ?> menit</td>
                        </tr>
                        <tr>
                            <td><strong>Max Kuota Default</strong></td>
                            <td><?= $settings['default_max_quota'] ?> mahasiswa/slot</td>
                        </tr>
                        <tr>
                            <td><strong>Items per Page</strong></td>
                            <td><?= $settings['items_per_page'] ?></td>
                        </tr>
                    </table>
                    
                    <div class="alert alert-info small mt-3 mb-0">
                        <i class="fa fa-info-circle"></i> 
                        Pengaturan ini dikonfigurasi melalui file <code>config/config.php</code>
                    </div>
                </div>
            </div>
        </div>

        <!-- System Info -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-info text-white">
                    <i class="fa fa-server"></i> Informasi Server
                </div>
                <div class="card-body">
                    <table class="table table-sm table-borderless">
                        <tr>
                            <td width="40%"><strong>PHP Version</strong></td>
                            <td>
                                <span class="badge bg-<?= version_compare($systemStats['php_version'], '8.0', '>=') ? 'success' : 'warning' ?>">
                                    <?= e($systemStats['php_version']) ?>
                                </span>
                            </td>
                        </tr>
                        <tr>
                            <td><strong>Server</strong></td>
                            <td><small><?= e($systemStats['server_software']) ?></small></td>
                        </tr>
                        <tr>
                            <td><strong>Upload Max Filesize</strong></td>
                            <td><?= e($systemStats['upload_max_filesize']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Post Max Size</strong></td>
                            <td><?= e($systemStats['post_max_size']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Memory Limit</strong></td>
                            <td><?= e($systemStats['memory_limit']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Max Execution Time</strong></td>
                            <td><?= e($systemStats['max_execution_time']) ?> seconds</td>
                        </tr>
                        <tr>
                            <td><strong>Disk Free Space</strong></td>
                            <td><?= e($systemStats['disk_free_space']) ?></td>
                        </tr>
                        <tr>
                            <td><strong>Uploads Folder Size</strong></td>
                            <td><?= e($systemStats['uploads_folder_size']) ?></td>
                        </tr>
                    </table>
                </div>
            </div>
        </div>

        <!-- Program Studi Stats -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-success text-white">
                    <i class="fa fa-building"></i> Statistik Program Studi
                </div>
                <div class="card-body">
                    <table class="table table-sm">
                        <thead>
                            <tr>
                                <th>Program Studi</th>
                                <th class="text-end">Mahasiswa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($prodiStats)): ?>
                                <?php foreach ($prodiStats as $prodi): ?>
                                    <tr>
                                        <td><?= e($prodi['prodi']) ?></td>
                                        <td class="text-end">
                                            <span class="badge bg-primary"><?= $prodi['count'] ?></span>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="2" class="text-center text-muted">Tidak ada data</td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Maintenance -->
        <div class="col-md-6 mb-4">
            <div class="card h-100">
                <div class="card-header bg-warning text-dark">
                    <i class="fa fa-wrench"></i> Pemeliharaan
                </div>
                <div class="card-body">
                    <!-- Clean Activity Logs -->
                    <div class="mb-4">
                        <h6><i class="fa fa-trash"></i> Bersihkan Log Aktivitas</h6>
                        <p class="small text-muted">Hapus log aktivitas yang lebih lama dari periode tertentu.</p>
                        <form method="POST" action="<?= base_url('admin/cleanLogs') ?>" class="row g-2">
                            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                            <div class="col-auto">
                                <select name="days" class="form-select form-select-sm">
                                    <option value="30">30 hari</option>
                                    <option value="60">60 hari</option>
                                    <option value="90" selected>90 hari</option>
                                    <option value="180">180 hari</option>
                                    <option value="365">1 tahun</option>
                                </select>
                            </div>
                            <div class="col-auto">
                                <button type="submit" class="btn btn-sm btn-danger" 
                                        onclick="return confirm('Yakin ingin menghapus log lama?')">
                                    <i class="fa fa-trash"></i> Bersihkan
                                </button>
                            </div>
                        </form>
                    </div>

                    <hr>

                    <!-- Quick Links -->
                    <h6><i class="fa fa-link"></i> Akses Cepat</h6>
                    <div class="d-grid gap-2">
                        <a href="<?= base_url('admin/activityLog') ?>" class="btn btn-outline-primary btn-sm">
                            <i class="fa fa-history"></i> Lihat Activity Log
                        </a>
                        <a href="<?= base_url('admin/reports') ?>" class="btn btn-outline-info btn-sm">
                            <i class="fa fa-file-text"></i> Generate Laporan
                        </a>
                        <a href="<?= base_url('admin/users') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fa fa-users"></i> Kelola Pengguna
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- System Date/Time -->
    <div class="card">
        <div class="card-body text-center">
            <small class="text-muted">
                <i class="fa fa-clock-o"></i> Waktu Server: <strong><?= date('d F Y H:i:s') ?></strong>
                &nbsp;|&nbsp;
                <i class="fa fa-globe"></i> Timezone: <strong><?= date_default_timezone_get() ?></strong>
            </small>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
