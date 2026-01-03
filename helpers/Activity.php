<?php
/**
 * Activity Helper
 * Handle activity logging
 */

class Activity {
    /**
     * Log activity
     * @param string $action Action name
     * @param string $description Description
     * @return bool
     */
    public static function log($action, $description) {
        try {
            require_once APP_PATH . '/models/User.php';
            $userModel = new User();
            
            $userId = Session::getUserId();
            if (!$userId) {
                return false;
            }
            
            $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
            $userAgent = $_SERVER['HTTP_USER_AGENT'] ?? null;
            
            $sql = "INSERT INTO activity_logs 
                    (user_id, action, description, ip_address, user_agent)
                    VALUES 
                    (:user_id, :action, :description, :ip_address, :user_agent)";
            
            $result = $userModel->query($sql, [
                ':user_id' => $userId,
                ':action' => $action,
                ':description' => $description,
                ':ip_address' => $ipAddress,
                ':user_agent' => $userAgent
            ]);
            
            return $result !== false;
        } catch (Exception $e) {
            error_log("Activity log error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get recent activities
     * @param int $userId User ID (optional, if null get all)
     * @param int $limit Limit
     * @return array
     */
    public static function getRecent($userId = null, $limit = 50) {
        try {
            require_once APP_PATH . '/models/User.php';
            $userModel = new User();
            
            $sql = "SELECT 
                        al.*,
                        u.username,
                        u.full_name,
                        u.role
                    FROM activity_logs al
                    INNER JOIN users u ON al.user_id = u.id";
            
            $params = [];
            
            if ($userId) {
                $sql .= " WHERE al.user_id = :user_id";
                $params[':user_id'] = $userId;
            }
            
            $sql .= " ORDER BY al.created_at DESC LIMIT {$limit}";
            
            $result = $userModel->query($sql, $params);
            
            return $result ? $result->fetchAll() : [];
        } catch (Exception $e) {
            error_log("Activity get error: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Clean old logs (older than X days)
     * @param int $days Number of days to keep
     * @return bool
     */
    public static function cleanOldLogs($days = 90) {
        try {
            require_once APP_PATH . '/models/User.php';
            $userModel = new User();
            
            $sql = "DELETE FROM activity_logs 
                    WHERE created_at < DATE_SUB(NOW(), INTERVAL {$days} DAY)";
            
            $result = $userModel->query($sql);
            
            return $result !== false;
        } catch (Exception $e) {
            error_log("Activity clean error: " . $e->getMessage());
            return false;
        }
    }
}
