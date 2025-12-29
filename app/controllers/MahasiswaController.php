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
}