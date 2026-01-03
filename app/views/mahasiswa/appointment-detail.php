<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-info-circle"></i> Detail Bimbingan</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="<?= base_url('mahasiswa/appointments') ?>" class="btn btn-sm btn-secondary">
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
                                    <th width="30%">Dosen Pembimbing</th>
                                    <td>
                                        <strong><?= htmlspecialchars($appointment['dosen_name']) ?></strong>
                                        <br>
                                        <small class="text-muted">NIDN: <?= $appointment['nidn'] ?></small>
                                        <br>
                                        <small class="text-muted"><i class="fa fa-envelope"></i> <?= htmlspecialchars($appointment['dosen_email']) ?></small>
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
                                        
                                        <?php if ($appointment['status'] === 'pending'): ?>
                                            <br><small class="text-muted mt-1">Menunggu persetujuan dosen</small>
                                        <?php elseif ($appointment['status'] === 'confirmed'): ?>
                                            <br><small class="text-success mt-1">Bimbingan telah dikonfirmasi</small>
                                        <?php endif; ?>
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
                                    <h6><i class="fa fa-pencil"></i> Catatan Bimbingan:</h6>
                                    <div class="alert alert-light">
                                        <?= nl2br(htmlspecialchars($appointment['logbook_notes'])) ?>
                                    </div>

                                    <?php if ($appointment['file_attachment']): ?>
                                        <?php 
                                        require_once HELPER_PATH . '/FileUpload.php';
                                        $fileName = basename($appointment['file_attachment']);
                                        $fileIcon = FileUpload::getFileIcon($fileName);
                                        $isImage = FileUpload::isImage($fileName);
                                        $isPdf = FileUpload::isPdf($fileName);
                                        ?>
                                        <div class="mb-3">
                                            <h6><i class="fa fa-paperclip"></i> File Lampiran:</h6>
                                            <div class="card bg-light">
                                                <div class="card-body p-3">
                                                    <?php if ($isImage): ?>
                                                        <!-- Image Preview -->
                                                        <div class="text-center mb-2">
                                                            <img src="<?= base_url('mahasiswa/viewLogbookFile/' . $appointment['id']) ?>" 
                                                                 class="img-fluid rounded" 
                                                                 style="max-height: 300px; cursor: pointer;"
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
                                                            <a href="<?= base_url('mahasiswa/viewLogbookFile/' . $appointment['id']) ?>" 
                                                               class="btn btn-sm btn-outline-primary" target="_blank">
                                                                <i class="fa fa-eye"></i> Lihat
                                                            </a>
                                                            <a href="<?= base_url('mahasiswa/downloadLogbookFile/' . $appointment['id']) ?>" 
                                                               class="btn btn-sm btn-primary">
                                                                <i class="fa fa-download"></i> Download
                                                            </a>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($appointment['logbook_feedback']): ?>
                                        <hr>
                                        <h6><i class="fa fa-comment"></i> Feedback Dosen:</h6>
                                        <div class="alert alert-<?= $appointment['logbook_approved'] ? 'success' : 'warning' ?>">
                                            <?= nl2br(htmlspecialchars($appointment['logbook_feedback'])) ?>
                                        </div>
                                        <p class="mb-0">
                                            <span class="badge bg-<?= $appointment['logbook_approved'] ? 'success' : 'warning' ?> fs-6">
                                                <?= $appointment['logbook_approved'] ? '✓ Disetujui' : '⚠ Perlu Revisi' ?>
                                            </span>
                                        </p>
                                        
                                        <?php if (!$appointment['logbook_approved']): ?>
                                            <!-- Allow edit if needs revision -->
                                            <hr>
                                            <button class="btn btn-warning btn-sm" type="button" 
                                                    data-bs-toggle="collapse" data-bs-target="#editLogbookForm">
                                                <i class="fa fa-edit"></i> Edit Logbook
                                            </button>
                                            
                                            <div class="collapse mt-3" id="editLogbookForm">
                                                <form method="POST" action="<?= base_url('mahasiswa/logbookSave/' . $appointment['id']) ?>" 
                                                      enctype="multipart/form-data">
                                                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                    
                                                    <div class="mb-3">
                                                        <label class="form-label">Catatan Hasil Bimbingan <span class="text-danger">*</span></label>
                                                        <textarea name="logbook_notes" class="form-control" rows="5" required><?= htmlspecialchars($appointment['logbook_notes']) ?></textarea>
                                                    </div>

                                                    <div class="mb-3">
                                                        <label class="form-label">File Lampiran (Opsional)</label>
                                                        <input type="file" name="file_attachment" class="form-control" 
                                                               accept=".pdf,.jpg,.jpeg,.png">
                                                        <small class="text-muted">
                                                            PDF atau gambar (JPG, PNG). Maksimal 5MB.
                                                            <?php if ($appointment['file_attachment']): ?>
                                                                <br><span class="text-info">File saat ini: <?= htmlspecialchars($fileName) ?></span>
                                                            <?php endif; ?>
                                                        </small>
                                                    </div>

                                                    <?php if ($appointment['file_attachment']): ?>
                                                        <div class="mb-3 form-check">
                                                            <input type="checkbox" name="delete_file" value="1" class="form-check-input" id="deleteFile">
                                                            <label class="form-check-label text-danger" for="deleteFile">
                                                                <i class="fa fa-trash"></i> Hapus file lampiran
                                                            </label>
                                                        </div>
                                                    <?php endif; ?>

                                                    <button type="submit" class="btn btn-primary">
                                                        <i class="fa fa-save"></i> Update Logbook
                                                    </button>
                                                </form>
                                            </div>
                                        <?php endif; ?>
                                    <?php else: ?>
                                        <div class="alert alert-warning">
                                            <i class="fa fa-clock-o"></i> Menunggu feedback dari dosen
                                        </div>
                                        
                                        <!-- Allow edit while waiting for feedback -->
                                        <button class="btn btn-outline-warning btn-sm" type="button" 
                                                data-bs-toggle="collapse" data-bs-target="#editLogbookForm">
                                            <i class="fa fa-edit"></i> Edit Logbook
                                        </button>
                                        
                                        <div class="collapse mt-3" id="editLogbookForm">
                                            <form method="POST" action="<?= base_url('mahasiswa/logbookSave/' . $appointment['id']) ?>" 
                                                  enctype="multipart/form-data">
                                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                
                                                <div class="mb-3">
                                                    <label class="form-label">Catatan Hasil Bimbingan <span class="text-danger">*</span></label>
                                                    <textarea name="logbook_notes" class="form-control" rows="5" required><?= htmlspecialchars($appointment['logbook_notes']) ?></textarea>
                                                </div>

                                                <div class="mb-3">
                                                    <label class="form-label">File Lampiran (Opsional)</label>
                                                    <input type="file" name="file_attachment" class="form-control" 
                                                           accept=".pdf,.jpg,.jpeg,.png">
                                                    <small class="text-muted">
                                                        PDF atau gambar (JPG, PNG). Maksimal 5MB.
                                                        <?php if ($appointment['file_attachment']): ?>
                                                            <br><span class="text-info">File saat ini: <?= htmlspecialchars($fileName) ?></span>
                                                        <?php endif; ?>
                                                    </small>
                                                </div>

                                                <?php if ($appointment['file_attachment']): ?>
                                                    <div class="mb-3 form-check">
                                                        <input type="checkbox" name="delete_file" value="1" class="form-check-input" id="deleteFile2">
                                                        <label class="form-check-label text-danger" for="deleteFile2">
                                                            <i class="fa fa-trash"></i> Hapus file lampiran
                                                        </label>
                                                    </div>
                                                <?php endif; ?>

                                                <button type="submit" class="btn btn-primary">
                                                    <i class="fa fa-save"></i> Update Logbook
                                                </button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="alert alert-warning mb-3">
                                        <i class="fa fa-exclamation-triangle"></i> Anda belum mengisi logbook untuk bimbingan ini.
                                    </div>

                                    <form method="POST" action="<?= base_url('mahasiswa/logbookSave/' . $appointment['id']) ?>" 
                                          enctype="multipart/form-data">
                                        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                        
                                        <div class="mb-3">
                                            <label class="form-label">Catatan Hasil Bimbingan <span class="text-danger">*</span></label>
                                            <textarea name="logbook_notes" class="form-control" rows="6" 
                                                      placeholder="Tuliskan rangkuman hasil bimbingan, materi yang dibahas, masukan dari dosen, dll..." 
                                                      required></textarea>
                                            <small class="text-muted">Jelaskan detail apa yang sudah dibahas dan hasil dari bimbingan</small>
                                        </div>

                                        <div class="mb-3">
                                            <label class="form-label"><i class="fa fa-paperclip"></i> File Lampiran (Opsional)</label>
                                            <input type="file" name="file_attachment" class="form-control" 
                                                   accept=".pdf,.jpg,.jpeg,.png" id="fileInput">
                                            <small class="text-muted">
                                                PDF atau gambar (JPG, PNG). Maksimal 5MB.
                                            </small>
                                            
                                            <!-- File preview -->
                                            <div id="filePreview" class="mt-2" style="display: none;">
                                                <div class="card bg-light">
                                                    <div class="card-body p-2">
                                                        <div class="d-flex align-items-center">
                                                            <i class="fa fa-file fa-2x me-2 text-primary" id="fileIcon"></i>
                                                            <div>
                                                                <strong id="fileName"></strong>
                                                                <br>
                                                                <small class="text-muted" id="fileSize"></small>
                                                            </div>
                                                            <button type="button" class="btn btn-sm btn-outline-danger ms-auto" id="removeFile">
                                                                <i class="fa fa-times"></i>
                                                            </button>
                                                        </div>
                                                        <div id="imagePreviewContainer" class="mt-2 text-center" style="display: none;">
                                                            <img id="imagePreview" class="img-fluid rounded" style="max-height: 200px;">
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <button type="submit" class="btn btn-primary">
                                            <i class="fa fa-save"></i> Simpan Logbook
                                        </button>
                                    </form>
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
                            <?php if (in_array($appointment['status'], ['pending', 'confirmed'])): ?>
                                <button type="button" class="btn btn-danger w-100" 
                                        data-bs-toggle="modal" data-bs-target="#cancelModal">
                                    <i class="fa fa-times"></i> Cancel Bimbingan
                                </button>
                            <?php elseif ($appointment['status'] === 'completed'): ?>
                                <?php if (!$appointment['logbook_notes']): ?>
                                    <div class="alert alert-warning mb-0">
                                        <i class="fa fa-edit"></i> Silakan isi logbook di bawah
                                    </div>
                                <?php else: ?>
                                    <div class="alert alert-success mb-0">
                                        <i class="fa fa-check-circle"></i> Logbook sudah diisi
                                    </div>
                                <?php endif; ?>
                            <?php elseif ($appointment['status'] === 'cancelled'): ?>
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

                    <?php if ($appointment['status'] === 'completed' && !$appointment['logbook_notes']): ?>
                        <div class="alert alert-info mt-3">
                            <h6><i class="fa fa-lightbulb-o"></i> Tips Logbook:</h6>
                            <ul class="small mb-0">
                                <li>Tulis materi yang dibahas</li>
                                <li>Catat masukan dosen</li>
                                <li>Tulis action items (tugas)</li>
                                <li>Jelaskan progress Anda</li>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

        </main>
    </div>
