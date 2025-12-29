<?php
/**
 * Admin Controller
 * Handle admin panel operations
 */

class AdminController extends Controller {
    private $userModel;
    private $dosenModel;
    private $mahasiswaModel;
    
    public function __construct() {
        $this->requireRole(ROLE_ADMIN);
        $this->userModel = $this->model('User');
    }
    
    /**
     * Lazy load Dosen model
     */
    private function getDosenModel() {
        if (!$this->dosenModel) {
            $this->dosenModel = $this->model('Dosen');
        }
        return $this->dosenModel;
    }
    
    /**
     * Lazy load Mahasiswa model
     */
    private function getMahasiswaModel() {
        if (!$this->mahasiswaModel) {
            $this->mahasiswaModel = $this->model('Mahasiswa');
        }
        return $this->mahasiswaModel;
    }
    
    /**
     * Admin Dashboard
     */
    public function dashboard() {
        // Get statistics
        $stats = $this->userModel->getStatistics();
        
        // Get recent appointments
        $appointmentModel = $this->model('Appointment');
        $recentAppointments = $appointmentModel->getRecentAppointments(5);
        
        $data = [
            'title' => 'Dashboard Admin - ' . APP_NAME,
            'user' => Session::get('user'),
            'stats' => $stats,
            'recentAppointments' => $recentAppointments
        ];
        
        $this->view('admin/dashboard', $data);
    }
    
    // ==========================================
    // DOSEN MANAGEMENT
    // ==========================================
    
    /**
     * List all dosen
     */
    public function dosen() {
        $showAll = $this->get('show') === 'all';
        $dosenList = $this->getDosenModel()->getAllWithUser(!$showAll);
        
        $data = [
            'title' => 'Kelola Dosen - ' . APP_NAME,
            'user' => Session::get('user'),
            'dosenList' => $dosenList,
            'showAll' => $showAll
        ];
        
        $this->view('admin/dosen-list', $data);
    }
    
    /**
     * Show add dosen form
     */
    public function dosenAdd() {
        $data = [
            'title' => 'Tambah Dosen - ' . APP_NAME,
            'user' => Session::get('user'),
            'csrf_token' => Security::generateCsrfToken(),
            'prodiList' => $this->getProdiOptions()
        ];
        
        $this->view('admin/dosen-form', $data);
    }
    
    /**
     * Show edit dosen form
     */
    public function dosenEdit($id = null) {
        if (!$id) {
            $this->setFlash(MSG_ERROR, 'ID Dosen tidak valid');
            $this->redirect('admin/dosen');
            return;
        }
        
        $dosen = $this->getDosenModel()->getWithUser($id);
        
        if (!$dosen) {
            $this->setFlash(MSG_ERROR, 'Data dosen tidak ditemukan');
            $this->redirect('admin/dosen');
            return;
        }
        
        $data = [
            'title' => 'Edit Dosen - ' . APP_NAME,
            'user' => Session::get('user'),
            'dosen' => $dosen,
            'csrf_token' => Security::generateCsrfToken(),
            'prodiList' => $this->getProdiOptions()
        ];
        
        $this->view('admin/dosen-form', $data);
    }
    
