<?php
/**
 * Base Controller Class
 * All controllers should extend this class
 */

class Controller {
    
    /**
     * Load view file
     * @param string $view View file path (relative to app/views/)
     * @param array $data Data to pass to view
     * @param bool $return Return as string instead of echo
     * @return string|void
     */
    protected function view($view, $data = [], $return = false) {
        extract($data);
        
        $viewFile = APP_PATH . '/views/' . $view . '.php';
        
        if (!file_exists($viewFile)) {
            die("View file not found: {$view}");
        }
        
        if ($return) {
            ob_start();
            require $viewFile;
            return ob_get_clean();
        }
        
        require $viewFile;
    }
    
    /**
     * Load model
     * @param string $model Model name
     * @return object Model instance
     */
    protected function model($model) {
        $modelFile = APP_PATH . '/models/' . $model . '.php';
        
        if (!file_exists($modelFile)) {
            die("Model file not found: {$model}");
        }
        
        require_once $modelFile;
        return new $model();
    }
    
    /**
     * Set flash message
     * @param string $type Message type (success, error, warning, info)
     * @param string $message Message content
     */
    protected function setFlash($type, $message) {
        Session::setFlash($type, $message);
    }
    
    /**
     * Get flash message
     * @return array|null
     */
    protected function getFlash() {
        return Session::getFlash();
    }
    
    /**
     * Redirect to URL
     * @param string $url URL path
     */
    protected function redirect($url) {
        redirect($url);
    }
    
    /**
     * Get POST data
     * @param string|null $key Specific key or null for all
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    protected function post($key = null, $default = null) {
        if ($key === null) {
            return $_POST;
        }
        return $_POST[$key] ?? $default;
    }
    
    /**
     * Get GET data
     * @param string|null $key Specific key or null for all
     * @param mixed $default Default value if key not found
     * @return mixed
     */
    protected function get($key = null, $default = null) {
        if ($key === null) {
            return $_GET;
        }
        return $_GET[$key] ?? $default;
    }
    
    /**
     * Check if request is POST
     * @return bool
     */
    protected function isPost() {
        return $_SERVER['REQUEST_METHOD'] === 'POST';
    }
    
    /**
     * Check if request is GET
     * @return bool
     */
    protected function isGet() {
        return $_SERVER['REQUEST_METHOD'] === 'GET';
    }
    
    /**
     * Check if request is AJAX
     * @return bool
     */
    protected function isAjax() {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
    }
    
    /**
     * Return JSON response
     * @param mixed $data Data to encode
     * @param int $statusCode HTTP status code
     */
    protected function json($data, $statusCode = 200) {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    /**
     * Validate CSRF token
     * @return bool
     */
    protected function validateCsrf() {
        return Security::validateCsrfToken($this->post('csrf_token'));
    }
    
    /**
     * Check if user is logged in
     * @return bool
     */
    protected function isLoggedIn() {
        return Session::isLoggedIn();
    }
    
    /**
     * Get current user data
     * @return array|null
     */
    protected function currentUser() {
        return Session::get('user');
    }
    
    /**
     * Get current user ID
     * @return int|null
     */
    protected function currentUserId() {
        return Session::get(SESSION_USER_ID);
    }
    
    /**
     * Get current user role
     * @return string|null
     */
    protected function currentUserRole() {
        return Session::get(SESSION_USER_ROLE);
    }
    
    /**
     * Check if current user has specific role
     * @param string $role Role to check
     * @return bool
     */
    protected function hasRole($role) {
        return $this->currentUserRole() === $role;
    }
    
    /**
     * Require authentication
     * Redirect to login if not logged in
     */
    protected function requireAuth() {
        if (!$this->isLoggedIn()) {
            $this->setFlash(MSG_WARNING, 'Silakan login terlebih dahulu');
            $this->redirect('auth/login');
        }
    }
    
    /**
     * Require specific role
     * @param string|array $roles Required role(s)
     */
    protected function requireRole($roles) {
        $this->requireAuth();
        
        if (!is_array($roles)) {
            $roles = [$roles];
        }
        
        if (!in_array($this->currentUserRole(), $roles)) {
            $this->setFlash(MSG_ERROR, 'Anda tidak memiliki akses ke halaman ini');
            $this->redirect($this->getDefaultRoute());
        }
    }
    
    /**
     * Get default route based on user role
     * @return string
     */
    protected function getDefaultRoute() {
        $role = $this->currentUserRole();
        
        switch ($role) {
            case ROLE_ADMIN:
                return 'admin/dashboard';
            case ROLE_DOSEN:
                return 'dosen/dashboard';
            case ROLE_MAHASISWA:
                return 'mahasiswa/dashboard';
            default:
                return 'auth/login';
        }
    }
}