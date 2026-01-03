<?php
/**
 * Dosen Controller
 * Handle dosen panel operations
 */

class DosenController extends Controller {
    private $appointmentModel;
    private $dosenId;
    
    public function __construct() {
        $this->requireRole(ROLE_DOSEN);
        $this->appointmentModel = $this->model('Appointment');
        
        // Get dosen ID from session
        $user = Session::get('user');
        $this->dosenId = $user['role_id'] ?? null;
    }
    
    /**
     * Dosen Dashboard
     */
    public function dashboard() {
        $userId = Session::getUserId();
        
        // Get upcoming appointments
        $upcomingAppointments = $this->appointmentModel->getUpcoming($userId, ROLE_DOSEN, 5);
        
        // Get today's appointments
        $todayAppointments = $this->getTodayAppointments();
        
        // Get statistics
        $stats = $this->getDosenStatistics();
        
        $data = [
            'title' => 'Dashboard Dosen - ' . APP_NAME,
            'user' => Session::get('user'),
            'upcomingAppointments' => $upcomingAppointments,
            'todayAppointments' => $todayAppointments,
            'stats' => $stats
        ];
        
        $this->view('dosen/dashboard', $data);
    }
    
    /**
     * Get today's appointments
     */
    private function getTodayAppointments() {
        $today = date('Y-m-d');
        
        $sql = "SELECT 
                    a.*,
                    u.full_name as mahasiswa_name,
                    m.nim
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.dosen_id = :dosen_id
                  AND a.appointment_date = :today
                  AND a.status IN ('confirmed', 'pending')
                ORDER BY a.start_time ASC";
        
        return $this->appointmentModel->query($sql, [
            ':dosen_id' => $this->dosenId,
            ':today' => $today
        ])->fetchAll();
    }
    
    /**
     * Get dosen statistics
     */
    private function getDosenStatistics() {
        // Total mahasiswa bimbingan
        $sql = "SELECT COUNT(DISTINCT id) as total
                FROM mahasiswa
                WHERE dosen_pembimbing_1 = :dosen_id_1 
                   OR dosen_pembimbing_2 = :dosen_id_2";
        
        $result = $this->appointmentModel->query($sql, [
            ':dosen_id_1' => $this->dosenId,
            ':dosen_id_2' => $this->dosenId
        ])->fetch();
        $totalMahasiswa = $result['total'];
        
        // Pending appointments
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE dosen_id = :dosen_id AND status = 'pending'";
        
        $result = $this->appointmentModel->query($sql, [':dosen_id' => $this->dosenId])->fetch();
        $pendingAppointments = $result['total'];
        
        // Completed this month
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE dosen_id = :dosen_id 
                  AND status = 'completed'
                  AND MONTH(appointment_date) = MONTH(CURRENT_DATE())
                  AND YEAR(appointment_date) = YEAR(CURRENT_DATE())";
        
        $result = $this->appointmentModel->query($sql, [':dosen_id' => $this->dosenId])->fetch();
        $completedThisMonth = $result['total'];
        
        // Pending logbook approval
        $sql = "SELECT COUNT(*) as total
                FROM appointments
                WHERE dosen_id = :dosen_id 
                  AND status = 'completed'
                  AND logbook_approved = 0
                  AND logbook_notes IS NOT NULL";
        
        $result = $this->appointmentModel->query($sql, [':dosen_id' => $this->dosenId])->fetch();
        $pendingLogbook = $result['total'];
        
        return [
            'total_mahasiswa' => $totalMahasiswa,
            'pending_appointments' => $pendingAppointments,
            'completed_this_month' => $completedThisMonth,
            'pending_logbook' => $pendingLogbook
        ];
    }
    
    /**
     * Get mahasiswa's user_id from mahasiswa table
     */
    private function getMahasiswaUserId($mahasiswaId) {
        try {
            $sql = "SELECT user_id FROM mahasiswa WHERE id = :id";
            $result = $this->appointmentModel->query($sql, [':id' => $mahasiswaId])->fetch();
            return $result ? $result['user_id'] : null;
        } catch (Exception $e) {
            return null;
        }
    }
    
    // ========================================
    // JADWAL MANAGEMENT
    // ========================================
    
    /**
     * List availability schedules
     */
    public function jadwal() {
        $scheduleModel = $this->model('AvailabilitySchedule');
        $schedules = $scheduleModel->getByDosenId($this->dosenId);
        
        $data = [
            'title' => 'Kelola Jadwal - ' . APP_NAME,
            'user' => Session::get('user'),
            'schedules' => $schedules
        ];
        
        $this->view('dosen/jadwal-list', $data);
    }
    
