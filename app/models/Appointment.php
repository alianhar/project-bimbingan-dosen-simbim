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
    
    /**
     * Create new appointment (booking)
     * @param array $data Appointment data
     * @return bool|int
     */
    public function createAppointment($data) {
        // Validate required fields
        $required = ['mahasiswa_id', 'dosen_id', 'appointment_date', 'start_time', 'end_time', 'topic'];
        foreach ($required as $field) {
            if (empty($data[$field])) {
                return false;
            }
        }
        
        // Check for conflicts
        if ($this->hasConflict($data['dosen_id'], $data['appointment_date'], $data['start_time'], $data['end_time'])) {
            return false;
        }
        
        // Determine initial status based on dosen's auto_approve setting
        $dosenModel = new Dosen();
        $dosen = $dosenModel->find($data['dosen_id']);
        $status = ($dosen && $dosen['auto_approve'] == 1) ? 'confirmed' : 'pending';
        
        $sql = "INSERT INTO {$this->table}
                (mahasiswa_id, dosen_id, appointment_date, start_time, end_time, topic, status)
                VALUES
                (:mahasiswa_id, :dosen_id, :appointment_date, :start_time, :end_time, :topic, :status)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':mahasiswa_id', $data['mahasiswa_id'], PDO::PARAM_INT);
        $stmt->bindValue(':dosen_id', $data['dosen_id'], PDO::PARAM_INT);
        $stmt->bindValue(':appointment_date', $data['appointment_date']);
        $stmt->bindValue(':start_time', $data['start_time']);
        $stmt->bindValue(':end_time', $data['end_time']);
        $stmt->bindValue(':topic', $data['topic']);
        $stmt->bindValue(':status', $status);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Check if appointment time conflicts with existing appointments
     * @param int $dosenId Dosen ID
     * @param string $date Date
     * @param string $startTime Start time
     * @param string $endTime End time
     * @param int|null $excludeId Exclude this appointment ID
     * @return bool
     */
    public function hasConflict($dosenId, $date, $startTime, $endTime, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND appointment_date = :date
                  AND status NOT IN ('cancelled')
                  AND (
                    (start_time < :end_time AND end_time > :start_time)
                  )";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':start_time', $startTime);
        $stmt->bindValue(':end_time', $endTime);
        
        if ($excludeId) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }
    
    /**
     * Check if slot is fully booked (reached max quota)
     * @param int $dosenId Dosen ID
     * @param string $date Date
     * @param string $startTime Start time
     * @param int $maxQuota Maximum quota
     * @return bool
     */
    public function isSlotFull($dosenId, $date, $startTime, $maxQuota) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND appointment_date = :date
                  AND start_time = :start_time
                  AND status NOT IN ('cancelled')";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':date', $date);
        $stmt->bindValue(':start_time', $startTime);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return $result['count'] >= $maxQuota;
    }
    
    /**
     * Get available slots for booking
     * @param int $dosenId Dosen ID
     * @param string $date Date (Y-m-d)
     * @return array
     */
    public function getAvailableSlots($dosenId, $date) {
        // Load AvailabilitySchedule and BlockedDate models
        $scheduleModel = new AvailabilitySchedule();
        $blockedModel = new BlockedDate();
        
        // Check if date is blocked
        if ($blockedModel->isDateBlocked($dosenId, $date)) {
            return [];
        }
        
        // Check if date is in the past
        if (strtotime($date) < strtotime(date('Y-m-d'))) {
            return [];
        }
        
        // Get potential slots from schedule
        $potentialSlots = $scheduleModel->getAvailableSlots($dosenId, $date);
        $availableSlots = [];
        
        foreach ($potentialSlots as $slot) {
            // Check if slot is not fully booked
            if (!$this->isSlotFull($dosenId, $date, $slot['start_time'], $slot['max_quota'])) {
                // Get current booking count
                $sql = "SELECT COUNT(*) as count
                        FROM {$this->table}
                        WHERE dosen_id = :dosen_id
                          AND appointment_date = :date
                          AND start_time = :start_time
                          AND status NOT IN ('cancelled')";
                
                $stmt = $this->conn->prepare($sql);
                $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
                $stmt->bindValue(':date', $date);
                $stmt->bindValue(':start_time', $slot['start_time']);
                $stmt->execute();
                
                $result = $stmt->fetch();
                $currentBooking = $result['count'];
                
                $availableSlots[] = [
                    'start_time' => $slot['start_time'],
                    'end_time' => $slot['end_time'],
                    'duration' => $slot['duration'],
                    'available_quota' => $slot['max_quota'] - $currentBooking,
                    'max_quota' => $slot['max_quota']
                ];
            }
        }
        
        return $availableSlots;
    }
    
    /**
     * Update appointment status
     * @param int $id Appointment ID
     * @param string $status New status
     * @param string|null $reason Cancel/reject reason
     * @return bool
     */
    public function updateStatus($id, $status, $reason = null) {
        $validStatuses = ['pending', 'confirmed', 'completed', 'cancelled'];
        if (!in_array($status, $validStatuses)) {
            return false;
        }
        
        $sql = "UPDATE {$this->table}
                SET status = :status";
        
        if ($reason && $status === 'cancelled') {
            $sql .= ", cancel_reason = :reason";
        }
        
        $sql .= " WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':status', $status);
        
        if ($reason && $status === 'cancelled') {
            $stmt->bindValue(':reason', $reason);
        }
        
        return $stmt->execute();
    }
    
    /**
     * Get pending appointments for dosen
     * @param int $dosenId Dosen ID
     * @return array
     */
    public function getPendingByDosenId($dosenId) {
        $sql = "SELECT 
                    a.*,
                    u.full_name as mahasiswa_name,
                    m.nim
                FROM {$this->table} a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.dosen_id = :dosen_id
                  AND a.status = 'pending'
                  AND a.appointment_date >= CURDATE()
                ORDER BY a.appointment_date ASC, a.start_time ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Count pending appointments for mahasiswa
     * @param int $mahasiswaId Mahasiswa ID
     * @return int
     */
    public function countPendingByMahasiswa($mahasiswaId) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table}
                WHERE mahasiswa_id = :mahasiswa_id
                  AND status IN ('pending', 'confirmed')
                  AND appointment_date >= CURDATE()";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':mahasiswa_id', $mahasiswaId, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    }
    
    /**
     * Update logbook
     * @param int $id Appointment ID
     * @param string $notes Logbook notes
     * @param string|null $fileAttachment File path (pass false to keep existing, null to clear, string to update)
     * @return bool
     */
    public function updateLogbook($id, $notes, $fileAttachment = false) {
        $sql = "UPDATE {$this->table}
                SET logbook_notes = :notes";
        
        // $fileAttachment === false means don't change
        // $fileAttachment === null means clear the file
        // $fileAttachment is string means update with new file
        if ($fileAttachment !== false) {
            $sql .= ", file_attachment = :file";
        }
        
        $sql .= " WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':notes', $notes);
        
        if ($fileAttachment !== false) {
            $stmt->bindValue(':file', $fileAttachment);
        }
        
        return $stmt->execute();
    }
    
    /**
     * Dosen give feedback and approve logbook
     * @param int $id Appointment ID
     * @param string $feedback Feedback from dosen
     * @param bool $approved Approve status
     * @return bool
     */
    public function updateLogbookFeedback($id, $feedback, $approved = true) {
        $sql = "UPDATE {$this->table}
                SET logbook_feedback = :feedback,
                    logbook_approved = :approved
                WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':feedback', $feedback);
        $stmt->bindValue(':approved', $approved ? 1 : 0, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Get appointment with full details
     * @param int $id Appointment ID
     * @return array|null
     */
    public function getWithDetails($id) {
        $sql = "SELECT 
                    a.*,
                    u_mhs.full_name as mahasiswa_name,
                    u_mhs.email as mahasiswa_email,
                    m.nim,
                    m.prodi as mahasiswa_prodi,
                    u_dsn.full_name as dosen_name,
                    u_dsn.email as dosen_email,
                    d.nidn
                FROM {$this->table} a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u_mhs ON m.user_id = u_mhs.id
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u_dsn ON d.user_id = u_dsn.id
                WHERE a.id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
}