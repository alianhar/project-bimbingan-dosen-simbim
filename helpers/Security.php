<?php
/**
 * Security Helper Class
 * Handle security-related functions
 */

class Security {
    
    /**
     * Hash password using bcrypt
     * @param string $password Plain text password
     * @return string Hashed password
     */
    public static function hashPassword($password) {
        return password_hash($password, PASSWORD_BCRYPT);
    }
    
    /**
     * Verify password against hash
     * @param string $password Plain text password
     * @param string $hash Hashed password
     * @return bool
     */
    public static function verifyPassword($password, $hash) {
        return password_verify($password, $hash);
    }
    
    /**
     * Generate CSRF token
     * @return string
     */
    public static function generateCsrfToken() {
        Session::start();
        
        if (!Session::has(SESSION_CSRF_TOKEN)) {
            $token = bin2hex(random_bytes(32));
            Session::set(SESSION_CSRF_TOKEN, $token);
        }
        
        return Session::get(SESSION_CSRF_TOKEN);
    }
    
    /**
     * Validate CSRF token
     * @param string $token Token to validate
     * @return bool
     */
    public static function validateCsrfToken($token) {
        Session::start();
        
        if (!Session::has(SESSION_CSRF_TOKEN)) {
            return false;
        }
        
        return hash_equals(Session::get(SESSION_CSRF_TOKEN), $token);
    }
    
    /**
     * Sanitize string for output
     * @param string $string String to sanitize
     * @return string
     */
    public static function sanitize($string) {
        return htmlspecialchars(trim($string), ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Clean input data
     * @param mixed $data Data to clean
     * @return mixed
     */
    public static function cleanInput($data) {
        if (is_array($data)) {
            return array_map([self::class, 'cleanInput'], $data);
        }
        
        return trim(strip_tags($data));
    }
    
    /**
     * Validate email address
     * @param string $email Email to validate
     * @return bool
     */
    public static function validateEmail($email) {
        return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
    }
    
    /**
     * Generate random token
     * @param int $length Token length
     * @return string
     */
    public static function generateToken($length = 32) {
        return bin2hex(random_bytes($length / 2));
    }
    
    /**
     * Get client IP address
     * @return string
     */
    public static function getClientIp() {
        $ip = '';
        
        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        }
        
        return filter_var($ip, FILTER_VALIDATE_IP) ? $ip : '0.0.0.0';
    }
    
    /**
     * Get user agent
     * @return string
     */
    public static function getUserAgent() {
        return $_SERVER['HTTP_USER_AGENT'] ?? '';
    }
    
    /**
     * Prevent XSS in output
     * @param string $string String to escape
     * @return string
     */
    public static function escape($string) {
        return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
    }
    
    /**
     * Generate secure filename
     * @param string $filename Original filename
     * @return string
     */
    public static function generateSecureFilename($filename) {
        $ext = pathinfo($filename, PATHINFO_EXTENSION);
        $name = pathinfo($filename, PATHINFO_FILENAME);
        $name = preg_replace('/[^a-zA-Z0-9_-]/', '', $name);
        $timestamp = time();
        $random = bin2hex(random_bytes(8));
        
        return "{$name}_{$timestamp}_{$random}.{$ext}";
    }
    
    /**
     * Validate file extension
     * @param string $filename Filename to validate
     * @param array $allowedExtensions Allowed extensions
     * @return bool
     */
    public static function validateFileExtension($filename, $allowedExtensions = ALLOWED_EXTENSIONS) {
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        return in_array($ext, $allowedExtensions);
    }
    
    /**
     * Validate file size
     * @param int $fileSize File size in bytes
     * @param int $maxSize Maximum size in bytes
     * @return bool
     */
    public static function validateFileSize($fileSize, $maxSize = MAX_FILE_SIZE) {
        return $fileSize <= $maxSize;
    }
    
    /**
     * Validate MIME type
     * @param string $mimeType MIME type to validate
     * @param array $allowedTypes Allowed MIME types
     * @return bool
     */
    public static function validateMimeType($mimeType, $allowedTypes = ALLOWED_MIME_TYPES) {
        return in_array($mimeType, $allowedTypes);
    }
}