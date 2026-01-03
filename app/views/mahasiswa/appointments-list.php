<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-history"></i> Riwayat Bimbingan</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="<?= base_url('mahasiswa/booking') ?>" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus"></i> Booking Baru
                    </a>
                </div>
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

            <!-- Filter Status -->
            <div class="card mb-3">
                <div class="card-body">
                    <div class="btn-group" role="group">
                        <a href="?status=all" class="btn btn-<?= $currentStatus === 'all' ? 'primary' : 'outline-primary' ?>">
                            Semua
                        </a>
                        <a href="?status=pending" class="btn btn-<?= $currentStatus === 'pending' ? 'warning' : 'outline-warning' ?>">
                            Pending
                        </a>
                        <a href="?status=confirmed" class="btn btn-<?= $currentStatus === 'confirmed' ? 'success' : 'outline-success' ?>">
                            Confirmed
                        </a>
                        <a href="?status=completed" class="btn btn-<?= $currentStatus === 'completed' ? 'info' : 'outline-info' ?>">
                            Completed
                        </a>
                        <a href="?status=cancelled" class="btn btn-<?= $currentStatus === 'cancelled' ? 'danger' : 'outline-danger' ?>">
                            Cancelled
                        </a>
                    </div>
                </div>
            </div>

            <!-- Appointments Table -->
            <div class="card">
                <div class="card-header">
                    <i class="fa fa-table"></i> 
                    <?php 
                    if ($currentStatus === 'all') {
                        echo 'Semua Bimbingan';
                    } else {
                        echo 'Bimbingan ' . ucfirst($currentStatus);
                    }
                    ?>
                    <span class="badge bg-secondary"><?= count($appointments) ?></span>
                </div>
                <div class="card-body">
                    <?php if (empty($appointments)): ?>
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> Belum ada riwayat bimbingan. 
                            <a href="<?= base_url('mahasiswa/booking') ?>" class="alert-link">Booking sekarang</a>
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="12%">Tanggal</th>
                                        <th width="10%">Waktu</th>
                                        <th width="18%">Dosen</th>
                                        <th>Topik</th>
                                        <th width="12%">Status</th>
                                        <th width="15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($appointments as $apt): ?>
                                        <tr>
                                            <td>
                                                <?php
                                                $date = new DateTime($apt['appointment_date']);
                                                echo $date->format('d M Y');
                                                ?>
                                                <br>
                                                <small class="text-muted">
                                                    <?php
                                                    $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                                    echo $days[$date->format('w')];
                                                    ?>
                                                </small>
                                            </td>
                                            <td>
                                                <strong><?= date('H:i', strtotime($apt['start_time'])) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= date('H:i', strtotime($apt['end_time'])) ?></small>
                                            </td>
                                            <td>
                                                <strong><?= htmlspecialchars($apt['dosen_name']) ?></strong>
                                                <br>
                                                <small class="text-muted"><?= $apt['nidn'] ?></small>
                                            </td>
                                            <td>
                                                <?= htmlspecialchars(substr($apt['topic'], 0, 60)) ?>
                                                <?= strlen($apt['topic']) > 60 ? '...' : '' ?>
                                            </td>
                                            <td>
                                                <?php
                                                $statusClass = [
                                                    'pending' => 'warning',
                                                    'confirmed' => 'success',
                                                    'completed' => 'info',
                                                    'cancelled' => 'danger'
                                                ];
                                                $class = $statusClass[$apt['status']] ?? 'secondary';
                                                ?>
                                                <span class="badge bg-<?= $class ?>">
                                                    <?= ucfirst($apt['status']) ?>
                                                </span>
                                                <?php if ($apt['status'] === 'completed'): ?>
                                                    <?php if (!$apt['logbook_notes']): ?>
                                                        <br><span class="badge bg-danger mt-1">Isi logbook</span>
                                                    <?php elseif (!$apt['logbook_approved']): ?>
                                                        <br><span class="badge bg-warning mt-1">Pending</span>
                                                    <?php else: ?>
                                                        <br><span class="badge bg-success mt-1">Approved</span>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group-vertical btn-group-sm" role="group">
                                                    <a href="<?= base_url('mahasiswa/appointmentDetail/' . $apt['id']) ?>" 
                                                       class="btn btn-outline-primary">
                                                        <i class="fa fa-eye"></i> Detail
                                                    </a>
                                                    
                                                    <?php if (in_array($apt['status'], ['pending', 'confirmed'])): ?>
                                                        <button type="button" class="btn btn-outline-danger" 
                                                                data-bs-toggle="modal" 
                                                                data-bs-target="#cancelModal<?= $apt['id'] ?>">
                                                            <i class="fa fa-times"></i> Cancel
                                                        </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>

                                        <!-- Cancel Modal -->
                                        <?php if (in_array($apt['status'], ['pending', 'confirmed'])): ?>
                                            <div class="modal fade" id="cancelModal<?= $apt['id'] ?>" tabindex="-1">
                                                <div class="modal-dialog">
                                                    <div class="modal-content">
                                                        <form method="POST" action="<?= base_url('mahasiswa/appointmentCancel/' . $apt['id']) ?>">
                                                            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                            
                                                            <div class="modal-header bg-danger text-white">
                                                                <h5 class="modal-title">Cancel Bimbingan</h5>
                                                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                                                            </div>
                                                            <div class="modal-body">
                                                                <p>Yakin ingin membatalkan bimbingan ini?</p>
                                                                <div class="mb-3">
                                                                    <label class="form-label">Alasan (Opsional)</label>
                                                                    <textarea name="reason" class="form-control" rows="2" 
                                                                              placeholder="Berikan alasan pembatalan..."></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="modal-footer">
                                                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                                                                <button type="submit" class="btn btn-danger">
                                                                    <i class="fa fa-times"></i> Cancel Booking
                                                                </button>
                                                            </div>
                                                        </form>
                                                    </div>
                                                </div>
                                            </div>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
