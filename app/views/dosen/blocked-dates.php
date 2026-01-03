<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-ban"></i> Tanggal Libur / Cuti</h1>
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
                <div class="col-md-5">
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <i class="fa fa-plus"></i> Tambah Tanggal Libur
                        </div>
                        <div class="card-body">
                            <form method="POST" action="<?= base_url('dosen/blockedSave') ?>">
                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">

                                <div class="mb-3">
                                    <label class="form-label">Tanggal Mulai <span class="text-danger">*</span></label>
                                    <input type="date" name="start_date" class="form-control" 
                                           min="<?= date('Y-m-d') ?>" required>
                                    <small class="text-muted">Pilih tanggal mulai libur</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tanggal Akhir (Opsional)</label>
                                    <input type="date" name="end_date" class="form-control" 
                                           min="<?= date('Y-m-d') ?>">
                                    <small class="text-muted">Kosongkan jika hanya 1 hari. Isi jika rentang beberapa hari.</small>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Keterangan</label>
                                    <textarea name="reason" class="form-control" rows="2" 
                                              placeholder="Contoh: Cuti tahunan, Seminar nasional, dll"></textarea>
                                </div>

                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary">
                                        <i class="fa fa-save"></i> Tambah Tanggal Libur
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>

                    <div class="alert alert-info">
                        <h6><i class="fa fa-info-circle"></i> Informasi:</h6>
                        <ul class="mb-0 small">
                            <li>Tanggal libur akan menutup semua jadwal bimbingan</li>
                            <li>Mahasiswa tidak bisa booking di tanggal yang diblokir</li>
                            <li>Gunakan untuk cuti, libur nasional, atau acara penting</li>
                        </ul>
                    </div>
                </div>

                <div class="col-md-7">
                    <div class="card">
                        <div class="card-header">
                            <i class="fa fa-calendar"></i> Daftar Tanggal Libur
                        </div>
                        <div class="card-body">
                            <?php if (empty($blockedDates)): ?>
                                <div class="alert alert-info mb-0">
                                    <i class="fa fa-info-circle"></i> Belum ada tanggal libur yang dijadwalkan.
                                </div>
                            <?php else: ?>
                                <div class="table-responsive">
                                    <table class="table table-hover">
                                        <thead>
                                            <tr>
                                                <th width="25%">Tanggal</th>
                                                <th>Keterangan</th>
                                                <th width="15%">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($blockedDates as $blocked): ?>
                                                <tr>
                                                    <td>
                                                        <strong>
                                                            <?php
                                                            $date = new DateTime($blocked['blocked_date']);
                                                            echo $date->format('d M Y');
                                                            ?>
                                                        </strong>
                                                        <br>
                                                        <small class="text-muted">
                                                            <?php
                                                            $days = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
                                                            echo $days[$date->format('w')];
                                                            ?>
                                                        </small>
                                                    </td>
                                                    <td>
                                                        <?= !empty($blocked['reason']) ? htmlspecialchars($blocked['reason']) : '<em class="text-muted">Tidak ada keterangan</em>' ?>
                                                    </td>
                                                    <td>
                                                        <form method="POST" 
                                                              action="<?= base_url('dosen/blockedDelete/' . $blocked['id']) ?>" 
                                                              onsubmit="return confirm('Yakin hapus tanggal libur ini?')">
                                                            <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                            <button type="submit" class="btn btn-sm btn-outline-danger">
                                                                <i class="fa fa-trash"></i> Hapus
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
