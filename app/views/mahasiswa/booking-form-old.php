<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>

<div class="container-fluid">
    <div class="row">
        <?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>
        
        <main class="col-md-9 ms-sm-auto col-lg-10 px-md-4">
            <div class="d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pt-3 pb-2 mb-3 border-bottom">
                <h1 class="h2"><i class="fa fa-calendar-plus-o"></i> Booking Bimbingan</h1>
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

            <div class="alert alert-info">
                <i class="fa fa-info-circle"></i> 
                <strong>Informasi:</strong> Anda memiliki <strong><?= $pendingCount ?> dari 3</strong> booking aktif. 
                <?php if ($pendingCount >= 3): ?>
                    <span class="text-danger">Maksimal booking tercapai!</span>
                <?php endif; ?>
            </div>

            <div class="row">
                <div class="col-md-8">
                    <div class="card">
                        <div class="card-header bg-primary text-white">
                            <i class="fa fa-wpforms"></i> Form Booking Bimbingan
                        </div>
                        <div class="card-body">
                            <form method="POST" action="<?= base_url('mahasiswa/bookingSave') ?>" id="bookingForm">
                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                <input type="hidden" name="start_time" id="start_time">
                                <input type="hidden" name="end_time" id="end_time">

                                <div class="mb-3">
                                    <label class="form-label">Dosen Pembimbing <span class="text-danger">*</span></label>
                                    <select name="dosen_id" id="dosen_id" class="form-select" required>
                                        <option value="">-- Pilih Dosen Pembimbing --</option>
                                        <?php if ($pembimbing['dosen1_id']): ?>
                                            <option value="<?= $pembimbing['dosen1_id'] ?>">
                                                <?= htmlspecialchars($pembimbing['dosen1_name']) ?> (Pembimbing 1)
                                            </option>
                                        <?php endif; ?>
                                        <?php if ($pembimbing['dosen2_id']): ?>
                                            <option value="<?= $pembimbing['dosen2_id'] ?>">
                                                <?= htmlspecialchars($pembimbing['dosen2_name']) ?> (Pembimbing 2)
                                            </option>
                                        <?php endif; ?>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Tanggal Bimbingan <span class="text-danger">*</span></label>
                                    <input type="date" name="appointment_date" id="appointment_date" 
                                           class="form-control" 
                                           min="<?= date('Y-m-d', strtotime('+1 day')) ?>" 
                                           max="<?= date('Y-m-d', strtotime('+30 days')) ?>" 
                                           required>
                                    <small class="text-muted">Booking harus dilakukan minimal 1 hari sebelum tanggal bimbingan (besok: <?= date('d M Y', strtotime('+1 day')) ?>)</small>
                                </div>

                                <div id="slotsContainer" style="display:none;">
                                    <div class="mb-3">
                                        <label class="form-label">Pilih Slot Waktu <span class="text-danger">*</span></label>
                                        <div id="slotsLoading" class="text-center py-3">
                                            <div class="spinner-border text-primary" role="status">
                                                <span class="visually-hidden">Loading...</span>
                                            </div>
                                            <p class="mt-2">Memuat slot yang tersedia...</p>
                                        </div>
                                        <div id="slotsList" class="row g-2"></div>
                                        <div id="slotsEmpty" class="alert alert-warning" style="display:none;">
                                            <i class="fa fa-exclamation-triangle"></i> 
                                            <strong>Tidak ada slot tersedia untuk tanggal ini.</strong>
                                            <br><small>Kemungkinan penyebab:</small>
                                            <ul class="mb-0 small">
                                                <li>Dosen belum mengatur jadwal ketersediaan untuk hari ini</li>
                                                <li>Tanggal ini diblokir oleh dosen (libur/cuti)</li>
                                                <li>Semua slot sudah penuh</li>
                                            </ul>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Topik / Keperluan Bimbingan <span class="text-danger">*</span></label>
                                    <textarea name="topic" class="form-control" rows="4" 
                                              placeholder="Jelaskan keperluan bimbingan Anda (misal: Konsultasi Bab 1, Review proposal, dll)" 
                                              required></textarea>
                                </div>

                                <hr>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <a href="<?= base_url('mahasiswa/appointments') ?>" class="btn btn-secondary">
                                        <i class="fa fa-times"></i> Batal
                                    </a>
                                    <button type="submit" class="btn btn-primary" id="submitBtn" disabled>
                                        <i class="fa fa-paper-plane"></i> Submit Booking
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="card bg-light">
                        <div class="card-header">
                            <i class="fa fa-info-circle"></i> Informasi Dosen Pembimbing
                        </div>
                        <div class="card-body">
                            <?php if ($pembimbing['dosen1_id']): ?>
                                <h6>Pembimbing 1:</h6>
                                <p class="mb-2">
                                    <strong><?= htmlspecialchars($pembimbing['dosen1_name']) ?></strong><br>
                                    <small>NIDN: <?= $pembimbing['dosen1_nidn'] ?></small>
                                    <?php if ($pembimbing['dosen1_phone']): ?>
                                        <br><small><i class="fa fa-phone"></i> <?= htmlspecialchars($pembimbing['dosen1_phone']) ?></small>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>

                            <?php if ($pembimbing['dosen2_id']): ?>
                                <hr>
                                <h6>Pembimbing 2:</h6>
                                <p class="mb-0">
                                    <strong><?= htmlspecialchars($pembimbing['dosen2_name']) ?></strong><br>
                                    <small>NIDN: <?= $pembimbing['dosen2_nidn'] ?></small>
                                    <?php if ($pembimbing['dosen2_phone']): ?>
                                        <br><small><i class="fa fa-phone"></i> <?= htmlspecialchars($pembimbing['dosen2_phone']) ?></small>
                                    <?php endif; ?>
                                </p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="card mt-3">
                        <div class="card-header">
                            <i class="fa fa-lightbulb-o"></i> Tips
                        </div>
                        <div class="card-body small">
                            <ul class="mb-0">
                                <li>Pilih dosen pembimbing terlebih dahulu</li>
                                <li>Tentukan tanggal yang diinginkan</li>
                                <li>Slot waktu akan muncul otomatis</li>
                                <li>Pilih slot yang tersedia (hijau)</li>
                                <li>Jelaskan topik dengan jelas</li>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>

        </main>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const dosenSelect = document.getElementById('dosen_id');
    const dateInput = document.getElementById('appointment_date');
    const slotsContainer = document.getElementById('slotsContainer');
    const slotsLoading = document.getElementById('slotsLoading');
    const slotsList = document.getElementById('slotsList');
    const slotsEmpty = document.getElementById('slotsEmpty');
    const submitBtn = document.getElementById('submitBtn');
    const startTimeInput = document.getElementById('start_time');
    const endTimeInput = document.getElementById('end_time');
    
    let selectedSlot = null;
    
    // Load slots when dosen and date are selected
    function loadSlots() {
        const dosenId = dosenSelect.value;
        const date = dateInput.value;
        
        if (!dosenId || !date) {
            slotsContainer.style.display = 'none';
            submitBtn.disabled = true;
            return;
        }
        
        // Show loading
        slotsContainer.style.display = 'block';
        slotsLoading.style.display = 'block';
        slotsList.innerHTML = '';
        slotsEmpty.style.display = 'none';
        submitBtn.disabled = true;
        selectedSlot = null;
        
        // Fetch slots via AJAX
        fetch(`<?= base_url('mahasiswa/getAvailableSlots') ?>?dosen_id=${dosenId}&date=${date}`)
            .then(response => response.json())
            .then(data => {
                slotsLoading.style.display = 'none';
                
                if (!data.success) {
                    alert(data.message || 'Gagal memuat slot');
                    return;
                }
                
                if (data.slots.length === 0) {
                    slotsEmpty.style.display = 'block';
                    return;
                }
                
                // Display slots
                data.slots.forEach((slot, index) => {
                    const slotDiv = document.createElement('div');
                    slotDiv.className = 'col-md-4 col-6';
                    slotDiv.innerHTML = `
                        <div class="slot-item card border-success" data-index="${index}">
                            <div class="card-body text-center p-2">
                                <strong>${slot.start_time.substring(0,5)}</strong>
                                <br>
                                <small class="text-muted">${slot.duration} menit</small>
                                <br>
                                <small class="badge bg-success">${slot.available_quota} slot</small>
                            </div>
                        </div>
                    `;
                    
                    slotDiv.querySelector('.slot-item').addEventListener('click', function() {
                        // Remove previous selection
                        document.querySelectorAll('.slot-item').forEach(s => {
                            s.classList.remove('border-primary', 'bg-primary', 'text-white');
                            s.classList.add('border-success');
                        });
                        
                        // Select this slot
                        this.classList.remove('border-success');
                        this.classList.add('border-primary', 'bg-primary', 'text-white');
                        
                        selectedSlot = slot;
                        startTimeInput.value = slot.start_time;
                        endTimeInput.value = slot.end_time;
                        submitBtn.disabled = false;
                    });
                    
                    slotsList.appendChild(slotDiv);
                });
            })
            .catch(error => {
                slotsLoading.style.display = 'none';
                console.error('Error:', error);
                alert('Gagal memuat slot. Silakan coba lagi.');
            });
    }
    
    dosenSelect.addEventListener('change', loadSlots);
    dateInput.addEventListener('change', loadSlots);
});
</script>

<style>
.slot-item {
    cursor: pointer;
    transition: all 0.3s;
}
.slot-item:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}
.slot-item.border-primary.bg-primary .text-muted,
.slot-item.border-primary.bg-primary .badge {
    color: white !important;
}
</style>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
