<?php require_once APP_PATH . '/views/layouts/header.php'; ?>
<?php require_once APP_PATH . '/views/layouts/navbar.php'; ?>
<?php require_once APP_PATH . '/views/layouts/sidebar.php'; ?>

<!-- Main Content -->
<main class="main-content">
    <!-- Page Header -->
    <div class="page-header">
        <h1><i class="fa fa-calendar"></i> Kalender Jadwal</h1>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="<?= base_url('dosen/dashboard') ?>">Dashboard</a></li>
                <li class="breadcrumb-item active">Kalender</li>
            </ol>
        </nav>
    </div>
    
    <!-- Flash Messages -->
    <?php require_once APP_PATH . '/views/layouts/flash-messages.php'; ?>
    
    <!-- Legend -->
    <div class="card mb-3">
        <div class="card-body py-2">
            <div class="d-flex flex-wrap gap-3">
                <span><span class="badge bg-warning">&nbsp;</span> Pending</span>
                <span><span class="badge bg-primary">&nbsp;</span> Confirmed</span>
                <span><span class="badge bg-success">&nbsp;</span> Completed</span>
                <span><span class="badge bg-danger">&nbsp;</span> Cancelled</span>
            </div>
        </div>
    </div>
    
    <!-- Calendar -->
    <div class="card">
        <div class="card-body">
            <div id="calendar"></div>
        </div>
    </div>
    
    <!-- Appointment Detail Modal -->
    <div class="modal fade" id="appointmentModal" tabindex="-1">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fa fa-calendar"></i> Detail Bimbingan</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body" id="appointmentDetail">
                    <div class="text-center py-4">
                        <i class="fa fa-spinner fa-spin fa-2x"></i>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Tutup</button>
                    <a href="#" id="btnViewDetail" class="btn btn-primary">
                        <i class="fa fa-eye"></i> Lihat Detail
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<!-- FullCalendar CSS -->
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.css" rel="stylesheet">

<!-- FullCalendar JS -->
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.8/index.global.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const calendarEl = document.getElementById('calendar');
    
    const statusColors = {
        'pending': '#ffc107',
        'confirmed': '#0d6efd',
        'completed': '#198754',
        'cancelled': '#dc3545'
    };
    
    const calendar = new FullCalendar.Calendar(calendarEl, {
        initialView: 'dayGridMonth',
        headerToolbar: {
            left: 'prev,next today',
            center: 'title',
            right: 'dayGridMonth,timeGridWeek,listWeek'
        },
        locale: 'id',
        buttonText: {
            today: 'Hari Ini',
            month: 'Bulan',
            week: 'Minggu',
            list: 'Daftar'
        },
        events: function(info, successCallback, failureCallback) {
            fetch('<?= base_url('dosen/calendarEvents') ?>?start=' + info.startStr + '&end=' + info.endStr)
                .then(response => response.json())
                .then(data => {
                    const events = data.map(apt => ({
                        id: apt.id,
                        title: apt.mahasiswa_name + ' - ' + apt.topic.substring(0, 20),
                        start: apt.appointment_date + 'T' + apt.start_time,
                        end: apt.appointment_date + 'T' + apt.end_time,
                        backgroundColor: statusColors[apt.status] || '#6c757d',
                        borderColor: statusColors[apt.status] || '#6c757d',
                        extendedProps: apt
                    }));
                    successCallback(events);
                })
                .catch(error => {
                    console.error('Error fetching events:', error);
                    failureCallback(error);
                });
        },
        eventClick: function(info) {
            const apt = info.event.extendedProps;
            const modal = new bootstrap.Modal(document.getElementById('appointmentModal'));
            
            document.getElementById('appointmentDetail').innerHTML = `
                <table class="table table-sm table-borderless">
                    <tr>
                        <td width="120"><strong>Mahasiswa</strong></td>
                        <td>${apt.mahasiswa_name}</td>
                    </tr>
                    <tr>
                        <td><strong>NIM</strong></td>
                        <td>${apt.nim}</td>
                    </tr>
                    <tr>
                        <td><strong>Tanggal</strong></td>
                        <td>${apt.appointment_date}</td>
                    </tr>
                    <tr>
                        <td><strong>Waktu</strong></td>
                        <td>${apt.start_time} - ${apt.end_time}</td>
                    </tr>
                    <tr>
                        <td><strong>Topik</strong></td>
                        <td>${apt.topic}</td>
                    </tr>
                    <tr>
                        <td><strong>Status</strong></td>
                        <td><span class="badge" style="background-color: ${statusColors[apt.status]}">${apt.status.charAt(0).toUpperCase() + apt.status.slice(1)}</span></td>
                    </tr>
                </table>
            `;
            
            document.getElementById('btnViewDetail').href = '<?= base_url('dosen/appointmentDetail/') ?>' + apt.id;
            
            modal.show();
        },
        eventDidMount: function(info) {
            info.el.style.cursor = 'pointer';
        }
    });
    
    calendar.render();
});
</script>

<?php require_once APP_PATH . '/views/layouts/footer.php'; ?>
