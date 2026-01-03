<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2">
                    <i class="fa fa-calendar"></i> <?= isset($schedule) ? 'Edit' : 'Tambah' ?> Jadwal
                </h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="<?= base_url('dosen/jadwal') ?>" class="btn btn-sm btn-secondary">
                        <i class="fa fa-arrow-left"></i> Kembali
                    </a>
                </div>
            </div>

            <?php if (Session::hasFlash('error')): ?>
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <?= Session::getFlash('error') ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header">
                            <i class="fa fa-wpforms"></i> Form Jadwal
                        </div>
                        <div class="card-body">
                            <form method="POST" action="<?= base_url('dosen/jadwalSave') ?>">
                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                <?php if (isset($schedule)): ?>
                                    <input type="hidden" name="id" value="<?= $schedule['id'] ?>">
                                <?php endif; ?>

                                <div class="mb-3">
                                    <label class="form-label">Hari <span class="text-danger">*</span></label>
                                    <select name="day_of_week" class="form-select" required>
                                        <option value="">-- Pilih Hari --</option>
                                        <?php for ($i = 0; $i <= 6; $i++): ?>
                                            <option value="<?= $i ?>" 
                                                <?= (isset($schedule) && $schedule['day_of_week'] == $i) ? 'selected' : '' ?>>
                                                <?= AvailabilitySchedule::getDayName($i) ?>
                                            </option>
                                        <?php endfor; ?>
                                    </select>
                                    <small class="text-muted">Pilih hari untuk jadwal tetap mingguan</small>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Jam Mulai <span class="text-danger">*</span></label>
                                            <input type="time" name="start_time" class="form-control" 
                                                   value="<?= isset($schedule) ? substr($schedule['start_time'], 0, 5) : '' ?>" 
                                                   required>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Jam Selesai <span class="text-danger">*</span></label>
                                            <input type="time" name="end_time" class="form-control" 
                                                   value="<?= isset($schedule) ? substr($schedule['end_time'], 0, 5) : '' ?>" 
                                                   required>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Durasi Slot <span class="text-danger">*</span></label>
                                            <select name="slot_duration" class="form-select" required>
                                                <option value="">-- Pilih Durasi --</option>
                                                <?php foreach ($slotDurations as $value => $label): ?>
                                                    <option value="<?= $value ?>" 
                                                        <?= (isset($schedule) && $schedule['slot_duration'] == $value) ? 'selected' : '' ?>>
                                                        <?= $label ?>
                                                    </option>
                                                <?php endforeach; ?>
                                            </select>
                                            <small class="text-muted">Durasi setiap sesi bimbingan</small>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="mb-3">
                                            <label class="form-label">Kuota Maksimal <span class="text-danger">*</span></label>
                                            <input type="number" name="max_quota" class="form-control" 
                                                   value="<?= isset($schedule) ? $schedule['max_quota'] : '3' ?>" 
                                                   min="1" max="10" required>
                                            <small class="text-muted">Max mahasiswa per slot waktu (1-10)</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <div class="form-check">
                                        <input type="checkbox" name="is_active" class="form-check-input" 
                                               id="is_active" value="1" 
                                               <?= (!isset($schedule) || $schedule['is_active']) ? 'checked' : '' ?>>
                                        <label class="form-check-label" for="is_active">
                                            Jadwal aktif
                                        </label>
                                    </div>
                                    <small class="text-muted">Nonaktifkan untuk menutup sementara tanpa menghapus jadwal</small>
                                </div>

                                <hr>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="<?= base_url('dosen/jadwal') ?>" class="btn btn-secondary">
                                        <i class="fa fa-times"></i> Batal
                                    </a>
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Simpan
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-header">
                            <i class="fa fa-lightbulb-o"></i> Tips
                        </div>
                        <div class="card-body">
                            <h6>Contoh Pengaturan:</h6>
                            <ul class="small mb-2">
                                <li><strong>Senin 09:00-12:00</strong><br>Durasi 30 menit = 6 slot<br>(09:00, 09:30, 10:00, 10:30, 11:00, 11:30)</li>
                                <li><strong>Kuota 3</strong> = max 3 mahasiswa per slot</li>
                            </ul>

                            <hr>

                            <h6>Catatan:</h6>
                            <ul class="small mb-0">
                                <li>Jadwal tidak boleh bentrok di hari yang sama</li>
                                <li>Sistem otomatis membagi waktu menjadi slot-slot</li>
                                <li>Mahasiswa akan melihat slot yang tersedia</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