    /**
     * Save dosen (create or update)
     */
    public function dosenSave() {
        if (!$this->isPost()) {
            $this->redirect('admin/dosen');
            return;
        }
        
        if (!$this->validateCsrf()) {
            $this->setFlash(MSG_ERROR, 'Token keamanan tidak valid');
            $this->redirect('admin/dosen');
            return;
        }
        
        $id = $this->post('id');
        $isEdit = !empty($id);
        
        // Validate input
        $validator = new Validator($_POST);
        $validator->required('full_name', 'Nama Lengkap')
                  ->required('email', 'Email')
                  ->email('email', 'Email')
                  ->required('username', 'Username')
                  ->required('nidn', 'NIDN')
                  ->required('prodi', 'Program Studi');
        
        if (!$isEdit) {
            $validator->required('password', 'Password')
                      ->min('password', 6, 'Password');
        }
        
        if ($validator->fails()) {
            $this->setFlash(MSG_ERROR, $validator->getFirstError());
            $this->redirect($isEdit ? "admin/dosenEdit/$id" : 'admin/dosenAdd');
            return;
        }
        
        // Check unique constraints
        $excludeUserId = $isEdit ? $this->getDosenModel()->getById($id)['user_id'] ?? null : null;
        $excludeDosenId = $isEdit ? $id : null;
        
        if ($this->userModel->usernameExists($this->post('username'), $excludeUserId)) {
            $this->setFlash(MSG_ERROR, 'Username sudah digunakan');
            $this->redirect($isEdit ? "admin/dosenEdit/$id" : 'admin/dosenAdd');
            return;
        }
        
        if ($this->userModel->emailExists($this->post('email'), $excludeUserId)) {
            $this->setFlash(MSG_ERROR, 'Email sudah digunakan');
            $this->redirect($isEdit ? "admin/dosenEdit/$id" : 'admin/dosenAdd');
            return;
        }
        
        if ($this->getDosenModel()->nidnExists($this->post('nidn'), $excludeDosenId)) {
            $this->setFlash(MSG_ERROR, 'NIDN sudah digunakan');
            $this->redirect($isEdit ? "admin/dosenEdit/$id" : 'admin/dosenAdd');
            return;
        }
        
        // Prepare data
        $userData = [
            'full_name' => Security::cleanInput($this->post('full_name')),
            'email' => Security::cleanInput($this->post('email')),
            'username' => Security::cleanInput($this->post('username')),
            'is_active' => $this->post('is_active') ? 1 : 0
        ];
        
        if ($this->post('password')) {
            $userData['password'] = $this->post('password');
        }
        
        $dosenData = [
            'nidn' => Security::cleanInput($this->post('nidn')),
            'prodi' => Security::cleanInput($this->post('prodi')),
            'phone' => Security::cleanInput($this->post('phone')),
            'auto_approve' => $this->post('auto_approve') ? 1 : 0
        ];
        
        // Save
        if ($isEdit) {
            $result = $this->getDosenModel()->updateWithUser($id, $userData, $dosenData);
            $message = 'Data dosen berhasil diperbarui';
        } else {
            $result = $this->getDosenModel()->createWithUser($userData, $dosenData);
            $message = 'Dosen baru berhasil ditambahkan';
        }
        
        if ($result) {
            // Log activity
            $this->userModel->logActivity(
                Session::getUserId(),
                $isEdit ? 'update_dosen' : 'create_dosen',
                ($isEdit ? 'Memperbarui' : 'Menambahkan') . ' dosen: ' . $userData['full_name']
            );
            
            $this->setFlash(MSG_SUCCESS, $message);
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal menyimpan data dosen');
        }
        
        $this->redirect('admin/dosen');
    }
    
    /**
     * Toggle dosen active status
     */
    public function dosenToggle($id = null) {
        if (!$id) {
            $this->setFlash(MSG_ERROR, 'ID Dosen tidak valid');
            $this->redirect('admin/dosen');
            return;
        }
        
        $dosen = $this->getDosenModel()->getWithUser($id);
        
        if (!$dosen) {
            $this->setFlash(MSG_ERROR, 'Data dosen tidak ditemukan');
            $this->redirect('admin/dosen');
            return;
        }
        
        $result = $this->userModel->toggleActive($dosen['user_id']);
        
        if ($result) {
            $newStatus = $dosen['is_active'] == 1 ? 'dinonaktifkan' : 'diaktifkan';
            $this->userModel->logActivity(
                Session::getUserId(),
                'toggle_dosen',
                "Akun dosen {$dosen['full_name']} $newStatus"
            );
            $this->setFlash(MSG_SUCCESS, "Akun dosen berhasil $newStatus");
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal mengubah status dosen');
        }
        
        $this->redirect('admin/dosen?show=all');
    }
    
    // ==========================================
    // MAHASISWA MANAGEMENT
    // ==========================================
    
