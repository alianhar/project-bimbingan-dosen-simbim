<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-calendar"></i> Kelola Jadwal Bimbingan</h1>
                <div class="btn-toolbar mb-2 mb-md-0">
                    <a href="<?= base_url('dosen/jadwalForm') ?>" class="btn btn-sm btn-primary">
                        <i class="fa fa-plus"></i> Tambah Jadwal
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

            <div class="card mb-4">
                <div class="card-header">
                    <i class="fa fa-clock-o"></i> Jadwal Tetap Mingguan
                </div>
                <div class="card-body">
                    <?php if (empty($schedules)): ?>
                        <div class="alert alert-info">
                            <i class="fa fa-info-circle"></i> Belum ada jadwal. Silakan tambahkan jadwal bimbingan Anda.
                        </div>
                    <?php else: ?>
                        <div class="table-responsive">
                            <table class="table table-hover">
                                <thead>
                                    <tr>
                                        <th width="15%">Hari</th>
                                        <th width="12%">Jam Mulai</th>
                                        <th width="12%">Jam Selesai</th>
                                        <th width="13%">Durasi Slot</th>
                                        <th width="10%">Kuota</th>
                                        <th width="10%">Status</th>
                                        <th width="15%">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php 
                                    // Group by day
                                    $groupedSchedules = [];
                                    foreach ($schedules as $schedule) {
                                        $groupedSchedules[$schedule['day_of_week']][] = $schedule;
                                    }
                                    ksort($groupedSchedules);
                                    
                                    foreach ($groupedSchedules as $dayOfWeek => $daySchedules): 
                                        foreach ($daySchedules as $schedule):
                                    ?>
                                        <tr>
                                            <td>
                                                <strong><?= AvailabilitySchedule::getDayName($schedule['day_of_week']) ?></strong>
                                            </td>
                                            <td><?= date('H:i', strtotime($schedule['start_time'])) ?></td>
                                            <td><?= date('H:i', strtotime($schedule['end_time'])) ?></td>
                                            <td><?= $schedule['slot_duration'] ?> menit</td>
                                            <td>
                                                <span class="badge bg-info"><?= $schedule['max_quota'] ?> mhs</span>
                                            </td>
                                            <td>
                                                <?php if ($schedule['is_active']): ?>
                                                    <span class="badge bg-success">Aktif</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">Nonaktif</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <div class="btn-group btn-group-sm" role="group">
                                                    <a href="<?= base_url('dosen/jadwalForm/' . $schedule['id']) ?>" 
                                                       class="btn btn-outline-primary" title="Edit">
                                                        <i class="fa fa-edit"></i>
                                                    </a>
                                                    
                                                    <form method="POST" action="<?= base_url('dosen/jadwalToggle/' . $schedule['id']) ?>" 
                                                          style="display:inline;" onsubmit="return confirm('Toggle status jadwal ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                        <button type="submit" class="btn btn-outline-warning" title="Toggle Status">
                                                            <i class="fa fa-power-off"></i>
                                                        </button>
                                                    </form>
                                                    
                                                    <form method="POST" action="<?= base_url('dosen/jadwalDelete/' . $schedule['id']) ?>" 
                                                          style="display:inline;" onsubmit="return confirm('Yakin hapus jadwal ini?')">
                                                        <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                                        <button type="submit" class="btn btn-outline-danger" title="Hapus">
                                                            <i class="fa fa-trash"></i>
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php 
                                        endforeach;
                                    endforeach; 
                                    ?>
                                </tbody>
                            </table>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="alert alert-info">
                <h6><i class="fa fa-info-circle"></i> Informasi:</h6>
                <ul class="mb-0">
                    <li>Jadwal ini adalah jadwal tetap mingguan yang berulang setiap minggu</li>
                    <li>Durasi slot adalah lamanya setiap sesi bimbingan (contoh: 30 menit)</li>
                    <li>Kuota adalah maksimal mahasiswa yang bisa booking di jam yang sama</li>
                    <li>Anda bisa nonaktifkan jadwal sementara tanpa menghapus</li>
                    <li>Untuk libur/cuti di tanggal tertentu, gunakan menu <a href="<?= base_url('dosen/blocked') ?>">Tanggal Libur</a></li>
                </ul>
            </div>

        </main>
    </div>
</div>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
