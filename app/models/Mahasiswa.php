<?php
/**
 * Mahasiswa Model
 * Handle mahasiswa-related database operations
 */

class Mahasiswa extends Model {
    protected $table = 'mahasiswa';
    
    /**
     * Get all mahasiswa with user and dosen info
     * @param bool $activeOnly Get only active users
     * @return array
     */
    public function getAllWithDetails($activeOnly = true) {
        $sql = "SELECT m.*, 
                       u.username, u.email, u.full_name, u.is_active, u.created_at as user_created,
                       d1.nidn as dosen1_nidn, u1.full_name as dosen1_name,
                       d2.nidn as dosen2_nidn, u2.full_name as dosen2_name
                FROM {$this->table} m
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN dosen d1 ON m.dosen_pembimbing_1 = d1.id
                INNER JOIN users u1 ON d1.user_id = u1.id
                LEFT JOIN dosen d2 ON m.dosen_pembimbing_2 = d2.id
                LEFT JOIN users u2 ON d2.user_id = u2.id
                WHERE u.role = 'mahasiswa'";
        
        if ($activeOnly) {
            $sql .= " AND u.is_active = 1";
        }
        
        $sql .= " ORDER BY m.angkatan DESC, u.full_name ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get mahasiswa by ID with full details
     * @param int $id Mahasiswa ID
     * @return array|false
     */
    public function getWithDetails($id) {
        $sql = "SELECT m.*, 
                       u.id as user_id, u.username, u.email, u.full_name, u.is_active,
                       d1.id as dosen1_id, d1.nidn as dosen1_nidn, u1.full_name as dosen1_name,
                       d2.id as dosen2_id, d2.nidn as dosen2_nidn, u2.full_name as dosen2_name
                FROM {$this->table} m
                INNER JOIN users u ON m.user_id = u.id
                INNER JOIN dosen d1 ON m.dosen_pembimbing_1 = d1.id
                INNER JOIN users u1 ON d1.user_id = u1.id
                LEFT JOIN dosen d2 ON m.dosen_pembimbing_2 = d2.id
                LEFT JOIN users u2 ON d2.user_id = u2.id
                WHERE m.id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Get mahasiswa by user ID
     * @param int $userId User ID
     * @return array|false
     */
    public function getByUserId($userId) {
        $sql = "SELECT m.*, u.username, u.email, u.full_name, u.is_active
                FROM {$this->table} m
                INNER JOIN users u ON m.user_id = u.id
                WHERE m.user_id = :user_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Check if NIM exists
     * @param string $nim NIM to check
     * @param int $excludeId Exclude mahasiswa ID (for update)
     * @return bool
     */
    public function nimExists($nim, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE nim = :nim";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nim', $nim);
        
        if ($excludeId) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }
    
    /**
     * Create mahasiswa with user account
     * @param array $userData User data
     * @param array $mahasiswaData Mahasiswa data
     * @return bool|int Mahasiswa ID or false
     */
    public function createWithUser($userData, $mahasiswaData) {
        try {
            $this->conn->beginTransaction();
            
            // Create user
            $userData['password'] = Security::hashPassword($userData['password']);
            $userData['role'] = 'mahasiswa';
            
            $columns = array_keys($userData);
            $placeholders = array_map(function($col) { return ":$col"; }, $columns);
            
            $sql = "INSERT INTO users (" . implode(', ', $columns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $this->conn->prepare($sql);
            foreach ($userData as $key => $value) {
                $stmt->bindValue(":$key", $value);
            }
            $stmt->execute();
            
            $userId = $this->conn->lastInsertId();
            
            // Create mahasiswa
            $mahasiswaData['user_id'] = $userId;
            
            $columns = array_keys($mahasiswaData);
            $placeholders = array_map(function($col) { return ":$col"; }, $columns);
            
            $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $this->conn->prepare($sql);
            foreach ($mahasiswaData as $key => $value) {
                $stmt->bindValue(":$key", $value);
            }
            $stmt->execute();
            
            $mahasiswaId = $this->conn->lastInsertId();
            
            $this->conn->commit();
            return $mahasiswaId;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error creating mahasiswa: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update mahasiswa with user data
     * @param int $id Mahasiswa ID
     * @param array $userData User data
     * @param array $mahasiswaData Mahasiswa data
     * @return bool
     */
    public function updateWithUser($id, $userData, $mahasiswaData) {
        try {
            $this->conn->beginTransaction();
            
            // Get mahasiswa to find user_id
            $mahasiswa = $this->getById($id);
            if (!$mahasiswa) {
                return false;
            }
            
            // Update user
            if (!empty($userData)) {
                if (isset($userData['password']) && !empty($userData['password'])) {
                    $userData['password'] = Security::hashPassword($userData['password']);
                } else {
                    unset($userData['password']);
                }
                
                if (!empty($userData)) {
                    $set = [];
                    foreach ($userData as $key => $value) {
                        $set[] = "$key = :$key";
                    }
                    
                    $sql = "UPDATE users SET " . implode(', ', $set) . " WHERE id = :user_id";
                    $stmt = $this->conn->prepare($sql);
                    
                    foreach ($userData as $key => $value) {
                        $stmt->bindValue(":$key", $value);
                    }
                    $stmt->bindValue(':user_id', $mahasiswa['user_id'], PDO::PARAM_INT);
                    $stmt->execute();
                }
            }
            
            // Update mahasiswa
            if (!empty($mahasiswaData)) {
                $set = [];
                foreach ($mahasiswaData as $key => $value) {
                    $set[] = "$key = :$key";
                }
                
                $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id = :id";
                $stmt = $this->conn->prepare($sql);
                
                foreach ($mahasiswaData as $key => $value) {
                    $stmt->bindValue(":$key", $value);
                }
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
            }
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error updating mahasiswa: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get mahasiswa by dosen pembimbing
     * @param int $dosenId Dosen ID
     * @param int $pembimbing Pembimbing 1 or 2 (null for both)
     * @return array
     */
    public function getByDosenPembimbing($dosenId, $pembimbing = null) {
        $sql = "SELECT m.*, u.full_name, u.email, u.is_active
                FROM {$this->table} m
                INNER JOIN users u ON m.user_id = u.id
                WHERE u.is_active = 1";
        
        if ($pembimbing === 1) {
            $sql .= " AND m.dosen_pembimbing_1 = :dosen_id";
        } elseif ($pembimbing === 2) {
            $sql .= " AND m.dosen_pembimbing_2 = :dosen_id";
        } else {
            $sql .= " AND (m.dosen_pembimbing_1 = :dosen_id_1 OR m.dosen_pembimbing_2 = :dosen_id_2)";
        }
        
        $sql .= " ORDER BY u.full_name ASC";
        
        $stmt = $this->conn->prepare($sql);
        
        if ($pembimbing === 1 || $pembimbing === 2) {
            $stmt->bindValue(':dosen_id', $dosenId, PDO::PARAM_INT);
        } else {
            $stmt->bindValue(':dosen_id_1', $dosenId, PDO::PARAM_INT);
            $stmt->bindValue(':dosen_id_2', $dosenId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get angkatan list (distinct years)
     * @return array
     */
    public function getAngkatanList() {
        $sql = "SELECT DISTINCT angkatan FROM {$this->table} ORDER BY angkatan DESC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get prodi list (distinct values)
     * @return array
     */
    public function getProdiList() {
        $sql = "SELECT DISTINCT prodi FROM {$this->table} ORDER BY prodi ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
    
    /**
     * Get statistics for mahasiswa
     * @param int $mahasiswaId Mahasiswa ID
     * @return array
     */
    public function getStatistics($mahasiswaId) {
        $sql = "SELECT 
                    COUNT(*) as total_appointments,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN logbook_approved = 1 THEN 1 ELSE 0 END) as logbook_approved
                FROM appointments
                WHERE mahasiswa_id = :mahasiswa_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':mahasiswa_id', $mahasiswaId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
}
