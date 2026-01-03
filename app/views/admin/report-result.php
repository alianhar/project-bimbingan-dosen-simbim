<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-file-text"></i> Hasil Laporan</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('admin/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('admin/reports') ?>">Laporan</a></li>
                <li class="breadcrumb-item active">Hasil</li>
            </ol>
        </nav>
    </div>

    <!-- Report Info -->
    <div class="card mb-4">
        <div class="card-body">
            <div class="row align-items-center">
                <div class="col-md-8">
                    <h5 class="mb-1">
                        <?php
                        $reportTitles = [
                            'summary' => 'Ringkasan Bimbingan',
                            'dosen' => 'Laporan per Dosen',
                            'mahasiswa' => 'Laporan per Mahasiswa',
                            'logbook' => 'Laporan Logbook'
                        ];
                        echo $reportTitles[$reportType] ?? 'Laporan';
                        ?>
                    </h5>
                    <p class="text-muted mb-0">
                        Periode: <strong><?= date('d M Y', strtotime($dateFrom)) ?></strong> 
                        s/d <strong><?= date('d M Y', strtotime($dateTo)) ?></strong>
                    </p>
                </div>
                <div class="col-md-4 text-end">
                    <a href="<?= base_url('admin/reports') ?>" class="btn btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                    <button onclick="window.print()" class="btn btn-primary">
                        <i class="fa fa-print"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Report Content -->
    <?php if ($reportType === 'summary'): ?>
        <!-- Summary Report -->
        <div class="row mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white">
                    <div class="card-body text-center">
                        <h2><?= $reportData['summary']['total_bimbingan'] ?? 0 ?></h2>
                        <p class="mb-0">Total Bimbingan</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white">
                    <div class="card-body text-center">
                        <h2><?= $reportData['summary']['completed'] ?? 0 ?></h2>
                        <p class="mb-0">Selesai</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark">
                    <div class="card-body text-center">
                        <h2><?= $reportData['summary']['pending'] ?? 0 ?></h2>
                        <p class="mb-0">Pending</p>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white">
                    <div class="card-body text-center">
                        <h2><?= $reportData['summary']['logbook_approved'] ?? 0 ?></h2>
                        <p class="mb-0">Logbook Approved</p>
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fa fa-building"></i> Per Program Studi
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Program Studi</th>
                                    <th class="text-end">Jumlah</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData['by_prodi'] as $prodi): ?>
                                    <tr>
                                        <td><?= e($prodi['prodi']) ?></td>
                                        <td class="text-end"><?= $prodi['total'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card mb-4">
                    <div class="card-header">
                        <i class="fa fa-star"></i> Top Dosen Pembimbing
                    </div>
                    <div class="card-body">
                        <table class="table table-sm">
                            <thead>
                                <tr>
                                    <th>Dosen</th>
                                    <th class="text-end">Bimbingan</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reportData['top_dosen'] as $dosen): ?>
                                    <tr>
                                        <td>
                                            <?= e($dosen['dosen_name']) ?>
                                            <br><small class="text-muted"><?= e($dosen['nidn']) ?></small>
                                        </td>
                                        <td class="text-end"><?= $dosen['total_bimbingan'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

    <?php elseif ($reportType === 'dosen'): ?>
        <!-- Dosen Report -->
        <div class="card">
            <div class="card-header">
                <i class="fa fa-user-md"></i> Laporan Aktivitas Dosen
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama Dosen</th>
                                <th>NIDN</th>
                                <th>Prodi</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Selesai</th>
                                <th class="text-center">Logbook OK</th>
                                <th class="text-center">Mahasiswa</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($reportData as $row): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= e($row['dosen_name']) ?></strong></td>
                                    <td><?= e($row['nidn']) ?></td>
                                    <td><?= e($row['prodi']) ?></td>
                                    <td class="text-center"><?= $row['total_bimbingan'] ?></td>
                                    <td class="text-center"><?= $row['completed'] ?></td>
                                    <td class="text-center"><?= $row['logbook_approved'] ?></td>
                                    <td class="text-center"><?= $row['unique_mahasiswa'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($reportType === 'mahasiswa'): ?>
        <!-- Mahasiswa Report -->
        <div class="card">
            <div class="card-header">
                <i class="fa fa-graduation-cap"></i> Laporan Aktivitas Mahasiswa
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>No</th>
                                <th>Nama</th>
                                <th>NIM</th>
                                <th>Prodi</th>
                                <th>Angkatan</th>
                                <th class="text-center">Total</th>
                                <th class="text-center">Selesai</th>
                                <th class="text-center">Logbook OK</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php $no = 1; foreach ($reportData as $row): ?>
                                <tr>
                                    <td><?= $no++ ?></td>
                                    <td><strong><?= e($row['mahasiswa_name']) ?></strong></td>
                                    <td><?= e($row['nim']) ?></td>
                                    <td><?= e($row['prodi']) ?></td>
                                    <td><?= $row['angkatan'] ?></td>
                                    <td class="text-center"><?= $row['total_bimbingan'] ?></td>
                                    <td class="text-center"><?= $row['completed'] ?></td>
                                    <td class="text-center"><?= $row['logbook_approved'] ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    <?php elseif ($reportType === 'logbook'): ?>
        <!-- Logbook Report -->
        <div class="card">
            <div class="card-header">
                <i class="fa fa-book"></i> Laporan Logbook Bimbingan
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th>Tanggal</th>
                                <th>Mahasiswa</th>
                                <th>Dosen</th>
                                <th>Topik</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reportData as $row): ?>
                                <tr>
                                    <td><?= date('d M Y', strtotime($row['appointment_date'])) ?></td>
                                    <td>
                                        <strong><?= e($row['mahasiswa_name']) ?></strong>
                                        <br><small class="text-muted"><?= e($row['nim']) ?></small>
                                    </td>
                                    <td><?= e($row['dosen_name']) ?></td>
                                    <td><?= e(substr($row['topic'], 0, 40)) ?>...</td>
                                    <td>
                                        <?php if ($row['logbook_approved']): ?>
                                            <span class="badge bg-success">Approved</span>
                                        <?php elseif ($row['logbook_notes']): ?>
                                            <span class="badge bg-info">Pending Review</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Belum Diisi</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <!-- Generated Info -->
    <div class="text-center text-muted mt-4">
        <small>
            Laporan digenerate pada: <?= date('d F Y H:i:s') ?><br>
            <?= APP_NAME ?> v<?= APP_VERSION ?>
        </small>
    </div>
</main>

<style>
@media print {
    .sidebar, .navbar, .page-header nav, .btn {
        display: none !important;
    }
    .main-content {
        margin: 0 !important;
        padding: 20px !important;
    }
    .card {
        border: 1px solid #ddd !important;
        box-shadow: none !important;
    }
}
</style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
