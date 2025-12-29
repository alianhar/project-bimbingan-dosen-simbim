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
}