    /**
     * List all mahasiswa
     */
    public function mahasiswa() {
        $showAll = $this->get('show') === 'all';
        $mahasiswaList = $this->getMahasiswaModel()->getAllWithDetails(!$showAll);
        
        $data = [
            'title' => 'Kelola Mahasiswa - ' . APP_NAME,
            'user' => Session::get('user'),
            'mahasiswaList' => $mahasiswaList,
            'showAll' => $showAll
        ];
        
        $this->view('admin/mahasiswa-list', $data);
    }
    
    /**
     * Show add mahasiswa form
     */
    public function mahasiswaAdd() {
        $data = [
            'title' => 'Tambah Mahasiswa - ' . APP_NAME,
            'user' => Session::get('user'),
            'csrf_token' => Security::generateCsrfToken(),
            'prodiList' => $this->getProdiOptions(),
            'dosenList' => $this->getDosenModel()->getForDropdown(),
            'angkatanList' => $this->getAngkatanOptions()
        ];
        
        $this->view('admin/mahasiswa-form', $data);
    }
    
    /**
     * Show edit mahasiswa form
     */
    public function mahasiswaEdit($id = null) {
        if (!$id) {
            $this->setFlash(MSG_ERROR, 'ID Mahasiswa tidak valid');
            $this->redirect('admin/mahasiswa');
            return;
        }
        
        $mahasiswa = $this->getMahasiswaModel()->getWithDetails($id);
        
        if (!$mahasiswa) {
            $this->setFlash(MSG_ERROR, 'Data mahasiswa tidak ditemukan');
            $this->redirect('admin/mahasiswa');
            return;
        }
        
        $data = [
            'title' => 'Edit Mahasiswa - ' . APP_NAME,
            'user' => Session::get('user'),
            'mahasiswa' => $mahasiswa,
            'csrf_token' => Security::generateCsrfToken(),
            'prodiList' => $this->getProdiOptions(),
            'dosenList' => $this->getDosenModel()->getForDropdown(),
            'angkatanList' => $this->getAngkatanOptions()
        ];
        
        $this->view('admin/mahasiswa-form', $data);
    }
    
