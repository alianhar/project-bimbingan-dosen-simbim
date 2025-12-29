<?php
/**
 * Appointment Model
 * Handle appointment-related database operations
 */

class Appointment extends Model {
    protected $table = 'appointments';
    
    /**
     * Get recent appointments with details
     * @param int $limit Number of records
     * @return array
     */
    public function getRecentAppointments($limit = 10) {
        $sql = "SELECT 
                    a.*,
                    u_mhs.full_name as mahasiswa_name,
                    m.nim,
                    u_dsn.full_name as dosen_name,
                    d.nidn
                FROM {$this->table} a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u_mhs ON m.user_id = u_mhs.id
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u_dsn ON d.user_id = u_dsn.id
                ORDER BY a.created_at DESC
                LIMIT :limit";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get appointments by mahasiswa ID
     * @param int $mahasiswaId Mahasiswa ID
     * @return array
     */
    public function getByMahasiswaId($mahasiswaId) {
        $sql = "SELECT 
                    a.*,
                    u.full_name as dosen_name,
                    d.nidn
                FROM {$this->table} a
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.mahasiswa_id = :mahasiswa_id
                ORDER BY a.appointment_date DESC, a.start_time DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':mahasiswa_id', $mahasiswaId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get appointments by dosen ID
     * @param int $dosenId Dosen ID
     * @return array
     */
    public function getByDosenId($dosenId) {
        $sql = "SELECT 
                    a.*,
                    u.full_name as mahasiswa_name,
                    m.nim
                FROM {$this->table} a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.dosen_id = :dosen_id
                ORDER BY a.appointment_date DESC, a.start_time DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get upcoming appointments
     * @param int $userId User ID
     * @param string $role User role
     * @param int $limit Limit
     * @return array
     */
    public function getUpcoming($userId, $role, $limit = 5) {
        $today = date('Y-m-d');
        
        if ($role === ROLE_DOSEN) {
            $sql = "SELECT 
                        a.*,
                        u.full_name as mahasiswa_name,
                        m.nim
                    FROM {$this->table} a
                    INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                    INNER JOIN users u ON m.user_id = u.id
                    INNER JOIN dosen d ON a.dosen_id = d.id
                    WHERE d.user_id = :user_id
                      AND a.appointment_date >= :today
                      AND a.status IN ('pending', 'confirmed')
                    ORDER BY a.appointment_date ASC, a.start_time ASC
                    LIMIT :limit";
        } else {
            $sql = "SELECT 
                        a.*,
                        u.full_name as dosen_name,
                        d.nidn
                    FROM {$this->table} a
                    INNER JOIN dosen d ON a.dosen_id = d.id
                    INNER JOIN users u ON d.user_id = u.id
                    INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                    WHERE m.user_id = :user_id
                      AND a.appointment_date >= :today
                      AND a.status IN ('pending', 'confirmed')
                    ORDER BY a.appointment_date ASC, a.start_time ASC
                    LIMIT :limit";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':today', $today);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Count appointments by status
     * @param string $status Status
     * @return int
     */
    public function countByStatus($status) {
        return $this->count(['status' => $status]);
    }
}