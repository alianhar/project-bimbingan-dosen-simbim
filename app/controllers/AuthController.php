<?php
/**
 * Auth Controller
 * Handle authentication: login, logout
 */

class AuthController extends Controller {
    private $userModel;
    
    public function __construct() {
        $this->userModel = $this->model('User');
    }
    
    /**
     * Show login page
     */
    public function login() {
        // Redirect if already logged in
        if ($this->isLoggedIn()) {
            $this->redirect($this->getDefaultRoute());
        }
        
        if ($this->isPost()) {
            $this->handleLogin();
        } else {
            $data = [
                'title' => 'Login - ' . APP_NAME,
                'csrf_token' => Security::generateCsrfToken()
            ];
            
            $this->view('auth/login', $data);
        }
    }
    
    /**
     * Handle login form submission
     */
    private function handleLogin() {
        // Validate CSRF token
        if (!$this->validateCsrf()) {
            $this->setFlash(MSG_ERROR, 'Token keamanan tidak valid');
            $this->redirect('auth/login');
        }
        
        // Get and clean input
        $identifier = Security::cleanInput($this->post('identifier'));
        $password = $this->post('password');
        $remember = $this->post('remember_me') === 'on';
        
        // Validate input
        $validator = new Validator([
            'identifier' => $identifier,
            'password' => $password
        ]);
        
        $validator->required('identifier', 'Username/Email')
                  ->required('password', 'Password')
                  ->min('password', 6, 'Password');
        
        if ($validator->fails()) {
            $this->setFlash(MSG_ERROR, $validator->getFirstError());
            $this->redirect('auth/login');
        }
        
        // Find user
        $user = $this->userModel->findByIdentifier($identifier);
        
        if (!$user) {
            // Use same message for security (don't reveal if user exists)
            $this->setFlash(MSG_ERROR, 'Username/Email atau password salah');
            $this->redirect('auth/login');
            return;
        }
        
        // Verify password first
        if (!Security::verifyPassword($password, $user['password'])) {
            $this->setFlash(MSG_ERROR, 'Username/Email atau password salah');
            $this->redirect('auth/login');
            return;
        }
        
        // Check if user is active (only after password verified)
        if ($user['is_active'] != 1) {
            $this->setFlash(MSG_ERROR, 'Akun Anda tidak aktif. Hubungi administrator');
            $this->redirect('auth/login');
            return;
        }
        
        // Get user details with role info
        $userDetails = $this->userModel->getUserWithDetails($user['id']);
        
        // Set session
        Session::login($userDetails);
        
        // Handle remember me (optional - implement with cookies if needed)
        if ($remember) {
            // TODO: Implement remember me functionality with secure cookies
        }
        
        // Log activity
        $this->userModel->logActivity(
            $user['id'],
            'login',
            'User login dari IP: ' . Security::getClientIp()
        );
        
        // Redirect based on role
        $this->setFlash(MSG_SUCCESS, 'Selamat datang, ' . $user['full_name']);
        $this->redirect($this->getDefaultRoute());
    }
    
    /**
     * Logout user
     */
    public function logout() {
        if ($this->isLoggedIn()) {
            // Log activity before destroying session
            $userId = Session::getUserId();
            $this->userModel->logActivity(
                $userId,
                'logout',
                'User logout dari IP: ' . Security::getClientIp()
            );
        }
        
        Session::logout();
    }
    
    /**
     * Show forgot password page (optional - for future implementation)
     */
    public function forgotPassword() {
        $data = [
            'title' => 'Lupa Password - ' . APP_NAME
        ];
        
        $this->view('auth/forgot-password', $data);
    }
    
    /**
     * Check session validity (for AJAX calls)
     */
    public function checkSession() {
        if (!$this->isAjax()) {
            $this->redirect('auth/login');
        }
        
        $isValid = $this->isLoggedIn() && !Session::isExpired();
        
        $this->json([
            'valid' => $isValid,
            'user' => $isValid ? Session::get('user') : null
        ]);
    }
}