<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-info-circle"></i> Detail Bimbingan</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="<?= base_url('dosen/appointments') ?>" class="btn btn-sm btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali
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

            <div class="row">
                <div class="col-md-8">
                    <!-- Appointment Info -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <i class="fa fa-calendar-check-o"></i> Informasi Bimbingan
                        </div>
                        <div class="card-body">
                            <table class="table table-borderless">
                                <tr>
                                    <th width="30%">Mahasiswa</th>
                                    <td>
                                        <strong><?= htmlspecialchars($appointment['mahasiswa_name']) ?></strong>
                                        <br>
                                        <small class="text-muted">NIM: <?= $appointment['nim'] ?></small>
                                        <br>
                                        <small class="text-muted"><?= htmlspecialchars($appointment['mahasiswa_prodi']) ?></small>
                                        <br>
                                        <small class="text-muted"><i class="fa fa-envelope"></i> <?= htmlspecialchars($appointment['mahasiswa_email']) ?></small>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Tanggal & Waktu</th>
                                    <td>
                                        <?php
                                        $date = new DateTime($appointment['appointment_date']);
                                        $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                        echo $days[$date->format('w')] . ', ' . $date->format('d F Y');
                                        ?>
                                        <br>
                                        <strong><?= date('H:i', strtotime($appointment['start_time'])) ?> - 
                                                <?= date('H:i', strtotime($appointment['end_time'])) ?></strong>
                                    </td>
                                </tr>
                                <tr>
                                    <th>Topik/Keperluan</th>
                                    <td><?= nl2br(htmlspecialchars($appointment['topic'])) ?></td>
                                </tr>
                                <tr>
                                    <th>Status</th>
                                    <td>
                                        <?php
                                        $statusClass = [
                                            'pending' => 'warning',
                                            'confirmed' => 'success',
                                            'completed' => 'info',
                                            'cancelled' => 'danger'
                                        ];
                                        $class = $statusClass[$appointment['status']] ?? 'secondary';
                                        ?>
                                        <span class="badge bg-<?= $class ?> fs-6">
                                            <?= ucfirst($appointment['status']) ?>
                                        </span>
                                    </td>
                                </tr>
                                <?php if ($appointment['status'] === 'cancelled' && $appointment['cancel_reason']): ?>
                                <tr>
                                    <th>Alasan Dibatalkan</th>
                                    <td class="text-danger">
                                        <?= htmlspecialchars($appointment['cancel_reason']) ?>
                                    </td>
                                </tr>
                                <?php endif; ?>
                            </table>
                        </div>
                    </div>

                    <!-- Logbook Section -->
                    <?php if ($appointment['status'] === 'completed'): ?>
                        <div class="card mb-4">
                            <div class="card-header bg-info text-white">
                                <i class="fa fa-book"></i> Logbook Bimbingan
                            </div>
                            <div class="card-body">
                                <?php if ($appointment['logbook_notes']): ?>
                                    <h6><i class="fa fa-pencil"></i> Catatan Mahasiswa:</h6>
                                    <div class="alert alert-light">
                                        <?= nl2br(htmlspecialchars($appointment['logbook_notes'])) ?>
                                    </div>

                                    <?php if ($appointment['file_attachment']): ?>
                                        <?php 
                                        require_once HELPER_PATH . '/FileUpload.php';
                                        $fileName = basename($appointment['file_attachment']);
                                        $fileIcon = FileUpload::getFileIcon($fileName);
                                        $isImage = FileUpload::isImage($fileName);
                                        ?>
                                        <div class="mb-3">
                                            <h6><i class="fa fa-paperclip"></i> File Lampiran:</h6>
                                            <div class="card bg-light">
                                                <div class="card-body p-3">
                                                    <?php if ($isImage): ?>
                                                        <!-- Image Preview -->
                                                        <div class="text-center mb-2">
                                                            <img src="<?= base_url('dosen/viewLogbookFile/' . $appointment['id']) ?>" 
                                                                 class="img-fluid rounded" 
                                                                 style="max-height: 250px; cursor: pointer;"
                                                                 alt="Preview"
                                                                 data-bs-toggle="modal" 
                                                                 data-bs-target="#imagePreviewModal">
                                                        </div>
                                                    <?php endif; ?>
                                                    
                                                    <div class="d-flex align-items-center justify-content-between">
                                                        <div>
                                                            <i class="fa <?= $fileIcon ?> fa-2x me-2"></i>
                                                            <span><?= htmlspecialchars($fileName) ?></span>
                                                        </div>
                                                        <div>
                                                            <a href="<?= base_url('dosen/viewLogbookFile/' . $appointment['id']) ?>" 
                                                               class="btn btn-sm btn-outline-primary" target="_blank">
                                                                <i class="fa fa-eye"></i> Lihat
                                                            </a>
                                                            <a href="<?= base_url('dosen/downloadLogbookFile/' . $appointment['id']) ?>" 
                                                               class="btn btn-sm btn-primary">
                                                                <i class="fa fa-download"></i> Download
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <hr>

                                    <?php if ($appointment['logbook_feedback']): ?>
                                        <h6><i class="fa fa-comment"></i> Feedback Anda:</h6>
                                        <div class="alert alert-<?= $appointment['logbook_approved'] ? 'success' : 'warning' ?>">
                                            <?= nl2br(htmlspecialchars($appointment['logbook_feedback'])) ?>
                                        </div>
                                        <p class="mb-3">
                                            <span class="badge bg-<?= $appointment['logbook_approved'] ? 'success' : 'warning' ?> fs-6">
                                                <?= $appointment['logbook_approved'] ? '✓ Disetujui' : '⚠ Perlu Revisi' ?>
                                            </span>
                                        </p>
                                        
                                        <!-- Allow updating feedback -->
                                        <button class="btn btn-outline-primary btn-sm" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#updateFeedbackForm">
                                            <i class="fa fa-edit"></i> Update Feedback
                                        </button>
                                        
                                        <div class="collapse mt-3" id="updateFeedbackForm">
                                            <form method="POST" action="<?= base_url('dosen/logbookFeedback/' . $appointment['id']) ?>">
                                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                
                                                <div class="mb-3">
                                                    <textarea name="feedback" class="form-control" rows="4" required><?= htmlspecialchars($appointment['logbook_feedback']) ?></textarea>
                                                </div>

                                                <div class="form-check mb-3">
                                                    <input type="checkbox" name="approved" value="1" class="form-check-input" 
                                                           id="approved" <?= $appointment['logbook_approved'] ? 'checked' : '' ?>>
                                                    <label class="form-check-label" for="approved">
                                                        <strong>Approve logbook</strong> (uncheck jika perlu revisi)
                                                    </label>
                                                </div>

                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa fa-save"></i> Update Feedback
                                                </button>
                                            </form>
                                        </div>
                                    <?php else: ?>
                                        <h6><i class="fa fa-reply"></i> Berikan Feedback:</h6>
                                        <form method="POST" action="<?= base_url('dosen/logbookFeedback/' . $appointment['id']) ?>">
                                            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                            
                                            <div class="mb-3">
                                                <textarea name="feedback" class="form-control" rows="4" 
                                                          placeholder="Berikan feedback atau komentar untuk mahasiswa..." required></textarea>
                                            </div>

                                            <div class="form-check mb-3">
                                                <input type="checkbox" name="approved" value="1" class="form-check-input" 
                                                       id="approved" checked>
                                                <label class="form-check-label" for="approved">
                                                    <strong>Approve logbook</strong> (uncheck jika perlu revisi)
                                                </label>
                                            </div>

                                            <button type="submit" class="btn btn-primary">
                                                <i class="fa fa-save"></i> Simpan Feedback
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="alert alert-warning mb-0">
                                        <i class="fa fa-exclamation-triangle"></i> Mahasiswa belum mengisi logbook.
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="col-md-4">
                    <!-- Actions -->
                    <div class="card mb-3">
                        <div class="card-header">
                            <i class="fa fa-cog"></i> Aksi
                        </div>
                        <div class="card-body">
                            <?php if ($appointment['status'] === 'pending'): ?>
                                <form method="POST" action="<?= base_url('dosen/appointmentApprove/' . $appointment['id']) ?>" 
                                      class="mb-2" onsubmit="return confirm('Konfirmasi bimbingan ini?')">
                                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="fa fa-check"></i> Approve Bimbingan
                                    </button>
                                </form>

                                <button type="button" class="btn btn-danger w-100" data-bs-toggle="modal" data-bs-target="#rejectModal">
                                    <i class="fa fa-times"></i> Reject Bimbingan
                                </button>
                            <?php endif; ?>

                            <?php if ($appointment['status'] === 'confirmed'): ?>
                                <form method="POST" action="<?= base_url('dosen/appointmentComplete/' . $appointment['id']) ?>" 
                                      onsubmit="return confirm('Tandai bimbingan selesai?')">
                                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                    <button type="submit" class="btn btn-info w-100">
                                        <i class="fa fa-check-circle"></i> Tandai Selesai
                                    </button>
                                </form>
                            <?php endif; ?>

                            <?php if ($appointment['status'] === 'completed'): ?>
                                <div class="alert alert-success mb-0">
                                    <i class="fa fa-check-circle"></i> Bimbingan selesai
                                </div>
                            <?php endif; ?>

                            <?php if ($appointment['status'] === 'cancelled'): ?>
                                <div class="alert alert-danger mb-0">
                                    <i class="fa fa-ban"></i> Bimbingan dibatalkan
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Info -->
                    <div class="card">
                        <div class="card-header">
                            <i class="fa fa-info-circle"></i> Informasi
                        </div>
                        <div class="card-body">
                            <p class="small mb-2">
                                <strong>Dibuat:</strong><br>
                                <?= date('d M Y H:i', strtotime($appointment['created_at'])) ?>
                            </p>
                            <?php if ($appointment['updated_at'] !== $appointment['created_at']): ?>
                                <p class="small mb-0">
                                    <strong>Diupdate:</strong><br>
                                    <?= date('d M Y H:i', strtotime($appointment['updated_at'])) ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="POST" action="<?= base_url('dosen/appointmentReject/' . $appointment['id']) ?>">
                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                
                <div class="modal-header bg-danger text-white">
                    <h5 class="modal-title">Reject Bimbingan</h5>
                    <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p>Yakin ingin menolak bimbingan ini?</p>
                    <div class="mb-3">
                        <label class="form-label">Alasan <span class="text-danger">*</span></label>
                        <textarea name="reason" class="form-control" rows="3" 
                                  placeholder="Berikan alasan penolakan..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger">
                        <i class="fa fa-times"></i> Reject
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Image Preview Modal -->
<?php if (isset($appointment['file_attachment']) && $appointment['file_attachment']): ?>
    <?php 
    require_once HELPER_PATH . '/FileUpload.php';
    if (FileUpload::isImage(basename($appointment['file_attachment']))): 
    ?>
    <div class="modal fade" id="imagePreviewModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-image"></i> Preview Gambar</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body text-center p-0">
                    <img src="<?= base_url('dosen/viewLogbookFile/' . $appointment['id']) ?>" 
                         class="img-fluid" 
                         alt="Preview">
                </div>
                <div class="modal-footer">
                    <a href="<?= base_url('dosen/downloadLogbookFile/' . $appointment['id']) ?>" 
                       class="btn btn-primary">
                        <i class="fa fa-download"></i> Download
                    </a>
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>
    <?php endif; ?>
<?php endif; ?>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