</div>

<!-- Cancel Modal -->
<?php if (in_array($appointment['status'], ['pending', 'confirmed'])): ?>
    <div class="modal fade" id="cancelModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" action="<?= base_url('mahasiswa/appointmentCancel/' . $appointment['id']) ?>">
                    <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                    
                    <div class="modal-header bg-danger text-white">
                        <h5 class="modal-title">Cancel Bimbingan</h5>
                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        <p>Yakin ingin membatalkan bimbingan ini?</p>
                        <div class="mb-3">
                            <label class="form-label">Alasan (Opsional)</label>
                            <textarea name="reason" class="form-control" rows="3" 
                                      placeholder="Berikan alasan pembatalan (opsional)..."></textarea>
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
                    <img src="<?= base_url('mahasiswa/viewLogbookFile/' . $appointment['id']) ?>" 
                         class="img-fluid" 
                         alt="Preview">
                </div>
                <div class="modal-footer">
                    <a href="<?= base_url('mahasiswa/downloadLogbookFile/' . $appointment['id']) ?>" 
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

<script>
// File upload preview
document.addEventListener('DOMContentLoaded', function() {
    const fileInput = document.getElementById('fileInput');
    const filePreview = document.getElementById('filePreview');
    const fileName = document.getElementById('fileName');
    const fileSize = document.getElementById('fileSize');
    const fileIcon = document.getElementById('fileIcon');
    const imagePreviewContainer = document.getElementById('imagePreviewContainer');
    const imagePreview = document.getElementById('imagePreview');
    const removeFile = document.getElementById('removeFile');
    
    if (fileInput) {
        fileInput.addEventListener('change', function(e) {
            const file = e.target.files[0];
            
            if (file) {
                // Show preview container
                filePreview.style.display = 'block';
                fileName.textContent = file.name;
                fileSize.textContent = formatFileSize(file.size);
                
                // Update icon based on file type
                const ext = file.name.split('.').pop().toLowerCase();
                if (['jpg', 'jpeg', 'png'].includes(ext)) {
                    fileIcon.className = 'fa fa-file-image-o fa-2x me-2 text-info';
                    
                    // Show image preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        imagePreview.src = e.target.result;
                        imagePreviewContainer.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                } else if (ext === 'pdf') {
                    fileIcon.className = 'fa fa-file-pdf-o fa-2x me-2 text-danger';
                    imagePreviewContainer.style.display = 'none';
                } else {
                    fileIcon.className = 'fa fa-file-o fa-2x me-2 text-primary';
                    imagePreviewContainer.style.display = 'none';
                }
                
                // Validate file size
                if (file.size > 5 * 1024 * 1024) { // 5MB
                    if (typeof Swal2 !== 'undefined') {
                        Swal2.warning('File terlalu besar! Maksimal 5MB.', 'Validasi');
                    } else {
                        alert('File terlalu besar! Maksimal 5MB.');
                    }
                    fileInput.value = '';
                    filePreview.style.display = 'none';
                }
            }
        });
        
        if (removeFile) {
            removeFile.addEventListener('click', function() {
                fileInput.value = '';
                filePreview.style.display = 'none';
                imagePreviewContainer.style.display = 'none';
            });
        }
    }
    
    function formatFileSize(bytes) {
        if (bytes === 0) return '0 Bytes';
        const k = 1024;
        const sizes = ['Bytes', 'KB', 'MB', 'GB'];
        const i = Math.floor(Math.log(bytes) / Math.log(k));
        return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
    }
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