    /**
     * Add/Edit schedule form
     */
    public function jadwalForm($id = null) {
        $scheduleModel = $this->model('AvailabilitySchedule');
        $schedule = null;
        
        if ($id) {
            $schedule = $scheduleModel->find($id);
            
            // Verify ownership
            if (!$schedule || $schedule['dosen_id'] != $this->dosenId) {
                Session::setFlash('error', 'Jadwal tidak ditemukan atau Anda tidak memiliki akses');
                $this->redirect('dosen/jadwal');
                return;
            }
        }
        
        $data = [
            'title' => ($id ? 'Edit' : 'Tambah') . ' Jadwal - ' . APP_NAME,
            'user' => Session::get('user'),
            'schedule' => $schedule,
            'slotDurations' => AvailabilitySchedule::getSlotDurations()
        ];
        
        $this->view('dosen/jadwal-form', $data);
    }
    
    /**
     * Save schedule (add/edit)
     */
    public function jadwalSave() {
        if (!$this->isPost()) {
            $this->redirect('dosen/jadwal');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $scheduleModel = $this->model('AvailabilitySchedule');
        $id = $_POST['id'] ?? null;
        
        // Validate
        $errors = [];
        
        if (empty($_POST['day_of_week']) && $_POST['day_of_week'] !== '0') {
            $errors[] = 'Hari harus dipilih';
        }
        
        if (empty($_POST['start_time'])) {
            $errors[] = 'Jam mulai harus diisi';
        }
        
        if (empty($_POST['end_time'])) {
            $errors[] = 'Jam selesai harus diisi';
        }
        
        if (!empty($_POST['start_time']) && !empty($_POST['end_time'])) {
            if ($_POST['start_time'] >= $_POST['end_time']) {
                $errors[] = 'Jam selesai harus lebih besar dari jam mulai';
            }
        }
        
        if (empty($_POST['slot_duration'])) {
            $errors[] = 'Durasi slot harus dipilih';
        }
        
        if (empty($_POST['max_quota'])) {
            $errors[] = 'Kuota maksimal harus diisi';
        }
        
        if (!empty($errors)) {
            Session::setFlash('error', implode('<br>', $errors));
            $this->redirect('dosen/jadwalForm/' . ($id ?? ''));
            return;
        }
        
        $data = [
            'dosen_id' => $this->dosenId,
            'day_of_week' => (int)$_POST['day_of_week'],
            'start_time' => $_POST['start_time'],
            'end_time' => $_POST['end_time'],
            'slot_duration' => (int)$_POST['slot_duration'],
            'max_quota' => (int)$_POST['max_quota'],
            'is_active' => isset($_POST['is_active']) ? 1 : 0
        ];
        
        if ($id) {
            // Update
            if ($scheduleModel->update($id, $data)) {
                Activity::log('update_schedule', "Dosen mengupdate jadwal ID: {$id}");
                Session::setFlash('success', 'Jadwal berhasil diupdate');
            } else {
                Session::setFlash('error', 'Gagal update jadwal. Mungkin ada jadwal yang bentrok.');
            }
        } else {
            // Create
            $newId = $scheduleModel->create($data);
            if ($newId) {
                Activity::log('create_schedule', "Dosen menambahkan jadwal baru ID: {$newId}");
                Session::setFlash('success', 'Jadwal berhasil ditambahkan');
            } else {
                Session::setFlash('error', 'Gagal menambahkan jadwal. Mungkin ada jadwal yang bentrok.');
            }
        }
        
        $this->redirect('dosen/jadwal');
    }
    
    /**
     * Toggle schedule active status
     */
    public function jadwalToggle($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/jadwal');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $scheduleModel = $this->model('AvailabilitySchedule');
        $schedule = $scheduleModel->find($id);
        
        // Verify ownership
        if (!$schedule || $schedule['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Jadwal tidak ditemukan');
            $this->redirect('dosen/jadwal');
            return;
        }
        
        if ($scheduleModel->toggleActive($id)) {
            Activity::log('toggle_schedule', "Dosen toggle jadwal ID: {$id}");
            Session::setFlash('success', 'Status jadwal berhasil diubah');
        } else {
            Session::setFlash('error', 'Gagal mengubah status jadwal');
        }
        
        $this->redirect('dosen/jadwal');
    }
    
    /**
     * Delete schedule
     */
    public function jadwalDelete($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/jadwal');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $scheduleModel = $this->model('AvailabilitySchedule');
        $schedule = $scheduleModel->find($id);
        
        // Verify ownership
        if (!$schedule || $schedule['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Jadwal tidak ditemukan');
            $this->redirect('dosen/jadwal');
            return;
        }
        
        if ($scheduleModel->delete($id)) {
            Activity::log('delete_schedule', "Dosen menghapus jadwal ID: {$id}");
            Session::setFlash('success', 'Jadwal berhasil dihapus');
        } else {
            Session::setFlash('error', 'Gagal menghapus jadwal');
        }
        
        $this->redirect('dosen/jadwal');
    }
    
    // ========================================
    // BLOCKED DATES MANAGEMENT
    // ========================================
    
    /**
     * List blocked dates
     */
    public function blocked() {
        $blockedModel = $this->model('BlockedDate');
        $blockedDates = $blockedModel->getByDosenId($this->dosenId, true); // Future only
        
        $data = [
            'title' => 'Tanggal Libur/Cuti - ' . APP_NAME,
            'user' => Session::get('user'),
            'blockedDates' => $blockedDates
        ];
        
        $this->view('dosen/blocked-dates', $data);
    }
    
    /**
     * Add blocked date(s)
     */
    public function blockedSave() {
        if (!$this->isPost()) {
            $this->redirect('dosen/blocked');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $blockedModel = $this->model('BlockedDate');
        
        $startDate = $_POST['start_date'] ?? '';
        $endDate = $_POST['end_date'] ?? '';
        $reason = $_POST['reason'] ?? '';
        
        if (empty($startDate)) {
            Session::setFlash('error', 'Tanggal harus diisi');
            $this->redirect('dosen/blocked');
            return;
        }
        
        // If no end date, use start date
        if (empty($endDate)) {
            $endDate = $startDate;
        }
        
        // Validate date range
        if (strtotime($startDate) > strtotime($endDate)) {
            Session::setFlash('error', 'Tanggal akhir harus lebih besar atau sama dengan tanggal mulai');
            $this->redirect('dosen/blocked');
            return;
        }
        
        // Add blocked dates
        $count = $blockedModel->addBlockedDateRange($this->dosenId, $startDate, $endDate, $reason);
        
        if ($count > 0) {
            Activity::log('add_blocked_dates', "Dosen menambahkan {$count} tanggal libur");
            Session::setFlash('success', "{$count} tanggal berhasil ditambahkan sebagai tanggal libur");
        } else {
            Session::setFlash('error', 'Gagal menambahkan tanggal libur atau tanggal sudah ada');
        }
        
        $this->redirect('dosen/blocked');
    }
    
    /**
     * Delete blocked date
     */
    public function blockedDelete($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/blocked');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $blockedModel = $this->model('BlockedDate');
        
        if ($blockedModel->deleteBlockedDate($id, $this->dosenId)) {
            Activity::log('delete_blocked_date', "Dosen menghapus tanggal libur ID: {$id}");
            Session::setFlash('success', 'Tanggal libur berhasil dihapus');
        } else {
            Session::setFlash('error', 'Gagal menghapus tanggal libur');
        }
        
        $this->redirect('dosen/blocked');
    }
    
    // ========================================
    // APPOINTMENTS MANAGEMENT
    // ========================================
    
    /**
     * List appointments
     */
    public function appointments() {
        $status = $_GET['status'] ?? 'all';
        
        $sql = "SELECT 
                    a.*,
                    u.full_name as mahasiswa_name,
                    m.nim,
                    m.prodi
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.dosen_id = :dosen_id";
        
        if ($status !== 'all') {
            $sql .= " AND a.status = :status";
        }
        
        $sql .= " ORDER BY a.appointment_date DESC, a.start_time DESC";
        
        $params = [':dosen_id' => $this->dosenId];
        if ($status !== 'all') {
            $params[':status'] = $status;
        }
        
        $appointments = $this->appointmentModel->query($sql, $params)->fetchAll();
        
        $data = [
            'title' => 'Daftar Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'appointments' => $appointments,
            'currentStatus' => $status
        ];
        
        $this->view('dosen/appointments-list', $data);
    }
    
    /**
     * View appointment detail
     */
    public function appointmentDetail($id) {
        $appointment = $this->appointmentModel->getWithDetails($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        $data = [
            'title' => 'Detail Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'appointment' => $appointment
        ];
        
        $this->view('dosen/appointment-detail', $data);
    }
    
    /**
     * Approve appointment
     */
    public function appointmentApprove($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/appointments');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        if ($this->appointmentModel->updateStatus($id, 'confirmed')) {
            Activity::log('approve_appointment', "Dosen approve bimbingan ID: {$id}");
            Session::setFlash('success', 'Bimbingan berhasil dikonfirmasi');
            
            // Send notification to mahasiswa
            // Get mahasiswa's user_id
            $mahasiswaUser = $this->getMahasiswaUserId($appointment['mahasiswa_id']);
            if ($mahasiswaUser) {
                Notification::notifyBookingConfirmed(
                    $id,
                    $mahasiswaUser,
                    Session::getUserName(),
                    $appointment['appointment_date'],
                    $appointment['start_time']
                );
            }
        } else {
            Session::setFlash('error', 'Gagal mengkonfirmasi bimbingan');
        }
        
        $this->redirect('dosen/appointments?status=pending');
    }
    
    /**
     * Reject appointment
     */
    public function appointmentReject($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/appointments');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        $reason = $_POST['reason'] ?? 'Tidak ada alasan';
        
        if ($this->appointmentModel->updateStatus($id, 'cancelled', $reason)) {
            Activity::log('reject_appointment', "Dosen reject bimbingan ID: {$id}");
            Session::setFlash('success', 'Bimbingan berhasil dibatalkan');
            
            // Send notification to mahasiswa
            $mahasiswaUser = $this->getMahasiswaUserId($appointment['mahasiswa_id']);
            if ($mahasiswaUser) {
                Notification::notifyBookingRejected(
                    $id,
                    $mahasiswaUser,
                    Session::getUserName(),
                    $reason
                );
            }
        } else {
            Session::setFlash('error', 'Gagal membatalkan bimbingan');
        }
        
        $this->redirect('dosen/appointments?status=pending');
    }
    
    /**
     * Mark appointment as completed
     */
    public function appointmentComplete($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/appointments');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        if ($this->appointmentModel->updateStatus($id, 'completed')) {
            Activity::log('complete_appointment', "Dosen mark bimbingan completed ID: {$id}");
            Session::setFlash('success', 'Bimbingan berhasil ditandai selesai');
            
            // Send notification to mahasiswa - reminder to fill logbook
            $mahasiswaUser = $this->getMahasiswaUserId($appointment['mahasiswa_id']);
            if ($mahasiswaUser) {
                Notification::notifyBookingCompleted(
                    $id,
                    $mahasiswaUser,
                    Session::getUserName()
                );
            }
        } else {
            Session::setFlash('error', 'Gagal menandai bimbingan selesai');
        }
        
        $this->redirect('dosen/appointments');
    }
    
    /**
     * Give feedback on logbook
     */
    public function logbookFeedback($id) {
        if (!$this->isPost()) {
            $this->redirect('dosen/appointments');
            return;
        }
        
        Security::validateCsrfToken($_POST['csrf_token'] ?? '');
        
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'Bimbingan tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        $feedback = $_POST['feedback'] ?? '';
        $approved = isset($_POST['approved']) ? 1 : 0;
        
        if (empty($feedback)) {
            Session::setFlash('error', 'Feedback harus diisi');
            $this->redirect('dosen/appointmentDetail/' . $id);
            return;
        }
        
        if ($this->appointmentModel->updateLogbookFeedback($id, $feedback, $approved)) {
            Activity::log('logbook_feedback', "Dosen memberikan feedback logbook ID: {$id}");
            Session::setFlash('success', 'Feedback logbook berhasil disimpan');
            
            // Send notification to mahasiswa
            $mahasiswaUser = $this->getMahasiswaUserId($appointment['mahasiswa_id']);
            if ($mahasiswaUser) {
                Notification::notifyLogbookFeedback(
                    $id,
                    $mahasiswaUser,
                    Session::getUserName(),
                    $approved
                );
            }
        } else {
            Session::setFlash('error', 'Gagal menyimpan feedback logbook');
        }
        
        $this->redirect('dosen/appointmentDetail/' . $id);
    }
    
    /**
     * Download logbook attachment
     */
    public function downloadLogbookFile($id) {
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'File tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        if (!$appointment['file_attachment']) {
            Session::setFlash('error', 'File tidak tersedia');
            $this->redirect('dosen/appointmentDetail/' . $id);
            return;
        }
        
        $filePath = UPLOAD_PATH . '/' . $appointment['file_attachment'];
        
        if (!file_exists($filePath)) {
            Session::setFlash('error', 'File tidak ditemukan di server');
            $this->redirect('dosen/appointmentDetail/' . $id);
            return;
        }
        
        $filename = basename($appointment['file_attachment']);
        $mimeType = mime_content_type($filePath);
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
    
    /**
     * View logbook file (inline)
     */
    public function viewLogbookFile($id) {
        $appointment = $this->appointmentModel->find($id);
        
        if (!$appointment || $appointment['dosen_id'] != $this->dosenId) {
            Session::setFlash('error', 'File tidak ditemukan');
            $this->redirect('dosen/appointments');
            return;
        }
        
        if (!$appointment['file_attachment']) {
            Session::setFlash('error', 'File tidak tersedia');
            $this->redirect('dosen/appointmentDetail/' . $id);
            return;
        }
        
        $filePath = UPLOAD_PATH . '/' . $appointment['file_attachment'];
        
        if (!file_exists($filePath)) {
            Session::setFlash('error', 'File tidak ditemukan di server');
            $this->redirect('dosen/appointmentDetail/' . $id);
            return;
        }
        
        $filename = basename($appointment['file_attachment']);
        $mimeType = mime_content_type($filePath);
        
        header('Content-Type: ' . $mimeType);
        header('Content-Disposition: inline; filename="' . $filename . '"');
        header('Content-Length: ' . filesize($filePath));
        header('Cache-Control: no-cache, must-revalidate');
        
        readfile($filePath);
        exit;
    }
    
    /**
     * Availability - redirect to jadwal
     */
    public function availability() {
        $this->redirect('dosen/jadwal');
    }
    
    /**
     * Logbook list - show appointments with pending logbook
     */
    public function logbook() {
        $page = (int)($this->get('page') ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        // Get appointments with pending logbook
        $sql = "SELECT 
                    a.*,
                    m.nim,
                    u.full_name as mahasiswa_name
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.dosen_id = :dosen_id 
                AND a.status = 'completed'
                AND (a.logbook_approved = 0 OR a.logbook_approved IS NULL)
                AND a.logbook_notes IS NOT NULL
                ORDER BY a.appointment_date DESC
                LIMIT {$limit} OFFSET {$offset}";
        
        $appointments = $this->appointmentModel->query($sql, [':dosen_id' => $this->dosenId])->fetchAll();
        
        // Count total
        $countSql = "SELECT COUNT(*) as total FROM appointments a
                     WHERE a.dosen_id = :dosen_id 
                     AND a.status = 'completed'
                     AND (a.logbook_approved = 0 OR a.logbook_approved IS NULL)
                     AND a.logbook_notes IS NOT NULL";
        $totalRecords = $this->appointmentModel->query($countSql, [':dosen_id' => $this->dosenId])->fetch()['total'] ?? 0;
        $totalPages = $totalRecords > 0 ? ceil($totalRecords / $limit) : 1;
        
        $data = [
            'title' => 'Review Logbook - ' . APP_NAME,
            'user' => Session::get('user'),
            'appointments' => $appointments,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords,
                'limit' => $limit
            ]
        ];
        
        $this->view('dosen/logbook', $data);
    }
    
    /**
     * Calendar view
     */
    public function calendar() {
        $data = [
            'title' => 'Kalender Jadwal - ' . APP_NAME,
            'user' => Session::get('user'),
            'dosenId' => $this->dosenId
        ];
        
        $this->view('dosen/calendar', $data);
    }
    
    /**
     * API: Get appointments for calendar
     */
    public function calendarEvents() {
        header('Content-Type: application/json');
        
        $start = $this->get('start');
        $end = $this->get('end');
        
        $sql = "SELECT 
                    a.*,
                    m.nim,
                    u.full_name as mahasiswa_name
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.dosen_id = :dosen_id
                AND a.appointment_date BETWEEN :start AND :end
                ORDER BY a.appointment_date, a.start_time";
        
        $params = [
            ':dosen_id' => $this->dosenId,
            ':start' => $start,
            ':end' => $end
        ];
        
        $appointments = $this->appointmentModel->query($sql, $params)->fetchAll();
        
        echo json_encode($appointments);
        exit;
    }
}
