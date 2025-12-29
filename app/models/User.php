<?php
/**
 * User Model
 * Handle user-related database operations
 */

class User extends Model {
    protected $table = 'users';
    
    /**
     * Get user by username or email
     * @param string $identifier Username or email
     * @return array|false
     */
    public function findByIdentifier($identifier) {
        // Note: Don't filter is_active here - let AuthController handle it
        // This way we can show "account inactive" message instead of "wrong password"
        $sql = "SELECT * FROM {$this->table} 
                WHERE (username = :identifier1 OR email = :identifier2) 
                LIMIT 1";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':identifier1', $identifier);
        $stmt->bindValue(':identifier2', $identifier);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Get user with extended info based on role
     * @param int $userId User ID
     * @return array|false
     */
    public function getUserWithDetails($userId) {
        $sql = "SELECT u.*, 
                CASE 
                    WHEN u.role = 'dosen' THEN d.id
                    WHEN u.role = 'mahasiswa' THEN m.id
                    ELSE NULL
                END as role_id,
                CASE 
                    WHEN u.role = 'dosen' THEN d.nidn
                    WHEN u.role = 'mahasiswa' THEN m.nim
                    ELSE NULL
                END as identifier,
                CASE 
                    WHEN u.role = 'dosen' THEN d.prodi
                    WHEN u.role = 'mahasiswa' THEN m.prodi
                    ELSE NULL
                END as prodi
                FROM {$this->table} u
                LEFT JOIN dosen d ON u.id = d.user_id AND u.role = 'dosen'
                LEFT JOIN mahasiswa m ON u.id = m.user_id AND u.role = 'mahasiswa'
                WHERE u.id = :user_id";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetch();
    }
    
    /**
     * Check if username exists
     * @param string $username Username to check
     * @param int $excludeId Exclude user ID (for update)
     * @return bool
     */
    public function usernameExists($username, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE username = :username";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':username', $username);
        
        if ($excludeId) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }
    
    /**
     * Check if email exists
     * @param string $email Email to check
     * @param int $excludeId Exclude user ID (for update)
     * @return bool
     */
    public function emailExists($email, $excludeId = null) {
        $sql = "SELECT COUNT(*) as count FROM {$this->table} WHERE email = :email";
        
        if ($excludeId) {
            $sql .= " AND id != :exclude_id";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':email', $email);
        
        if ($excludeId) {
            $stmt->bindValue(':exclude_id', $excludeId, PDO::PARAM_INT);
        }
        
        $stmt->execute();
        $result = $stmt->fetch();
        
        return $result['count'] > 0;
    }
    
    /**
     * Create new user
     * @param array $data User data
     * @return bool|string User ID or false
     */
    public function createUser($data) {
        // Hash password if provided
        if (isset($data['password'])) {
            $data['password'] = Security::hashPassword($data['password']);
        }
        
        return $this->insert($data);
    }
    
    /**
     * Update user password
     * @param int $userId User ID
     * @param string $newPassword New password
     * @return bool
     */
    public function updatePassword($userId, $newPassword) {
        $hashedPassword = Security::hashPassword($newPassword);
        return $this->update($userId, ['password' => $hashedPassword]);
    }
    
    /**
     * Toggle user active status
     * @param int $userId User ID
     * @return bool
     */
    public function toggleActive($userId) {
        $user = $this->getById($userId);
        
        if (!$user) {
            return false;
        }
        
        $newStatus = $user['is_active'] == 1 ? 0 : 1;
        return $this->update($userId, ['is_active' => $newStatus]);
    }
    
    /**
     * Get users by role
     * @param string $role User role
     * @param bool $activeOnly Get only active users
     * @return array
     */
    public function getUsersByRole($role, $activeOnly = true) {
        $conditions = ['role' => $role];
        
        if ($activeOnly) {
            $conditions['is_active'] = 1;
        }
        
        return $this->getAll($conditions, 'full_name ASC');
    }
    
    /**
     * Log user activity
     * @param int $userId User ID
     * @param string $action Action performed
     * @param string $description Action description
     * @return bool
     */
    public function logActivity($userId, $action, $description) {
        $sql = "INSERT INTO activity_logs (user_id, action, description, ip_address, user_agent) 
                VALUES (:user_id, :action, :description, :ip_address, :user_agent)";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
        $stmt->bindValue(':action', $action);
        $stmt->bindValue(':description', $description);
        $stmt->bindValue(':ip_address', Security::getClientIp());
        $stmt->bindValue(':user_agent', Security::getUserAgent());
        
        return $stmt->execute();
    }
    
    /**
     * Get user statistics
     * @return array
     */
    public function getStatistics() {
        $sql = "SELECT 
                    COUNT(*) as total_users,
                    SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as total_admin,
                    SUM(CASE WHEN role = 'dosen' THEN 1 ELSE 0 END) as total_dosen,
                    SUM(CASE WHEN role = 'mahasiswa' THEN 1 ELSE 0 END) as total_mahasiswa,
                    SUM(CASE WHEN is_active = 1 THEN 1 ELSE 0 END) as active_users,
                    SUM(CASE WHEN is_active = 0 THEN 1 ELSE 0 END) as inactive_users
                FROM {$this->table}";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute();
        
        return $stmt->fetch();
    }
}