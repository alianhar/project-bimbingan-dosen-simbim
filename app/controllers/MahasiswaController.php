<?php
/**
 * Mahasiswa Controller
 * Handle mahasiswa panel operations
 */

class MahasiswaController extends Controller {
    private $appointmentModel;
    private $mahasiswaId;
    
    public function __construct() {
        $this->requireRole(ROLE_MAHASISWA);
        $this->appointmentModel = $this->model('Appointment');
        
        // Get mahasiswa ID from session
        $user = Session::get('user');
        $this->mahasiswaId = $user['role_id'] ?? null;
    }
    
    /**
     * Mahasiswa Dashboard
     */
    public function dashboard() {
        $userId = Session::getUserId();
        
        // Get upcoming appointments
        $upcomingAppointments = $this->appointmentModel->getUpcoming($userId, ROLE_MAHASISWA, 5);
        
        // Get dosen pembimbing info
        $dosenPembimbing = $this->getDosenPembimbing();
        
        // Get statistics
        $stats = $this->getMahasiswaStatistics();
        
        $data = [
            'title' => 'Dashboard Mahasiswa - ' . APP_NAME,
            'user' => Session::get('user'),
            'upcomingAppointments' => $upcomingAppointments,
            'dosenPembimbing' => $dosenPembimbing,
            'stats' => $stats
        ];
        
        $this->view('mahasiswa/dashboard', $data);
    }
    
    /**
     * Get dosen pembimbing information
     */
    private function getDosenPembimbing() {
        $sql = "SELECT 
                    d1.id as dosen1_id,
                    u1.full_name as dosen1_name,
                    d1.nidn as dosen1_nidn,
                    d1.phone as dosen1_phone,
                    d2.id as dosen2_id,
                    u2.full_name as dosen2_name,
                    d2.nidn as dosen2_nidn,
                    d2.phone as dosen2_phone
                FROM mahasiswa m
                INNER JOIN dosen d1 ON m.dosen_pembimbing_1 = d1.id
                INNER JOIN users u1 ON d1.user_id = u1.id
                LEFT JOIN dosen d2 ON m.dosen_pembimbing_2 = d2.id
                LEFT JOIN users u2 ON d2.user_id = u2.id
                WHERE m.id = :mahasiswa_id";
        
        return $this->appointmentModel->query($sql, [
            ':mahasiswa_id' => $this->mahasiswaId
        ])->fetch();
    }
    
    /**
     * Get mahasiswa statistics
     */
    private function getMahasiswaStatistics() {
        // Total appointments
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE mahasiswa_id = :mahasiswa_id";
        
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $totalAppointments = $result['total'];
        
        // Completed
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE mahasiswa_id = :mahasiswa_id AND status = 'completed'";
        
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $completed = $result['total'];
        
        // Upcoming
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE mahasiswa_id = :mahasiswa_id 
                  AND status IN ('pending', 'confirmed')
                  AND appointment_date >= CURRENT_DATE()";
        
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $upcoming = $result['total'];
        
        // Logbook approved
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE mahasiswa_id = :mahasiswa_id 
                  AND status = 'completed'
                  AND logbook_approved = 1";
        
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $logbookApproved = $result['total'];
        
        return [
            'total_appointments' => $totalAppointments,
            'completed' => $completed,
            'upcoming' => $upcoming,
            'logbook_approved' => $logbookApproved
        ];
    }
    
    /**
     * Get dosen's user_id from dosen table
     */
    private function getDosenUserId($dosenId) {
        try {
            $sql = "SELECT user_id FROM dosen WHERE id = :id";
            $result = $this->appointmentModel->query($sql, [':id' => $dosenId])->fetch();
            return $result ? $result['user_id'] : null;
        } catch (Exception $e) {
            return null;
        }
    }
    
    // ========================================
    // BOOKING MANAGEMENT
    // ========================================
    
