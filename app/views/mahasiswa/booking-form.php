<?php 
// Additional CSS for booking calendar
$additional_css = ['css/booking-calendar.css'];
?>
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

            <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>

            <!-- Booking Info Alert -->
            <div class="alert alert-info d-flex align-items-center">
                <i class="fa fa-info-circle fa-2x me-3"></i>
                <div>
                    <strong>Informasi Booking:</strong> Anda memiliki <strong><?= $pendingCount ?> dari 3</strong> booking aktif.
                    <?php if ($pendingCount >= 3): ?>
                        <span class="text-danger fw-bold">Maksimal booking tercapai! Selesaikan atau batalkan booking sebelumnya.</span>
                    <?php endif; ?>
                </div>
            </div>

            <?php if ($pendingCount < 3): ?>
            <div class="row">
                <!-- Left Column: Calendar & Slots -->
                <div class="col-lg-8">
                    <!-- Step 1: Select Dosen -->
                    <div class="card mb-4">
                        <div class="card-header bg-primary text-white">
                            <i class="fa fa-user-md"></i> Langkah 1: Pilih Dosen Pembimbing
                        </div>
                        <div class="card-body">
                            <select id="dosen_id" class="form-select form-select-lg">
                                <option value="">-- Pilih Dosen Pembimbing --</option>
                                <?php if (!empty($pembimbing['dosen1_id'])): ?>
                                    <option value="<?= $pembimbing['dosen1_id'] ?>">
                                        <?= htmlspecialchars($pembimbing['dosen1_name']) ?> (Pembimbing 1)
                                    </option>
                                <?php endif; ?>
                                <?php if (!empty($pembimbing['dosen2_id'])): ?>
                                    <option value="<?= $pembimbing['dosen2_id'] ?>">
                                        <?= htmlspecialchars($pembimbing['dosen2_name']) ?> (Pembimbing 2)
                                    </option>
                                <?php endif; ?>
                            </select>
                        </div>
                    </div>

                    <!-- Step 2: Calendar -->
                    <div class="card mb-4" id="calendarCard" style="display:none;">
                        <div class="card-header bg-success text-white">
                            <i class="fa fa-calendar"></i> Langkah 2: Pilih Tanggal
                        </div>
                        <div class="card-body position-relative">
                            <!-- Loading Overlay -->
                            <div id="calendarLoading" class="d-none">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2 mb-0">Memuat jadwal...</p>
                            </div>
                            
                            <!-- Calendar Container -->
                            <div id="bookingCalendar"></div>
                            
                            <!-- Legend -->
                            <div class="calendar-legend mt-3">
                                <div class="legend-item">
                                    <span class="legend-color available"></span>
                                    <span>Tersedia</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color blocked"></span>
                                    <span>Libur/Cuti</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color full"></span>
                                    <span>Penuh</span>
                                </div>
                                <div class="legend-item">
                                    <span class="legend-color my-booking"></span>
                                    <span>Booking Saya</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Step 3: Select Slot -->
                    <div class="card mb-4" id="slotsCard" style="display:none;">
                        <div class="card-header bg-info text-white d-flex justify-content-between align-items-center">
                            <span><i class="fa fa-clock-o"></i> Langkah 3: Pilih Waktu</span>
                            <span id="selectedDateDisplay" class="badge bg-light text-dark"></span>
                        </div>
                        <div class="card-body">
                            <div id="slotsLoading" class="text-center py-4" style="display:none;">
                                <div class="spinner-border text-primary" role="status">
                                    <span class="visually-hidden">Loading...</span>
                                </div>
                                <p class="mt-2">Memuat slot yang tersedia...</p>
                            </div>
                            
                            <div id="slotsList" class="row g-3"></div>
                            
                            <div id="slotsEmpty" class="alert alert-warning" style="display:none;">
                                <i class="fa fa-exclamation-triangle fa-2x mb-2"></i>
                                <h5>Tidak ada slot tersedia</h5>
                                <p class="mb-0">Kemungkinan penyebab:</p>
                                <ul class="mb-0">
                                    <li>Dosen belum mengatur jadwal untuk hari ini</li>
                                    <li>Tanggal ini diblokir (libur/cuti)</li>
                                    <li>Semua slot sudah penuh</li>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- Step 4: Form Details -->
                    <div class="card mb-4" id="formCard" style="display:none;">
                        <div class="card-header bg-warning text-dark">
                            <i class="fa fa-edit"></i> Langkah 4: Lengkapi Detail
                        </div>
                        <div class="card-body">
                            <form method="POST" action="<?= base_url('mahasiswa/bookingSave') ?>" id="bookingForm">
                                <input type="hidden" name="csrf_token" value="<?= Security::generateCsrfToken() ?>">
                                <input type="hidden" name="dosen_id" id="form_dosen_id">
                                <input type="hidden" name="appointment_date" id="form_appointment_date">
                                <input type="hidden" name="start_time" id="start_time">
                                <input type="hidden" name="end_time" id="end_time">

                                <!-- Summary -->
                                <div class="alert alert-light border mb-4">
                                    <h6 class="mb-3"><i class="fa fa-check-circle text-success"></i> Ringkasan Booking:</h6>
                                    <div class="row">
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Dosen:</strong> <span id="summary_dosen">-</span></p>
                                            <p class="mb-1"><strong>Tanggal:</strong> <span id="summary_date">-</span></p>
                                        </div>
                                        <div class="col-md-6">
                                            <p class="mb-1"><strong>Waktu:</strong> <span id="summary_time">-</span></p>
                                            <p class="mb-1"><strong>Durasi:</strong> <span id="summary_duration">-</span></p>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label">Topik / Keperluan Bimbingan <span class="text-danger">*</span></label>
                                    <textarea name="topic" id="topic" class="form-control" rows="4" 
                                              placeholder="Jelaskan keperluan bimbingan Anda (misal: Konsultasi Bab 1, Review proposal, dll)" 
                                              required></textarea>
                                    <small class="text-muted">Minimal 10 karakter</small>
                                </div>

                                <div class="d-grid gap-2 d-md-flex justify-content-md-end">
                                    <button type="button" class="btn btn-secondary" id="btnReset">
                                        <i class="fa fa-refresh"></i> Reset
                                    </button>
                                    <button type="submit" class="btn btn-success btn-lg" id="submitBtn" disabled>
                                        <i class="fa fa-paper-plane"></i> Submit Booking
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Info Panel -->
                <div class="col-lg-4">
                    <!-- Dosen Info -->
                    <div class="card bg-light mb-3">
                        <div class="card-header">
                            <i class="fa fa-user-md"></i> Dosen Pembimbing Anda
                        </div>
                        <div class="card-body">
                            <?php if (!empty($pembimbing['dosen1_id'])): ?>
                                <div class="mb-3">
                                    <span class="badge bg-primary mb-2">Pembimbing 1</span>
                                    <h6 class="mb-1"><?= htmlspecialchars($pembimbing['dosen1_name']) ?></h6>
                                    <small class="text-muted d-block">NIDN: <?= $pembimbing['dosen1_nidn'] ?></small>
                                    <?php if (!empty($pembimbing['dosen1_phone'])): ?>
                                        <small class="text-muted"><i class="fa fa-phone"></i> <?= htmlspecialchars($pembimbing['dosen1_phone']) ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>

                            <?php if (!empty($pembimbing['dosen2_id'])): ?>
                                <hr>
                                <div>
                                    <span class="badge bg-secondary mb-2">Pembimbing 2</span>
                                    <h6 class="mb-1"><?= htmlspecialchars($pembimbing['dosen2_name']) ?></h6>
                                    <small class="text-muted d-block">NIDN: <?= $pembimbing['dosen2_nidn'] ?></small>
                                    <?php if (!empty($pembimbing['dosen2_phone'])): ?>
                                        <small class="text-muted"><i class="fa fa-phone"></i> <?= htmlspecialchars($pembimbing['dosen2_phone']) ?></small>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Instructions -->
                    <div class="card">
                        <div class="card-header bg-info text-white">
                            <i class="fa fa-lightbulb-o"></i> Panduan Booking
                        </div>
                        <div class="card-body">
                            <ol class="small mb-0">
                                <li class="mb-2">Pilih dosen pembimbing</li>
                                <li class="mb-2">Klik tanggal yang berwarna <span class="text-success fw-bold">hijau</span> pada kalender</li>
                                <li class="mb-2">Pilih slot waktu yang tersedia</li>
                                <li class="mb-2">Isi topik bimbingan dengan jelas</li>
                                <li class="mb-2">Klik Submit untuk mengirim booking</li>
                            </ol>
                            <hr>
                            <p class="small text-muted mb-0">
                                <i class="fa fa-info-circle"></i> Booking harus dilakukan minimal 1 hari sebelum tanggal bimbingan.
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <?php else: ?>
            <!-- Max booking reached -->
            <div class="alert alert-danger">
                <h4><i class="fa fa-exclamation-triangle"></i> Batas Maksimal Tercapai</h4>
                <p>Anda sudah memiliki 3 booking aktif. Silakan selesaikan atau batalkan booking sebelumnya untuk membuat booking baru.</p>
                <a href="<?= base_url('mahasiswa/appointments') ?>" class="btn btn-danger">
                    <i class="fa fa-list"></i> Lihat Booking Saya
                </a>
            </div>
            <?php endif; ?>

        </main>
    </div>
