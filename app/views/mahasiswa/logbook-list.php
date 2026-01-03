<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-book"></i> Logbook Bimbingan</h1>
            </div>

            <?php if (Session::hasFlash('success')): ?>
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <?= Session::getFlash('success') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <?php if (Session::hasFlash('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= Session::getFlash('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Filter -->
            <div class="card mb-4">
                <div class="card-body">
                    <form method="GET" action="<?= base_url('mahasiswa/logbook') ?>" class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Filter Status</label>
                            <select name="status" class="form-select" onchange="this.form.submit()">
                                <option value="all" <?= ($currentStatus ?? 'all') === 'all' ? 'selected' : '' ?>>Semua</option>
                                <option value="pending" <?= ($currentStatus ?? '') === 'pending' ? 'selected' : '' ?>>Belum Diisi</option>
                                <option value="waiting" <?= ($currentStatus ?? '') === 'waiting' ? 'selected' : '' ?>>Menunggu Feedback</option>
                                <option value="approved" <?= ($currentStatus ?? '') === 'approved' ? 'selected' : '' ?>>Disetujui</option>
                                <option value="revision" <?= ($currentStatus ?? '') === 'revision' ? 'selected' : '' ?>>Perlu Revisi</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Dosen Pembimbing</label>
                            <select name="dosen" class="form-select" onchange="this.form.submit()">
                                <option value="">Semua Dosen</option>
                                <?php if (isset($pembimbing['dosen1_name'])): ?>
                                    <option value="<?= $pembimbing['dosen1_id'] ?>" 
                                            <?= ($currentDosen ?? '') == $pembimbing['dosen1_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pembimbing['dosen1_name']) ?>
                                    </option>
                                <?php endif; ?>
                                <?php if (isset($pembimbing['dosen2_name'])): ?>
                                    <option value="<?= $pembimbing['dosen2_id'] ?>" 
                                            <?= ($currentDosen ?? '') == $pembimbing['dosen2_id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($pembimbing['dosen2_name']) ?>
                                    </option>
                                <?php endif; ?>
                            </select>
                        </div>
                        <div class="col-md-4 d-flex align-items-end">
                            <a href="<?= base_url('mahasiswa/logbook') ?>" class="btn btn-outline-secondary">
                                <i class="fa fa-refresh"></i> Reset Filter
                            </a>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Statistics -->
            <div class="row mb-4">
                <div class="col-md-3">
                    <div class="card bg-primary text-white">
                        <div class="card-body text-center">
                            <h3><?= $stats['total'] ?? 0 ?></h3>
                            <p class="mb-0">Total Bimbingan Selesai</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-warning text-dark">
                        <div class="card-body text-center">
                            <h3><?= $stats['pending'] ?? 0 ?></h3>
                            <p class="mb-0">Belum Diisi</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-info text-white">
                        <div class="card-body text-center">
                            <h3><?= $stats['waiting'] ?? 0 ?></h3>
                            <p class="mb-0">Menunggu Feedback</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="card bg-success text-white">
                        <div class="card-body text-center">
                            <h3><?= $stats['approved'] ?? 0 ?></h3>
                            <p class="mb-0">Disetujui</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Logbook Table -->
            <div class="card">
                <div class="card-header">
                    <i class="fa fa-list"></i> Daftar Logbook
                </div>
                <div class="card-body">
                    <?php if (empty($logbooks)): ?>
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> Belum ada logbook yang tersedia.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th>#</th>
                                        <th>Tanggal</th>
                                        <th>Dosen</th>
                                        <th>Topik</th>
                                        <th>Status Logbook</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    $no = 1;
                                    foreach ($logbooks as $logbook): 
                                        // Determine logbook status
                                        if (empty($logbook['logbook_notes'])) {
                                            $logbookStatus = 'pending';
                                            $logbookStatusText = 'Belum Diisi';
                                            $logbookStatusClass = 'warning';
                                        } elseif ($logbook['logbook_approved']) {
                                            $logbookStatus = 'approved';
                                            $logbookStatusText = 'Disetujui';
                                            $logbookStatusClass = 'success';
                                        } elseif ($logbook['logbook_feedback']) {
                                            $logbookStatus = 'revision';
                                            $logbookStatusText = 'Perlu Revisi';
                                            $logbookStatusClass = 'danger';
                                        } else {
                                            $logbookStatus = 'waiting';
                                            $logbookStatusText = 'Menunggu Feedback';
                                            $logbookStatusClass = 'info';
                                        }
                                    ?>
                                    <tr>
                                        <td><?= $no++ ?></td>
                                        <td>
                                            <?php
                                            $date = new DateTime($logbook['appointment_date']);
                                            $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                            echo $days[$date->format('w')] . ', ' . $date->format('d M Y');
                                            ?>
                                            <br>
                                            <small class="text-muted">
                                                <?= date('H:i', strtotime($logbook['start_time'])) ?> - 
                                                <?= date('H:i', strtotime($logbook['end_time'])) ?>
                                            </small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars($logbook['dosen_name']) ?>
                                            <br>
                                            <small class="text-muted"><?= $logbook['nidn'] ?></small>
                                        </td>
                                        <td>
                                            <?= htmlspecialchars(substr($logbook['topic'], 0, 50)) ?>
                                            <?= strlen($logbook['topic']) > 50 ? '...' : '' ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-<?= $logbookStatusClass ?>">
                                                <?= $logbookStatusText ?>
                                            </span>
                                            <?php if ($logbook['file_attachment']): ?>
                                                <br>
                                                <small class="text-success"><i class="fa fa-paperclip"></i> Ada file</small>
                                            <?php endif; ?>
                                        </td>
                                        <td>
                                            <a href="<?= base_url('mahasiswa/appointmentDetail/' . $logbook['id']) ?>" 
                                               class="btn btn-sm btn-primary">
                                                <?php if ($logbookStatus === 'pending'): ?>
                                                    <i class="fa fa-edit"></i> Isi Logbook
                                                <?php else: ?>
                                                    <i class="fa fa-eye"></i> Lihat Detail
                                                <?php endif; ?>
                                            </a>
                                        </td>
                                    </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Info Card -->
            <div class="card mt-4">
                <div class="card-header bg-info text-white">
                    <i class="fa fa-info-circle"></i> Panduan Pengisian Logbook
                </div>
                <div class="card-body">
                    <ol class="mb-0">
                        <li>Logbook harus diisi setelah bimbingan selesai (status <strong>Completed</strong>)</li>
                        <li>Tuliskan secara jelas hasil bimbingan, materi yang dibahas, dan action items</li>
                        <li>Setelah diisi, dosen pembimbing akan memberikan feedback dan menyetujui logbook</li>
                        <li>Jika logbook perlu revisi, perbaiki sesuai catatan dosen</li>
                        <li>Logbook yang disetujui akan menjadi dokumentasi progress bimbingan Anda</li>
                    </ol>
                </div>
            </div>

        </main>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
