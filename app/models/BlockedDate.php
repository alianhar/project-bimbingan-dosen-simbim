<?php
/**
 * BlockedDate Model
 * Handle dosen blocked dates (cuti, libur, tidak available)
 */

class BlockedDate extends Model {
    protected $table = 'blocked_dates';
    
    /**
     * Get all blocked dates for a dosen
     * @param int $dosenId Dosen ID
     * @param bool $futureOnly Only get future dates
     * @return array
     */
    public function getByDosenId($dosenId, $futureOnly = false) {
        $sql = "SELECT *
                FROM {$this->table}
                WHERE dosen_id = :dosen_id";
        
        if ($futureOnly) {
            $sql .= " AND blocked_date >= CURDATE()";
        }
        
        $sql .= " ORDER BY blocked_date DESC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Check if date is blocked
     * @param int $dosenId Dosen ID
     * @param string $date Date (Y-m-d)
     * @return bool
     */
    public function isDateBlocked($dosenId, $date) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND blocked_date = :date";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':date', $date);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return $result['count'] > 0;
    }
    
    /**
     * Get all blocked dates for a dosen in date range
     * @param int $dosenId Dosen ID
     * @param string $startDate Start date
     * @param string $endDate End date
     * @return array
     */
    public function getBlockedDatesInRange($dosenId, $startDate, $endDate) {
        $sql = "SELECT blocked_date
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND blocked_date BETWEEN :start_date AND :end_date
                ORDER BY blocked_date ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':start_date', $startDate);
        $stmt->bindValue(':end_date', $endDate);
        $stmt->execute();
        
        $dates = [];
        while ($row = $stmt->fetch()) {
            $dates[] = $row['blocked_date'];
        }
        
        return $dates;
    }
    
    /**
     * Add blocked date
     * @param int $dosenId Dosen ID
     * @param string $date Date (Y-m-d)
     * @param string $reason Reason
     * @return bool|int
     */
    public function addBlockedDate($dosenId, $date, $reason = '') {
        // Check if already exists
        if ($this->isDateBlocked($dosenId, $date)) {
            return false;
        }
        
        $sql = "INSERT INTO {$this->table} 
                (dosen_id, blocked_date, reason)
                VALUES 
                (:dosen_id, :blocked_date, :reason)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':blocked_date', $date);
        $stmt->bindValue(':reason', $reason);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Add multiple blocked dates (for date range)
     * @param int $dosenId Dosen ID
     * @param string $startDate Start date
     * @param string $endDate End date
     * @param string $reason Reason
     * @return int Number of dates added
     */
    public function addBlockedDateRange($dosenId, $startDate, $endDate, $reason = '') {
        $count = 0;
        $current = strtotime($startDate);
        $end = strtotime($endDate);
        
        while ($current <= $end) {
            $date = date('Y-m-d', $current);
            
            if ($this->addBlockedDate($dosenId, $date, $reason)) {
                $count++;
            }
            
            $current = strtotime('+1 day', $current);
        }
        
        return $count;
    }
    
    /**
     * Update blocked date reason
     * @param int $id Blocked date ID
     * @param string $reason New reason
     * @return bool
     */
    public function updateReason($id, $reason) {
        $sql = "UPDATE {$this->table}
                SET reason = :reason
                WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':reason', $reason);
        
        return $stmt->execute();
    }
    
    /**
     * Delete blocked date
     * @param int $id Blocked date ID
     * @param int $dosenId Dosen ID (for verification)
     * @return bool
     */
    public function deleteBlockedDate($id, $dosenId) {
        $sql = "DELETE FROM {$this->table}
                WHERE id = :id AND dosen_id = :dosen_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Delete all blocked dates in the past
     * @param int $dosenId Dosen ID
     * @return bool
     */
    public function deletePastDates($dosenId) {
        $sql = "DELETE FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND blocked_date < CURDATE()";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Get blocked dates count
     * @param int $dosenId Dosen ID
     * @param bool $futureOnly Count only future dates
     * @return int
     */
    public function countBlockedDates($dosenId, $futureOnly = false) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table}
                WHERE dosen_id = :dosen_id";
        
        if ($futureOnly) {
            $sql .= " AND blocked_date >= CURDATE()";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        $result = $stmt->fetch();
        return (int)$result['count'];
    }
}