</div>

<!-- Additional JS -->
<?php $additional_js = ['js/booking-calendar.js']; ?>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let bookingCalendar = null;
    let selectedDosenName = '';
    
    const dosenSelect = document.getElementById('dosen_id');
    const calendarCard = document.getElementById('calendarCard');
    const slotsCard = document.getElementById('slotsCard');
    const formCard = document.getElementById('formCard');
    const submitBtn = document.getElementById('submitBtn');
    const btnReset = document.getElementById('btnReset');
    
    // Dosen selection change
    dosenSelect.addEventListener('change', function() {
        const dosenId = this.value;
        selectedDosenName = this.options[this.selectedIndex].text;
        
        if (!dosenId) {
            calendarCard.style.display = 'none';
            slotsCard.style.display = 'none';
            formCard.style.display = 'none';
            return;
        }
        
        // Show calendar
        calendarCard.style.display = 'block';
        slotsCard.style.display = 'none';
        formCard.style.display = 'none';
        
        // Initialize or update calendar
        if (!bookingCalendar) {
            bookingCalendar = new BookingCalendar({
                elementId: 'bookingCalendar',
                dosenId: dosenId,
                eventsUrl: BASE_URL + 'mahasiswa/getCalendarEvents',
                slotsUrl: BASE_URL + 'mahasiswa/getAvailableSlots',
                onDateSelect: function(date) {
                    slotsCard.style.display = 'block';
                    document.getElementById('form_appointment_date').value = date;
                    
                    // Update summary
                    document.getElementById('summary_dosen').textContent = selectedDosenName;
                    document.getElementById('summary_date').textContent = bookingCalendar.formatDate(date);
                },
                onSlotSelect: function(slot) {
                    formCard.style.display = 'block';
                    document.getElementById('form_dosen_id').value = dosenId;
                    
                    // Update summary
                    document.getElementById('summary_time').textContent = 
                        slot.start_time.substring(0,5) + ' - ' + slot.end_time.substring(0,5);
                    document.getElementById('summary_duration').textContent = slot.duration + ' menit';
                    
                    // Enable submit if topic is filled
                    validateForm();
                }
            });
        } else {
            bookingCalendar.setDosenId(dosenId);
        }
    });
    
    // Topic validation
    const topicInput = document.getElementById('topic');
    if (topicInput) {
        topicInput.addEventListener('input', validateForm);
    }
    
    function validateForm() {
        const topic = document.getElementById('topic').value.trim();
        const startTime = document.getElementById('start_time').value;
        
        submitBtn.disabled = !(topic.length >= 10 && startTime);
    }
    
    // Reset button
    if (btnReset) {
        btnReset.addEventListener('click', function() {
            Swal2.confirm('Apakah Anda yakin ingin reset form?', 'Reset Form')
                .then((result) => {
                    if (result.isConfirmed) {
                        dosenSelect.value = '';
                        calendarCard.style.display = 'none';
                        slotsCard.style.display = 'none';
                        formCard.style.display = 'none';
                        document.getElementById('topic').value = '';
                        document.getElementById('start_time').value = '';
                        document.getElementById('end_time').value = '';
                        submitBtn.disabled = true;
                        
                        if (bookingCalendar) {
                            bookingCalendar.setDosenId(null);
                        }
                        
                        Swal2.toastInfo('Form telah direset');
                    }
                });
        });
    }
    
    // Form submission
    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            const topic = document.getElementById('topic').value.trim();
            if (topic.length < 10) {
                Swal2.warning('Topik bimbingan minimal 10 karakter');
                return;
            }
            
            Swal2.confirm(
                'Pastikan data booking sudah benar. Lanjutkan?',
                'Konfirmasi Booking'
            ).then((result) => {
                if (result.isConfirmed) {
                    Swal2.loading('Memproses booking...');
                    bookingForm.submit();
                }
            });
        });
    }
});
</script>
