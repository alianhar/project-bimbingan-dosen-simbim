<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-file-text"></i> Laporan</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Laporan</li>
            </ol>
        </nav>
    </div>

    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>

    <div class="row">
        <!-- Report Generator -->
        <div class="col-md-4">
            <div class="card">
                <div class="card-header bg-primary text-white">
                    <i class="fa fa-cog"></i> Generate Laporan
                </div>
                <div class="card-body">
                    <form method="GET" action="<?= base_url('admin/generateReport') ?>">
                        <div class="mb-3">
                            <label class="form-label">Jenis Laporan <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required id="reportType">
                                <option value="summary">Ringkasan Bimbingan</option>
                                <option value="dosen">Laporan per Dosen</option>
                                <option value="mahasiswa">Laporan per Mahasiswa</option>
                                <option value="logbook">Laporan Logbook</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label class="form-label">Periode <span class="text-danger">*</span></label>
                            <div class="row">
                                <div class="col-6">
                                    <input type="date" name="date_from" class="form-control" 
                                           value="<?= date('Y-m-01') ?>" required>
                                    <small class="text-muted">Dari</small>
                                </div>
                                <div class="col-6">
                                    <input type="date" name="date_to" class="form-control" 
                                           value="<?= date('Y-m-d') ?>" required>
                                    <small class="text-muted">Sampai</small>
                                </div>
                            </div>
                        </div>
                        
                        <div class="mb-3" id="dosenFilter" style="display: none;">
                            <label class="form-label">Dosen (Opsional)</label>
                            <select name="dosen_id" class="form-select">
                                <option value="">Semua Dosen</option>
                                <?php foreach ($dosenList as $dosen): ?>
                                    <option value="<?= $dosen['id'] ?>">
                                        <?= e($dosen['full_name']) ?> (<?= e($dosen['nidn']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="mb-3" id="prodiFilter">
                            <label class="form-label">Program Studi (Opsional)</label>
                            <select name="prodi" class="form-select">
                                <option value="">Semua Prodi</option>
                                <?php foreach ($prodiList as $p): ?>
                                    <option value="<?= e($p) ?>"><?= e($p) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="d-grid gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="fa fa-search"></i> Generate Laporan
                            </button>
                            <button type="submit" name="format" value="print" class="btn btn-outline-secondary">
                                <i class="fa fa-print"></i> Generate & Print
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Quick Reports -->
        <div class="col-md-8">
            <div class="card mb-4">
                <div class="card-header">
                    <i class="fa fa-bolt"></i> Laporan Cepat
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fa fa-calendar"></i> Bulan Ini</h6>
                                    <p class="small text-muted mb-2">Ringkasan bimbingan bulan ini</p>
                                    <a href="<?= base_url('admin/generateReport?type=summary&date_from=' . date('Y-m-01') . '&date_to=' . date('Y-m-t')) ?>" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fa fa-eye"></i> Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fa fa-calendar-o"></i> Bulan Lalu</h6>
                                    <p class="small text-muted mb-2">Ringkasan bimbingan bulan lalu</p>
                                    <?php
                                    $lastMonth = strtotime('first day of last month');
                                    $lastMonthEnd = strtotime('last day of last month');
                                    ?>
                                    <a href="<?= base_url('admin/generateReport?type=summary&date_from=' . date('Y-m-d', $lastMonth) . '&date_to=' . date('Y-m-d', $lastMonthEnd)) ?>" 
                                       class="btn btn-sm btn-primary">
                                        <i class="fa fa-eye"></i> Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fa fa-users"></i> Kinerja Dosen</h6>
                                    <p class="small text-muted mb-2">Laporan aktivitas bimbingan per dosen</p>
                                    <a href="<?= base_url('admin/generateReport?type=dosen&date_from=' . date('Y-01-01') . '&date_to=' . date('Y-m-d')) ?>" 
                                       class="btn btn-sm btn-info">
                                        <i class="fa fa-eye"></i> Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6 mb-3">
                            <div class="card bg-light">
                                <div class="card-body">
                                    <h6><i class="fa fa-book"></i> Status Logbook</h6>
                                    <p class="small text-muted mb-2">Laporan pengisian logbook mahasiswa</p>
                                    <a href="<?= base_url('admin/generateReport?type=logbook&date_from=' . date('Y-01-01') . '&date_to=' . date('Y-m-d')) ?>" 
                                       class="btn btn-sm btn-success">
                                        <i class="fa fa-eye"></i> Lihat
                                    </a>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Report Info -->
            <div class="card">
                <div class="card-header">
                    <i class="fa fa-info-circle"></i> Informasi Laporan
                </div>
                <div class="card-body">
                    <div class="row">
                        <div class="col-md-6">
                            <h6><i class="fa fa-pie-chart text-primary"></i> Ringkasan Bimbingan</h6>
                            <ul class="small text-muted">
                                <li>Total bimbingan per periode</li>
                                <li>Distribusi status bimbingan</li>
                                <li>Statistik per program studi</li>
                                <li>Top dosen pembimbing</li>
                            </ul>
                        </div>
                        <div class="col-md-6">
                            <h6><i class="fa fa-user-md text-info"></i> Laporan Dosen</h6>
                            <ul class="small text-muted">
                                <li>Jumlah bimbingan per dosen</li>
                                <li>Status penyelesaian bimbingan</li>
                                <li>Jumlah mahasiswa bimbingan</li>
                                <li>Tingkat approval logbook</li>
                            </ul>
                        </div>
                        <div class="col-md-6 mt-3">
                            <h6><i class="fa fa-graduation-cap text-success"></i> Laporan Mahasiswa</h6>
                            <ul class="small text-muted">
                                <li>Aktivitas bimbingan per mahasiswa</li>
                                <li>Frekuensi bimbingan</li>
                                <li>Status logbook</li>
                                <li>Filter per prodi/angkatan</li>
                            </ul>
                        </div>
                        <div class="col-md-6 mt-3">
                            <h6><i class="fa fa-book text-warning"></i> Laporan Logbook</h6>
                            <ul class="small text-muted">
                                <li>Detail logbook per bimbingan</li>
                                <li>Status approval</li>
                                <li>Catatan dan feedback</li>
                                <li>Export untuk dokumentasi</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
document.getElementById('reportType').addEventListener('change', function() {
    const dosenFilter = document.getElementById('dosenFilter');
    const prodiFilter = document.getElementById('prodiFilter');
    
    if (this.value === 'dosen') {
        dosenFilter.style.display = 'block';
        prodiFilter.style.display = 'none';
    } else {
        dosenFilter.style.display = 'none';
        prodiFilter.style.display = 'block';
    }
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
