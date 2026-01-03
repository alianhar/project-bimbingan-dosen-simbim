<?php
/**
 * Session Management Class
 * Handle all session operations
 */

class Session {
    
    /**
     * Start session if not already started
     */
    public static function start() {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
    
    /**
     * Set session data
     * @param string $key Session key
     * @param mixed $value Session value
     */
    public static function set($key, $value) {
        self::start();
        $_SESSION[$key] = $value;
    }
    
    /**
     * Get session data
     * @param string $key Session key
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    public static function get($key, $default = null) {
        self::start();
        return $_SESSION[$key] ?? $default;
    }
    
    /**
     * Check if session key exists
     * @param string $key Session key
     * @return bool
     */
    public static function has($key) {
        self::start();
        return isset($_SESSION[$key]);
    }
    
    /**
     * Remove session data
     * @param string $key Session key
     */
    public static function remove($key) {
        self::start();
        if (isset($_SESSION[$key])) {
            unset($_SESSION[$key]);
        }
    }
    
    /**
     * Destroy all session data
     */
    public static function destroy() {
        self::start();
        session_unset();
        session_destroy();
    }
    
    /**
     * Regenerate session ID
     * @param bool $deleteOldSession Delete old session
     */
    public static function regenerate($deleteOldSession = true) {
        self::start();
        session_regenerate_id($deleteOldSession);
    }
    
    /**
     * Set flash message
     * @param string $type Message type (success, error, warning, info)
     * @param string $message Message content
     */
    public static function setFlash($type, $message) {
        self::start();
        $_SESSION['flash'][$type] = $message;
    }
    
    /**
     * Get flash message by type
     * @param string $type Message type (optional)
     * @return mixed
     */
    public static function getFlash($type = null) {
        self::start();
        
        if ($type === null) {
            // Return all flash messages and clear
            if (isset($_SESSION['flash'])) {
                $flash = $_SESSION['flash'];
                unset($_SESSION['flash']);
                return $flash;
            }
            return null;
        }
        
        // Return specific type and clear it
        if (isset($_SESSION['flash'][$type])) {
            $message = $_SESSION['flash'][$type];
            unset($_SESSION['flash'][$type]);
            return $message;
        }
        
        return null;
    }
    
    /**
     * Check if flash message exists
     * @param string $type Message type
     * @return bool
     */
    public static function hasFlash($type = null) {
        self::start();
        
        if ($type === null) {
            return isset($_SESSION['flash']) && !empty($_SESSION['flash']);
        }
        
        return isset($_SESSION['flash'][$type]);
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    public static function isLoggedIn() {
        self::start();
        return isset($_SESSION[SESSION_LOGGED_IN]) && $_SESSION[SESSION_LOGGED_IN] === true;
    }
    
    /**
     * Set user session data after login
     * @param array $userData User data from database
     */
    public static function login($userData) {
        self::start();
        self::regenerate();
        
        // Clear old CSRF token and generate new one after login
        unset($_SESSION[SESSION_CSRF_TOKEN]);
        
        $_SESSION[SESSION_LOGGED_IN] = true;
        $_SESSION[SESSION_USER_ID] = $userData['id'];
        $_SESSION[SESSION_USER_ROLE] = $userData['role'];
        $_SESSION[SESSION_USER_NAME] = $userData['full_name'];
        $_SESSION[SESSION_USER_EMAIL] = $userData['email'];
        $_SESSION['user'] = $userData;
        $_SESSION['login_time'] = time();
        $_SESSION['last_activity'] = time();
    }
    
    /**
     * Logout user and destroy session
     */
    public static function logout() {
        self::destroy();
        redirect('auth/login');
    }
    
    /**
     * Check session timeout
     * @return bool True if session is expired
     */
    public static function isExpired() {
        self::start();
        
        if (!isset($_SESSION['last_activity'])) {
            return true;
        }
        
        $elapsed = time() - $_SESSION['last_activity'];
        
        if ($elapsed > SESSION_LIFETIME) {
            return true;
        }
        
        // Update last activity time
        $_SESSION['last_activity'] = time();
        return false;
    }
    
    /**
     * Get user ID from session
     * @return int|null
     */
    public static function getUserId() {
        return self::get(SESSION_USER_ID);
    }
    
    /**
     * Get user role from session
     * @return string|null
     */
    public static function getUserRole() {
        return self::get(SESSION_USER_ROLE);
    }
    
    /**
     * Get user name from session
     * @return string|null
     */
    public static function getUserName() {
        return self::get(SESSION_USER_NAME);
    }
    
    /**
     * Check if user has specific role
     * @param string $role Role to check
     * @return bool
     */
    public static function hasRole($role) {
        return self::getUserRole() === $role;
    }
}