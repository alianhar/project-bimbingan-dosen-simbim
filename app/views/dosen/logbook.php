<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-book"></i> Review Logbook</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('dosen/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Review Logbook</li>
            </ol>
        </nav>
    </div>
    
    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>
    
    <!-- Info Box -->
    <div class="alert alert-info mb-4">
        <i class="fa fa-info-circle"></i>
        Berikut adalah daftar bimbingan yang sudah selesai dan mahasiswa telah mengisi logbook, namun belum di-review.
    </div>
    
    <!-- Logbook List -->
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <span><i class="fa fa-list"></i> Logbook Pending Review (<?= $pagination['total_records'] ?> record)</span>
        </div>
        <div class="card-body">
            <?php if (!empty($appointments)): ?>
                <div class="table-responsive">
                    <table class="table table-hover table-striped">
                        <thead class="table-dark">
                            <tr>
                                <th width="120">Tanggal</th>
                                <th>Mahasiswa</th>
                                <th>Topik</th>
                                <th>Logbook</th>
                                <th width="120" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($appointments as $appt): ?>
                                <tr>
                                    <td>
                                        <?= date('d M Y', strtotime($appt['appointment_date'])) ?>
                                        <br>
                                        <small class="text-muted"><?= format_time($appt['start_time']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= e($appt['mahasiswa_name']) ?></strong>
                                        <br>
                                        <small class="text-muted"><?= e($appt['nim']) ?></small>
                                    </td>
                                    <td>
                                        <?= e(substr($appt['topic'], 0, 50)) ?><?= strlen($appt['topic']) > 50 ? '...' : '' ?>
                                    </td>
                                    <td>
                                        <?= e(substr($appt['logbook_notes'], 0, 80)) ?><?= strlen($appt['logbook_notes']) > 80 ? '...' : '' ?>
                                    </td>
                                    <td class="text-center">
                                        <a href="<?= base_url('dosen/appointmentDetail/' . $appt['id']) ?>" 
                                           class="btn btn-sm btn-primary" title="Review">
                                            <i class="fa fa-eye"></i> Review
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Pagination -->
                <?php if ($pagination['total_pages'] > 1): ?>
                    <nav class="mt-4">
                        <ul class="pagination justify-content-center">
                            <?php if ($pagination['current_page'] > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= base_url('dosen/logbook?page=' . ($pagination['current_page'] - 1)) ?>">
                                        <i class="fa fa-chevron-left"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                            
                            <?php for ($i = 1; $i <= $pagination['total_pages']; $i++): ?>
                                <li class="page-item <?= $i == $pagination['current_page'] ? 'active' : '' ?>">
                                    <a class="page-link" href="<?= base_url('dosen/logbook?page=' . $i) ?>">
                                        <?= $i ?>
                                    </a>
                                </li>
                            <?php endfor; ?>
                            
                            <?php if ($pagination['current_page'] < $pagination['total_pages']): ?>
                                <li class="page-item">
                                    <a class="page-link" href="<?= base_url('dosen/logbook?page=' . ($pagination['current_page'] + 1)) ?>">
                                        <i class="fa fa-chevron-right"></i>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
                
            <?php else: ?>
                <div class="text-center text-muted py-5">
                    <i class="fa fa-check-circle fa-4x mb-3 text-success d-block"></i>
                    <h5>Semua Logbook Sudah Di-Review</h5>
                    <p>Tidak ada logbook yang pending untuk di-review.</p>
                    <a href="<?= base_url('dosen/appointments') ?>" class="btn btn-primary mt-2">
                        <i class="fa fa-calendar"></i> Lihat Semua Jadwal
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </div>
</main>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