    /**
     * Save mahasiswa (create or update)
     */
    public function mahasiswaSave() {
        if (!$this->isPost()) {
            $this->redirect('admin/mahasiswa');
            return;
        }
        
        if (!$this->validateCsrf()) {
            $this->setFlash(MSG_ERROR, 'Token keamanan tidak valid');
            $this->redirect('admin/mahasiswa');
            return;
        }
        
        $id = $this->post('id');
        $isEdit = !empty($id);
        
        // Validate input
        $validator = new Validator($_POST);
        $validator->required('full_name', 'Nama Lengkap')
                  ->required('email', 'Email')
                  ->email('email', 'Email')
                  ->required('username', 'Username')
                  ->required('nim', 'NIM')
                  ->required('prodi', 'Program Studi')
                  ->required('angkatan', 'Angkatan')
                  ->required('dosen_pembimbing_1', 'Dosen Pembimbing 1');
        
        if (!$isEdit) {
            $validator->required('password', 'Password')
                      ->min('password', 6, 'Password');
        }
        
        if ($validator->fails()) {
            $this->setFlash(MSG_ERROR, $validator->getFirstError());
            $this->redirect($isEdit ? "admin/mahasiswaEdit/$id" : 'admin/mahasiswaAdd');
            return;
        }
        
        // Check dosen pembimbing tidak sama
        if ($this->post('dosen_pembimbing_2') && 
            $this->post('dosen_pembimbing_1') === $this->post('dosen_pembimbing_2')) {
            $this->setFlash(MSG_ERROR, 'Dosen Pembimbing 1 dan 2 tidak boleh sama');
            $this->redirect($isEdit ? "admin/mahasiswaEdit/$id" : 'admin/mahasiswaAdd');
            return;
        }
        
        // Check unique constraints
        $excludeUserId = $isEdit ? $this->getMahasiswaModel()->getById($id)['user_id'] ?? null : null;
        $excludeMhsId = $isEdit ? $id : null;
        
        if ($this->userModel->usernameExists($this->post('username'), $excludeUserId)) {
            $this->setFlash(MSG_ERROR, 'Username sudah digunakan');
            $this->redirect($isEdit ? "admin/mahasiswaEdit/$id" : 'admin/mahasiswaAdd');
            return;
        }
        
        if ($this->userModel->emailExists($this->post('email'), $excludeUserId)) {
            $this->setFlash(MSG_ERROR, 'Email sudah digunakan');
            $this->redirect($isEdit ? "admin/mahasiswaEdit/$id" : 'admin/mahasiswaAdd');
            return;
        }
        
        if ($this->getMahasiswaModel()->nimExists($this->post('nim'), $excludeMhsId)) {
            $this->setFlash(MSG_ERROR, 'NIM sudah digunakan');
            $this->redirect($isEdit ? "admin/mahasiswaEdit/$id" : 'admin/mahasiswaAdd');
            return;
        }
        
        // Prepare data
        $userData = [
            'full_name' => Security::cleanInput($this->post('full_name')),
            'email' => Security::cleanInput($this->post('email')),
            'username' => Security::cleanInput($this->post('username')),
            'is_active' => $this->post('is_active') ? 1 : 0
        ];
        
        if ($this->post('password')) {
            $userData['password'] = $this->post('password');
        }
        
        $mahasiswaData = [
            'nim' => Security::cleanInput($this->post('nim')),
            'prodi' => Security::cleanInput($this->post('prodi')),
            'angkatan' => (int) $this->post('angkatan'),
            'phone' => Security::cleanInput($this->post('phone')),
            'dosen_pembimbing_1' => (int) $this->post('dosen_pembimbing_1'),
            'dosen_pembimbing_2' => $this->post('dosen_pembimbing_2') ? (int) $this->post('dosen_pembimbing_2') : null
        ];
        
        // Save
        if ($isEdit) {
            $result = $this->getMahasiswaModel()->updateWithUser($id, $userData, $mahasiswaData);
            $message = 'Data mahasiswa berhasil diperbarui';
        } else {
            $result = $this->getMahasiswaModel()->createWithUser($userData, $mahasiswaData);
            $message = 'Mahasiswa baru berhasil ditambahkan';
        }
        
        if ($result) {
            // Log activity
            $this->userModel->logActivity(
                Session::getUserId(),
                $isEdit ? 'update_mahasiswa' : 'create_mahasiswa',
                ($isEdit ? 'Memperbarui' : 'Menambahkan') . ' mahasiswa: ' . $userData['full_name']
            );
            
            $this->setFlash(MSG_SUCCESS, $message);
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal menyimpan data mahasiswa');
        }
        
        $this->redirect('admin/mahasiswa');
    }
    
    /**
     * Toggle mahasiswa active status
     */
    public function mahasiswaToggle($id = null) {
        if (!$id) {
            $this->setFlash(MSG_ERROR, 'ID Mahasiswa tidak valid');
            $this->redirect('admin/mahasiswa');
            return;
        }
        
        $mahasiswa = $this->getMahasiswaModel()->getWithDetails($id);
        
        if (!$mahasiswa) {
            $this->setFlash(MSG_ERROR, 'Data mahasiswa tidak ditemukan');
            $this->redirect('admin/mahasiswa');
            return;
        }
        
        $result = $this->userModel->toggleActive($mahasiswa['user_id']);
        
        if ($result) {
            $newStatus = $mahasiswa['is_active'] == 1 ? 'dinonaktifkan' : 'diaktifkan';
            $this->userModel->logActivity(
                Session::getUserId(),
                'toggle_mahasiswa',
                "Akun mahasiswa {$mahasiswa['full_name']} $newStatus"
            );
            $this->setFlash(MSG_SUCCESS, "Akun mahasiswa berhasil $newStatus");
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal mengubah status mahasiswa');
        }
        
        $this->redirect('admin/mahasiswa?show=all');
    }
    
