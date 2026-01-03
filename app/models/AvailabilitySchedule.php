<?php
/**
 * AvailabilitySchedule Model
 * Handle dosen availability schedules (jadwal tetap mingguan)
 */

class AvailabilitySchedule extends Model {
    protected $table = 'availability_schedules';
    
    /**
     * Get all schedules for a dosen with formatted data
     * @param int $dosenId Dosen ID
     * @return array
     */
    public function getByDosenId($dosenId) {
        $sql = "SELECT 
                    id,
                    dosen_id,
                    day_of_week,
                    start_time,
                    end_time,
                    slot_duration,
                    max_quota,
                    is_active,
                    created_at
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                ORDER BY day_of_week ASC, start_time ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get active schedules only
     * @param int $dosenId Dosen ID
     * @return array
     */
    public function getActiveByDosenId($dosenId) {
        $sql = "SELECT *
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND is_active = 1
                ORDER BY day_of_week ASC, start_time ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Create new availability schedule
     * @param array $data Schedule data
     * @return bool|int
     */
    public function create($data) {
        // Validate overlapping time for same day
        if ($this->hasOverlap($data['dosen_id'], $data['day_of_week'], $data['start_time'], $data['end_time'])) {
            return false;
        }
        
        $sql = "INSERT INTO {$this->table} 
                (dosen_id, day_of_week, start_time, end_time, slot_duration, max_quota, is_active)
                VALUES 
                (:dosen_id, :day_of_week, :start_time, :end_time, :slot_duration, :max_quota, :is_active)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $data['dosen_id'], PDO::PARAM_INT);
        $stmt->bindValue(':day_of_week', $data['day_of_week'], PDO::PARAM_INT);
        $stmt->bindValue(':start_time', $data['start_time']);
        $stmt->bindValue(':end_time', $data['end_time']);
        $stmt->bindValue(':slot_duration', $data['slot_duration'], PDO::PARAM_INT);
        $stmt->bindValue(':max_quota', $data['max_quota'], PDO::PARAM_INT);
        $stmt->bindValue(':is_active', $data['is_active'] ?? 1, PDO::PARAM_INT);
        
        if ($stmt->execute()) {
            return $this->conn->lastInsertId();
        }
        
        return false;
    }
    
    /**
     * Update availability schedule
     * @param int $id Schedule ID
     * @param array $data Updated data
     * @return bool
     */
    public function update($id, $data) {
        // Get current schedule
        $current = $this->find($id);
        if (!$current) {
            return false;
        }
        
        // Check overlap (exclude current id)
        if ($this->hasOverlap(
            $data['dosen_id'] ?? $current['dosen_id'],
            $data['day_of_week'] ?? $current['day_of_week'],
            $data['start_time'] ?? $current['start_time'],
            $data['end_time'] ?? $current['end_time'],
            $id
        )) {
            return false;
        }
        
        $sql = "UPDATE {$this->table} SET
                day_of_week = :day_of_week,
                start_time = :start_time,
                end_time = :end_time,
                slot_duration = :slot_duration,
                max_quota = :max_quota,
                is_active = :is_active
                WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->bindValue(':day_of_week', $data['day_of_week'] ?? $current['day_of_week'], PDO::PARAM_INT);
        $stmt->bindValue(':start_time', $data['start_time'] ?? $current['start_time']);
        $stmt->bindValue(':end_time', $data['end_time'] ?? $current['end_time']);
        $stmt->bindValue(':slot_duration', $data['slot_duration'] ?? $current['slot_duration'], PDO::PARAM_INT);
        $stmt->bindValue(':max_quota', $data['max_quota'] ?? $current['max_quota'], PDO::PARAM_INT);
        $stmt->bindValue(':is_active', $data['is_active'] ?? $current['is_active'], PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Toggle schedule active status
     * @param int $id Schedule ID
     * @return bool
     */
    public function toggleActive($id) {
        $sql = "UPDATE {$this->table} 
                SET is_active = NOT is_active 
                WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        
        return $stmt->execute();
    }
    
    /**
     * Check if time overlaps with existing schedules
     * @param int $dosenId Dosen ID
     * @param int $dayOfWeek Day (0-6)
     * @param string $startTime Start time
     * @param string $endTime End time
     * @param int|null $excludeId Exclude this ID from check
     * @return bool
     */
    private function hasOverlap($dosenId, $dayOfWeek, $startTime, $endTime, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND day_of_week = :day_of_week
                  AND is_active = 1
                  AND (
                    (start_time < :end_time AND end_time > :start_time)
                  )";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':day_of_week', $dayOfWeek, PDO::PARAM_INT);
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
     * Get available time slots for specific date
     * @param int $dosenId Dosen ID
     * @param string $date Date (Y-m-d format)
     * @return array Array of available slots
     */
    public function getAvailableSlots($dosenId, $date) {
        // Get day of week (0=Sunday, 6=Saturday)
        $dayOfWeek = date('w', strtotime($date));
        
        // Get schedule for this day
        $sql = "SELECT *
                FROM {$this->table}
                WHERE dosen_id = :dosen_id
                  AND day_of_week = :day_of_week
                  AND is_active = 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':day_of_week', $dayOfWeek, PDO::PARAM_INT);
        $stmt->execute();
        
        $schedules = $stmt->fetchAll();
        $availableSlots = [];
        
        foreach ($schedules as $schedule) {
            $slots = $this->generateTimeSlots(
                $schedule['start_time'],
                $schedule['end_time'],
                $schedule['slot_duration']
            );
            
            foreach ($slots as $slot) {
                $availableSlots[] = [
                    'schedule_id' => $schedule['id'],
                    'start_time' => $slot['start'],
                    'end_time' => $slot['end'],
                    'duration' => $schedule['slot_duration'],
                    'max_quota' => $schedule['max_quota']
                ];
            }
        }
        
        return $availableSlots;
    }
    
    /**
     * Generate time slots based on duration
     * @param string $startTime Start time
     * @param string $endTime End time
     * @param int $duration Duration in minutes
     * @return array
     */
    private function generateTimeSlots($startTime, $endTime, $duration) {
        $slots = [];
        $current = strtotime($startTime);
        $end = strtotime($endTime);
        
        while ($current < $end) {
            $nextSlot = $current + ($duration * 60);
            
            if ($nextSlot <= $end) {
                $slots[] = [
                    'start' => date('H:i:s', $current),
                    'end' => date('H:i:s', $nextSlot)
                ];
            }
            
            $current = $nextSlot;
        }
        
        return $slots;
    }
    
    /**
     * Get day name in Indonesian
     * @param int $dayOfWeek 0-6
     * @return string
     */
    public static function getDayName($dayOfWeek) {
        $days = [
            0 => 'Minggu',
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu'
        ];
        
        return $days[$dayOfWeek] ?? '-';
    }
    
    /**
     * Get available slot durations
     * @return array
     */
    public static function getSlotDurations() {
        return [
            15 => '15 menit',
            30 => '30 menit',
            45 => '45 menit',
            60 => '60 menit',
            90 => '90 menit',
            120 => '120 menit'
        ];
    }
}