    /**
     * Booking form - choose dosen and date
     */
    public function booking() {
        // Get dosen pembimbing
        $pembimbing = $this->getDosenPembimbing();
        
        // Check max pending appointments limit (max 3)
        $pendingCount = $this->appointmentModel->countPendingByMahasiswa($this->mahasiswaId);
        
        if ($pendingCount >= 3) {
            Session::setFlash('error', 'Anda sudah memiliki 3 bimbingan aktif. Harap selesaikan atau batalkan terlebih dahulu.');
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        $data = [
            'title' => 'Booking Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'pembimbing' => $pembimbing,
            'pendingCount' => $pendingCount
        ];
        
        $this->view('mahasiswa/booking-form', $data);
    }
    
    /**
     * AJAX: Get calendar events for FullCalendar
     * Returns: jadwal tersedia, blocked dates, existing bookings
     */
    public function getCalendarEvents() {
        header('Content-Type: application/json');
        
        $dosenId = $_GET['dosen_id'] ?? 0;
        $start = $_GET['start'] ?? date('Y-m-d');
        $end = $_GET['end'] ?? date('Y-m-d', strtotime('+30 days'));
        
        if (!$dosenId) {
            echo json_encode(['success' => false, 'message' => 'Dosen ID diperlukan']);
            exit;
        }
        
        // Verify dosen is pembimbing
        $pembimbing = $this->getDosenPembimbing();
        if ($dosenId != $pembimbing['dosen1_id'] && $dosenId != $pembimbing['dosen2_id']) {
            echo json_encode(['success' => false, 'message' => 'Anda hanya bisa melihat jadwal dosen pembimbing']);
            exit;
        }
        
        $events = [];
        $scheduleModel = new AvailabilitySchedule();
        $blockedModel = new BlockedDate();
        
        // Get dosen schedules (jadwal mingguan)
        $schedules = $scheduleModel->getActiveByDosenId($dosenId);
        
        // Get blocked dates
        $blockedDates = $blockedModel->getBlockedDatesInRange($dosenId, $start, $end);
        
        // Generate dates in range
        $currentDate = new DateTime($start);
        $endDate = new DateTime($end);
        $tomorrow = new DateTime(date('Y-m-d', strtotime('+1 day')));
        
        while ($currentDate <= $endDate) {
            $dateStr = $currentDate->format('Y-m-d');
            $dayOfWeek = (int)$currentDate->format('w'); // 0=Sunday
            
            // Skip past dates
            if ($currentDate < $tomorrow) {
                $currentDate->modify('+1 day');
                continue;
            }
            
            // Check if blocked
            if (in_array($dateStr, $blockedDates)) {
                // Get reason
                $blockedInfo = $blockedModel->getOne(['dosen_id' => $dosenId, 'blocked_date' => $dateStr]);
                $events[] = [
                    'id' => 'blocked_' . $dateStr,
                    'title' => '🚫 Libur',
                    'start' => $dateStr,
                    'allDay' => true,
                    'type' => 'blocked',
                    'reason' => $blockedInfo['reason'] ?? null
                ];
                $currentDate->modify('+1 day');
                continue;
            }
            
            // Check if dosen has schedule for this day
            $daySchedules = array_filter($schedules, function($s) use ($dayOfWeek) {
                return (int)$s['day_of_week'] === $dayOfWeek;
            });
            
            if (!empty($daySchedules)) {
                // Calculate available slots
                $slots = $this->appointmentModel->getAvailableSlots($dosenId, $dateStr);
                $totalSlots = count($slots);
                $availableSlots = array_filter($slots, function($s) {
                    return $s['available_quota'] > 0;
                });
                $availableCount = count($availableSlots);
                
                if ($totalSlots > 0) {
                    if ($availableCount > 0) {
                        $events[] = [
                            'id' => 'avail_' . $dateStr,
                            'title' => "✓ {$availableCount} slot",
                            'start' => $dateStr,
                            'allDay' => true,
                            'type' => 'available',
                            'quota' => $availableCount,
                            'slots' => $slots
                        ];
                    } else {
                        $events[] = [
                            'id' => 'full_' . $dateStr,
                            'title' => '✗ Penuh',
                            'start' => $dateStr,
                            'allDay' => true,
                            'type' => 'full'
                        ];
                    }
                }
            }
            
            $currentDate->modify('+1 day');
        }
        
        // Add mahasiswa's own bookings
        $myBookings = $this->appointmentModel->getByMahasiswaId($this->mahasiswaId);
        foreach ($myBookings as $booking) {
            if ($booking['dosen_id'] == $dosenId && 
                $booking['appointment_date'] >= $start && 
                $booking['appointment_date'] <= $end &&
                in_array($booking['status'], ['pending', 'confirmed'])) {
                
                $events[] = [
                    'id' => 'my_' . $booking['id'],
                    'title' => '📅 ' . date('H:i', strtotime($booking['start_time'])),
                    'start' => $booking['appointment_date'] . 'T' . $booking['start_time'],
                    'end' => $booking['appointment_date'] . 'T' . $booking['end_time'],
                    'allDay' => false,
                    'type' => 'my-booking',
                    'time' => date('H:i', strtotime($booking['start_time'])) . ' - ' . date('H:i', strtotime($booking['end_time']))
                ];
            }
        }
        
        echo json_encode([
            'success' => true,
            'events' => $events
        ]);
        exit;
    }
    
    /**
     * AJAX: Get available slots for specific date
     */
    public function getAvailableSlots() {
        header('Content-Type: application/json');
        
        $dosenId = $_GET['dosen_id'] ?? 0;
        $date = $_GET['date'] ?? '';
        
        if (!$dosenId || !$date) {
            echo json_encode(['success' => false, 'message' => 'Parameter tidak lengkap']);
            exit;
        }
        
        // Verify dosen is pembimbing
        $pembimbing = $this->getDosenPembimbing();
        if ($dosenId != $pembimbing['dosen1_id'] && $dosenId != $pembimbing['dosen2_id']) {
            echo json_encode(['success' => false, 'message' => 'Anda hanya bisa booking dengan dosen pembimbing']);
            exit;
        }
        
        // Validate date (must be at least H-1, max 30 days)
        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $maxDate = date('Y-m-d', strtotime('+30 days'));
        
        if ($date < $tomorrow) {
            echo json_encode(['success' => false, 'message' => 'Booking harus dilakukan minimal 1 hari sebelum tanggal bimbingan. Tanggal paling awal yang bisa dipilih: ' . date('d M Y', strtotime('+1 day'))]);
            exit;
        }
        
        if ($date > $maxDate) {
            echo json_encode(['success' => false, 'message' => 'Booking maksimal 30 hari ke depan']);
            exit;
        }
        
        // Get available slots
        $slots = $this->appointmentModel->getAvailableSlots($dosenId, $date);
        
        echo json_encode([
            'success' => true,
            'slots' => $slots
        ]);
        exit;
    }
    
    /**
     * Save booking
     */
    public function bookingSave() {
        if (!$this->isPost()) {
            $this->redirect('mahasiswa/booking');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        // Check max pending limit again
        $pendingCount = $this->appointmentModel->countPendingByMahasiswa($this->mahasiswaId);
        if ($pendingCount >= 3) {
            Session::setFlash('error', 'Anda sudah memiliki 3 bimbingan aktif');
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        // Validate
        $errors = [];
        
        $dosenId = $_POST['dosen_id'] ?? 0;
        $date = $_POST['appointment_date'] ?? '';
        $startTime = $_POST['start_time'] ?? '';
        $endTime = $_POST['end_time'] ?? '';
        $topic = trim($_POST['topic'] ?? '');
        
        if (!$dosenId) {
            $errors[] = 'Dosen pembimbing harus dipilih';
        }
        
        if (empty($date)) {
            $errors[] = 'Tanggal harus dipilih';
        }
        
        if (empty($startTime)) {
            $errors[] = 'Jam mulai harus dipilih';
        }
        
        if (empty($endTime)) {
            $errors[] = 'Jam selesai harus dipilih';
        }
        
        if (empty($topic)) {
            $errors[] = 'Topik/keperluan bimbingan harus diisi';
        }
        
        // Verify dosen is pembimbing
        $pembimbing = $this->getDosenPembimbing();
        if ($dosenId != $pembimbing['dosen1_id'] && $dosenId != $pembimbing['dosen2_id']) {
            $errors[] = 'Anda hanya bisa booking dengan dosen pembimbing';
        }
        
        // Validate date range
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $maxDate = date('Y-m-d', strtotime('+30 days'));
        
        if ($date < $tomorrow) {
            $errors[] = 'Booking minimal H-1 sebelum tanggal bimbingan';
        }
        
        if ($date > $maxDate) {
            $errors[] = 'Booking maksimal 30 hari ke depan';
        }
        
        if (!empty($errors)) {
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirect('mahasiswa/booking');
            return;
        }
        
        // Create appointment
        $appointmentData = [
            'mahasiswa_id' => $this->mahasiswaId,
            'dosen_id' => $dosenId,
            'appointment_date' => $date,
            'start_time' => $startTime,
            'end_time' => $endTime,
            'topic' => $topic
        ];
        
        $appointmentId = $this->appointmentModel->createAppointment($appointmentData);
        
        if ($appointmentId) {
            Activity::log('create_booking', "Mahasiswa booking bimbingan ID: {$appointmentId}");
            
            // Check if auto-approved
            $appointment = $this->appointmentModel->find($appointmentId);
            if ($appointment['status'] === 'confirmed') {
                Session::setFlash('success', 'Booking berhasil dan langsung dikonfirmasi!');
            } else {
                Session::setFlash('success', 'Booking berhasil! Menunggu persetujuan dosen.');
            }
            
            // Send notification to dosen
            // Get dosen's user_id from dosen table
            $dosenUser = $this->getDosenUserId($dosenId);
            if ($dosenUser) {
                Notification::notifyNewBooking(
                    $appointmentId,
                    $dosenUser,
                    Session::getUserName(),
                    $date,
                    $startTime
                );
            }
            
            $this->redirect('mahasiswa/appointments');
        } else {
            Session::setFlash('error', 'Gagal booking. Slot mungkin sudah penuh atau ada jadwal yang bentrok.');
            $this->redirect('mahasiswa/booking');
        }
    }
    
    // ========================================
    // APPOINTMENTS LIST & DETAIL
    // ========================================
    
    /**
     * List my appointments
     */
    public function appointments() {
        $status = $_GET['status'] ?? 'all';
        
        $sql = "SELECT 
                    a.*,
                    u.full_name as dosen_name,
                    d.nidn
                FROM appointments a
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.mahasiswa_id = :mahasiswa_id";
        
        if ($status !== 'all') {
            $sql .= " AND a.status = :status";
        }
        
        $sql .= " ORDER BY a.appointment_date DESC, a.start_time DESC";
        
        $params = [':mahasiswa_id' => $this->mahasiswaId];
        if ($status !== 'all') {
            $params[':status'] = $status;
        }
        
        $appointments = $this->appointmentModel->query($sql, $params)->fetchAll();
        
        $data = [
            'title' => 'Riwayat Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'appointments' => $appointments,
            'currentStatus' => $status
        ];
        
        $this->view('mahasiswa/appointments-list', $data);
    }
    
    /**
     * View appointment detail
     */
    public function appointmentDetail($id) {
        $appointment = $this->appointmentModel->getWithDetails($id);
        
        if (!$appointment || $appointment['mahasiswa_id'] != $this->mahasiswaId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        $data = [
            'title' => 'Detail Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'appointment' => $appointment
        ];
        
        $this->view('mahasiswa/appointment-detail', $data);
    }
    
    /**
     * Cancel appointment
     */
    public function appointmentCancel($id) {
        if (!$this->isPost()) {
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['mahasiswa_id'] != $this->mahasiswaId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        // Can only cancel pending or confirmed appointments
        if (!in_array($appointment['status'], ['pending', 'confirmed'])) {
            Session::setFlash('error', 'Bimbingan tidak dapat dibatalkan');
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        $reason = $_POST['reason'] ?? 'Dibatalkan oleh mahasiswa';
        
        if ($this->appointmentModel->updateStatus($id, 'cancelled', $reason)) {
            Activity::log('cancel_appointment', "Mahasiswa cancel bimbingan ID: {$id}");
            Session::setFlash('success', 'Bimbingan berhasil dibatalkan');
            
            // TODO: Send notification to dosen
        } else {
            Session::setFlash('error', 'Gagal membatalkan bimbingan');
        }
        
        $this->redirect('mahasiswa/appointments');
    }
    
    // ========================================
    // LOGBOOK MANAGEMENT
    // ========================================
    
    /**
     * Logbook list page
     */
    public function logbook() {
        $status = $_GET['status'] ?? 'all';
        $dosenFilter = $_GET['dosen'] ?? '';
        
        // Get all completed appointments for logbook
        $sql = "SELECT 
                    a.*,
                    u.full_name as dosen_name,
                    d.nidn
                FROM appointments a
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.mahasiswa_id = :mahasiswa_id
                  AND a.status = 'completed'";
        
        // Filter by dosen
        if ($dosenFilter) {
            $sql .= " AND a.dosen_id = :dosen_id";
        }
        
        // Filter by logbook status
        switch ($status) {
            case 'pending':
                $sql .= " AND (a.logbook_notes IS NULL OR a.logbook_notes = '')";
                break;
            case 'waiting':
                $sql .= " AND a.logbook_notes IS NOT NULL AND a.logbook_notes != '' 
                          AND (a.logbook_feedback IS NULL OR a.logbook_feedback = '') 
                          AND a.logbook_approved = 0";
                break;
            case 'approved':
                $sql .= " AND a.logbook_approved = 1";
                break;
            case 'revision':
                $sql .= " AND a.logbook_notes IS NOT NULL AND a.logbook_notes != '' 
                          AND a.logbook_feedback IS NOT NULL AND a.logbook_feedback != ''
                          AND a.logbook_approved = 0";
                break;
        }
        
        $sql .= " ORDER BY a.appointment_date DESC";
        
        $params = [':mahasiswa_id' => $this->mahasiswaId];
        if ($dosenFilter) {
            $params[':dosen_id'] = $dosenFilter;
        }
        
        $logbooks = $this->appointmentModel->query($sql, $params)->fetchAll();
        
        // Get logbook statistics
        $stats = $this->getLogbookStatistics();
        
        // Get pembimbing info
        $pembimbing = $this->getDosenPembimbing();
        
        $data = [
            'title' => 'Logbook Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'logbooks' => $logbooks,
            'stats' => $stats,
            'pembimbing' => $pembimbing,
            'currentStatus' => $status,
            'currentDosen' => $dosenFilter
        ];
        
        $this->view('mahasiswa/logbook-list', $data);
    }
    
    /**
     * Get logbook statistics
     */
    private function getLogbookStatistics() {
        // Total completed
        $sql = "SELECT COUNT(*) as total FROM appointments 
                WHERE mahasiswa_id = :mahasiswa_id AND status = 'completed'";
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $total = $result['total'];
        
        // Belum diisi
        $sql = "SELECT COUNT(*) as total FROM appointments 
                WHERE mahasiswa_id = :mahasiswa_id AND status = 'completed' 
                  AND (logbook_notes IS NULL OR logbook_notes = '')";
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $pending = $result['total'];
        
        // Menunggu feedback
        $sql = "SELECT COUNT(*) as total FROM appointments 
                WHERE mahasiswa_id = :mahasiswa_id AND status = 'completed' 
                  AND logbook_notes IS NOT NULL AND logbook_notes != ''
                  AND (logbook_feedback IS NULL OR logbook_feedback = '') 
                  AND logbook_approved = 0";
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $waiting = $result['total'];
        
        // Disetujui
        $sql = "SELECT COUNT(*) as total FROM appointments 
                WHERE mahasiswa_id = :mahasiswa_id AND status = 'completed' AND logbook_approved = 1";
        $result = $this->appointmentModel->query($sql, [':mahasiswa_id' => $this->mahasiswaId])->fetch();
        $approved = $result['total'];
        
        return [
            'total' => $total,
            'pending' => $pending,
            'waiting' => $waiting,
            'approved' => $approved
        ];
    }
    
    /**
     * Input/update logbook
     */
    public function logbookSave($id) {
        if (!$this->isPost()) {
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['mahasiswa_id'] != $this->mahasiswaId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('mahasiswa/appointments');
            return;
        }
        
        // Can only add logbook for completed appointments
        if ($appointment['status'] !== 'completed') {
            Session::setFlash('error', 'Logbook hanya bisa diisi untuk bimbingan yang sudah selesai');
            $this->redirect('mahasiswa/appointmentDetail/' . $id);
            return;
        }
        
        $notes = trim($_POST['logbook_notes'] ?? '');
        
        if (empty($notes)) {
            Session::setFlash('error', 'Catatan logbook harus diisi');
            $this->redirect('mahasiswa/appointmentDetail/' . $id);
            return;
        }
        
        // Handle file upload
        $fileAttachment = false; // false = don't change existing file
        
        if (isset($_FILES['file_attachment']) && $_FILES['file_attachment']['error'] !== UPLOAD_ERR_NO_FILE) {
            require_once HELPER_PATH . '/FileUpload.php';
            
            $uploadResult = FileUpload::upload(
                $_FILES['file_attachment'],
                LOGBOOK_PATH,
                [
                    'prefix' => 'logbook_' . $id . '_',
                    'allowed_extensions' => ['pdf', 'jpg', 'jpeg', 'png'],
                    'allowed_mimes' => [
                        'application/pdf',
                        'image/jpeg',
                        'image/png'
                    ]
                ]
            );
            
            if ($uploadResult === false) {
                Session::setFlash('error', FileUpload::getError());
                $this->redirect('mahasiswa/appointmentDetail/' . $id);
                return;
            }
            
            // Delete old file if exists
            if ($appointment['file_attachment']) {
                $oldFilePath = UPLOAD_PATH . '/' . $appointment['file_attachment'];
                if (file_exists($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
            
            $fileAttachment = $uploadResult['relative_path'];
        }
        
        // Handle file deletion if requested
        if (isset($_POST['delete_file']) && $_POST['delete_file'] === '1') {
            if ($appointment['file_attachment']) {
                $oldFilePath = UPLOAD_PATH . '/' . $appointment['file_attachment'];
                if (file_exists($oldFilePath)) {
                    @unlink($oldFilePath);
                }
            }
            $fileAttachment = null;
        }
        
        if ($this->appointmentModel->updateLogbook($id, $notes, $fileAttachment)) {
            Activity::log('update_logbook', "Mahasiswa update logbook ID: {$id}");
            Session::setFlash('success', 'Logbook berhasil disimpan');
            
            // Send notification to dosen
            $dosenUser = $this->getDosenUserId($appointment['dosen_id']);
            if ($dosenUser) {
                // Check if this is new logbook or update
                $isNew = empty($appointment['logbook_notes']);
                if ($isNew) {
                    Notification::notifyLogbookSubmitted(
                        $id,
                        $dosenUser,
                        Session::getUserName()
                    );
                } else {
                    Notification::notifyLogbookUpdated(
                        $id,
                        $dosenUser,
                        Session::getUserName()
                    );
                }
            }
        } else {
            Session::setFlash('error', 'Gagal menyimpan logbook');
        }
        
        $this->redirect('mahasiswa/appointmentDetail/' . $id);
    }
    
    /**
     * Download logbook attachment
     */
    public function downloadLogbookFile($id) {
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['mahasiswa_id'] != $this->mahasiswaId) {
            Session::setFlash('error', 'File tidak ditemukan');
            $this->redirect('mahasiswa/logbook');
            return;
        }
        
        if (!$appointment['file_attachment']) {
            Session::setFlash('error', 'Tidak ada file lampiran');
            $this->redirect('mahasiswa/appointmentDetail/' . $id);
            return;
        }
        
        $filePath = UPLOAD_PATH . '/' . $appointment['file_attachment'];
        
        if (!file_exists($filePath)) {
            Session::setFlash('error', 'File tidak ditemukan di server');
            $this->redirect('mahasiswa/appointmentDetail/' . $id);
            return;
        }
        
        // Get file info
        $filename = basename($appointment['file_attachment']);
        $mimeType = mime_content_type($filePath);
        
        // Send file to browser for download
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
    
    /**
     * View logbook file inline
     */
    public function viewLogbookFile($id) {
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['mahasiswa_id'] != $this->mahasiswaId) {
            Session::setFlash('error', 'File tidak ditemukan');
            $this->redirect('mahasiswa/logbook');
            return;
        }
        
        if (!$appointment['file_attachment']) {
            Session::setFlash('error', 'Tidak ada file lampiran');
            $this->redirect('mahasiswa/appointmentDetail/' . $id);
            return;
        }
        
        $filePath = UPLOAD_PATH . '/' . $appointment['file_attachment'];
        
        if (!file_exists($filePath)) {
            Session::setFlash('error', 'File tidak ditemukan di server');
            $this->redirect('mahasiswa/appointmentDetail/' . $id);
            return;
        }
        
        // Get file info
        $filename = basename($appointment['file_attachment']);
        $mimeType = mime_content_type($filePath);
        
        // Send file to browser for inline viewing
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
}