    // ==========================================
    // USER MANAGEMENT
    // ==========================================
    
    /**
     * List all users
     */
    public function users() {
        $showAll = $this->get('show') === 'all';
        $role = $this->get('role');
        
        $conditions = [];
        if (!$showAll) {
            $conditions['is_active'] = 1;
        }
        if ($role && in_array($role, ['admin', 'dosen', 'mahasiswa'])) {
            $conditions['role'] = $role;
        }
        
        $users = $this->userModel->getAll($conditions, 'role ASC, full_name ASC');
        
        $data = [
            'title' => 'Kelola Pengguna - ' . APP_NAME,
            'user' => Session::get('user'),
            'users' => $users,
            'showAll' => $showAll,
            'filterRole' => $role
        ];
        
        $this->view('admin/users-list', $data);
    }
    
    /**
     * Reset user password
     */
    public function userResetPassword($id = null) {
        if (!$id) {
            $this->setFlash(MSG_ERROR, 'ID User tidak valid');
            $this->redirect('admin/users');
            return;
        }
        
        $user = $this->userModel->getById($id);
        
        if (!$user) {
            $this->setFlash(MSG_ERROR, 'User tidak ditemukan');
            $this->redirect('admin/users');
            return;
        }
        
        // Generate new password
        $newPassword = $this->generateRandomPassword();
        
        $result = $this->userModel->updatePassword($id, $newPassword);
        
        if ($result) {
            $this->userModel->logActivity(
                Session::getUserId(),
                'reset_password',
                "Reset password untuk user: {$user['full_name']}"
            );
            
            // Show the new password to admin
            $this->setFlash(MSG_SUCCESS, "Password berhasil direset. Password baru: <strong>$newPassword</strong> (Catat password ini!)");
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal reset password');
        }
        
        $this->redirect('admin/users');
    }
    
    /**
     * Toggle user active status
     */
    public function userToggle($id = null) {
        if (!$id) {
            $this->setFlash(MSG_ERROR, 'ID User tidak valid');
            $this->redirect('admin/users');
            return;
        }
        
        $user = $this->userModel->getById($id);
        
        if (!$user) {
            $this->setFlash(MSG_ERROR, 'User tidak ditemukan');
            $this->redirect('admin/users');
            return;
        }
        
        // Prevent self-deactivation
        if ($user['id'] == Session::getUserId()) {
            $this->setFlash(MSG_ERROR, 'Tidak dapat menonaktifkan akun sendiri');
            $this->redirect('admin/users');
            return;
        }
        
        $result = $this->userModel->toggleActive($id);
        
        if ($result) {
            $newStatus = $user['is_active'] == 1 ? 'dinonaktifkan' : 'diaktifkan';
            $this->userModel->logActivity(
                Session::getUserId(),
                'toggle_user',
                "Akun {$user['full_name']} $newStatus"
            );
            $this->setFlash(MSG_SUCCESS, "Akun berhasil $newStatus");
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal mengubah status akun');
        }
        
        $this->redirect('admin/users?show=all');
    }
    
    // ==========================================
    // HELPER METHODS
    // ==========================================
    
    /**
     * Get prodi options for dropdown
     */
    private function getProdiOptions() {
        return [
            'Teknik Informatika',
            'Sistem Informasi', 
            'Teknik Komputer',
            'Teknologi Informasi',
            'Ilmu Komputer'
        ];
    }
    
    /**
     * Get angkatan options for dropdown
     */
    private function getAngkatanOptions() {
        $currentYear = (int) date('Y');
        $years = [];
        for ($i = $currentYear; $i >= $currentYear - 6; $i--) {
            $years[] = $i;
        }
        return $years;
    }
    
    /**
     * Generate random password
     */
    private function generateRandomPassword($length = 8) {
        $chars = 'abcdefghijkmnopqrstuvwxyzABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= $chars[random_int(0, strlen($chars) - 1)];
        }
        return $password;
    }
}
