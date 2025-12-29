<?php
/**
 * Dosen Model
 * Handle dosen-related database operations
 */

class Dosen extends Model {
    protected $table = 'dosen';
    
    /**
     * Get all dosen with user info
     * @param bool $activeOnly Get only active users
     * @return array
     */
    public function getAllWithUser($activeOnly = true) {
        $sql = "SELECT d.*, u.username, u.email, u.full_name, u.is_active, u.created_at as user_created
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                WHERE u.role = 'dosen'";
        
        if ($activeOnly) {
            $sql .= " AND u.is_active = 1";
        }
        
        $sql .= " ORDER BY u.full_name ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get dosen by ID with user info
     * @param int $id Dosen ID
     * @return array|false
     */
    public function getWithUser($id) {
        $sql = "SELECT d.*, u.id as user_id, u.username, u.email, u.full_name, u.is_active
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                WHERE d.id = :id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Get dosen by user ID
     * @param int $userId User ID
     * @return array|false
     */
    public function getByUserId($userId) {
        $sql = "SELECT d.*, u.username, u.email, u.full_name, u.is_active
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                WHERE d.user_id = :user_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Check if NIDN exists
     * @param string $nidn NIDN to check
     * @param int $excludeId Exclude dosen ID (for update)
     * @return bool
     */
    public function nidnExists($nidn, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE nidn = :nidn";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':nidn', $nidn);
        
        if ($excludeId) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }
    
    /**
     * Create dosen with user account
     * @param array $userData User data
     * @param array $dosenData Dosen data
     * @return bool|int Dosen ID or false
     */
    public function createWithUser($userData, $dosenData) {
        try {
            $this->conn->beginTransaction();
            
            // Create user
            $userData['password'] = Security::hashPassword($userData['password']);
            $userData['role'] = 'dosen';
            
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
            
            // Create dosen
            $dosenData['user_id'] = $userId;
            
            $columns = array_keys($dosenData);
            $placeholders = array_map(function($col) { return ":$col"; }, $columns);
            
            $sql = "INSERT INTO {$this->table} (" . implode(', ', $columns) . ") 
                    VALUES (" . implode(', ', $placeholders) . ")";
            
            $stmt = $this->conn->prepare($sql);
            foreach ($dosenData as $key => $value) {
                $stmt->bindValue(":$key", $value);
            }
            $stmt->execute();
            
            $dosenId = $this->conn->lastInsertId();
            
            $this->conn->commit();
            return $dosenId;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error creating dosen: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update dosen with user data
     * @param int $id Dosen ID
     * @param array $userData User data
     * @param array $dosenData Dosen data
     * @return bool
     */
    public function updateWithUser($id, $userData, $dosenData) {
        try {
            $this->conn->beginTransaction();
            
            // Get dosen to find user_id
            $dosen = $this->getById($id);
            if (!$dosen) {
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
                    $stmt->bindValue(':user_id', $dosen['user_id'], PDO::PARAM_INT);
                    $stmt->execute();
                }
            }
            
            // Update dosen
            if (!empty($dosenData)) {
                $set = [];
                foreach ($dosenData as $key => $value) {
                    $set[] = "$key = :$key";
                }
                
                $sql = "UPDATE {$this->table} SET " . implode(', ', $set) . " WHERE id = :id";
                $stmt = $this->conn->prepare($sql);
                
                foreach ($dosenData as $key => $value) {
                    $stmt->bindValue(":$key", $value);
                }
                $stmt->bindValue(':id', $id, PDO::PARAM_INT);
                $stmt->execute();
            }
            
            $this->conn->commit();
            return true;
            
        } catch (Exception $e) {
            $this->conn->rollBack();
            error_log("Error updating dosen: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get dosen for dropdown (active only)
     * @return array
     */
    public function getForDropdown() {
        $sql = "SELECT d.id, u.full_name, d.nidn, d.prodi
                FROM {$this->table} d
                INNER JOIN users u ON d.user_id = u.id
                WHERE u.is_active = 1
                ORDER BY u.full_name ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get mahasiswa bimbingan for dosen
     * @param int $dosenId Dosen ID
     * @return array
     */
    public function getMahasiswaBimbingan($dosenId) {
        $sql = "SELECT m.*, u.full_name, u.email, u.is_active
                FROM mahasiswa m
                INNER JOIN users u ON m.user_id = u.id
                WHERE m.dosen_pembimbing_1 = :dosen_id_1 
                   OR m.dosen_pembimbing_2 = :dosen_id_2
                ORDER BY u.full_name ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':dosen_id_1', $dosenId, PDO::PARAM_INT);
        $stmt->bindValue(':dosen_id_2', $dosenId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * Get list of prodi (distinct values)
     * @return array
     */
    public function getProdiList() {
        $sql = "SELECT DISTINCT prodi FROM {$this->table} ORDER BY prodi ASC";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }
}
