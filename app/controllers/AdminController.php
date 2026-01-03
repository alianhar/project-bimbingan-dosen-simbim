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
        
        // Get appointment statistics
        $appointmentStats = $this->getAppointmentStats();
        
        // Get recent activity logs
        require_once HELPER_PATH . '/Activity.php';
        $recentActivities = Activity::getRecent(null, 10);
        
        // Get monthly statistics for chart
        $monthlyStats = $this->getMonthlyStats();
        
        $data = [
            'title' => 'Dashboard Admin - ' . APP_NAME,
            'user' => Session::get('user'),
            'stats' => $stats,
            'appointmentStats' => $appointmentStats,
            'recentAppointments' => $recentAppointments,
            'recentActivities' => $recentActivities,
            'monthlyStats' => $monthlyStats
        ];
        
        $this->view('admin/dashboard', $data);
    }
    
    /**
     * Get monthly statistics for chart
     */
    private function getMonthlyStats() {
        $appointmentModel = $this->model('Appointment');
        
        $sql = "SELECT 
                    DATE_FORMAT(appointment_date, '%Y-%m') as month,
                    COUNT(*) as total,
                    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
                FROM appointments
                WHERE appointment_date >= DATE_SUB(CURRENT_DATE(), INTERVAL 6 MONTH)
                GROUP BY DATE_FORMAT(appointment_date, '%Y-%m')
                ORDER BY month ASC";
        
        return $appointmentModel->query($sql)->fetchAll();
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
    // ACTIVITY LOG
    // ==========================================
    
    /**
     * Activity Log page
     */
    public function activityLog() {
        $page = (int)($this->get('page') ?? 1);
        $limit = 50;
        $offset = ($page - 1) * $limit;
        
        // Filters
        $filterAction = $this->get('action');
        $filterUser = $this->get('user_id');
        $filterDateFrom = $this->get('date_from');
        $filterDateTo = $this->get('date_to');
        
        // Build query
        $sql = "SELECT 
                    al.*,
                    u.username,
                    u.full_name,
                    u.role
                FROM activity_logs al
                INNER JOIN users u ON al.user_id = u.id
                WHERE 1=1";
        
        $params = [];
        
        if ($filterAction) {
            $sql .= " AND al.action = :action";
            $params[':action'] = $filterAction;
        }
        
        if ($filterUser) {
            $sql .= " AND al.user_id = :user_id";
            $params[':user_id'] = $filterUser;
        }
        
        if ($filterDateFrom) {
            $sql .= " AND DATE(al.created_at) >= :date_from";
            $params[':date_from'] = $filterDateFrom;
        }
        
        if ($filterDateTo) {
            $sql .= " AND DATE(al.created_at) <= :date_to";
            $params[':date_to'] = $filterDateTo;
        }
        
        // Count total for pagination
        $countSql = "SELECT COUNT(*) as total FROM activity_logs al 
                     INNER JOIN users u ON al.user_id = u.id WHERE 1=1";
        
        if ($filterAction) {
            $countSql .= " AND al.action = :action";
        }
        if ($filterUser) {
            $countSql .= " AND al.user_id = :user_id";
        }
        if ($filterDateFrom) {
            $countSql .= " AND DATE(al.created_at) >= :date_from";
        }
        if ($filterDateTo) {
            $countSql .= " AND DATE(al.created_at) <= :date_to";
        }
        
        $countResult = $this->userModel->query($countSql, $params)->fetch();
        $totalRecords = $countResult['total'] ?? 0;
        $totalPages = $totalRecords > 0 ? ceil($totalRecords / $limit) : 1;
        
        // Get data with pagination
        $sql .= " ORDER BY al.created_at DESC LIMIT {$limit} OFFSET {$offset}";
        $logs = $this->userModel->query($sql, $params)->fetchAll();
        
        // Get action types for filter
        $actionTypes = $this->userModel->query("SELECT DISTINCT action FROM activity_logs ORDER BY action")->fetchAll();
        
        // Get users for filter
        $users = $this->userModel->getAll([], 'full_name ASC');
        
        $data = [
            'title' => 'Activity Log - ' . APP_NAME,
            'user' => Session::get('user'),
            'logs' => $logs,
            'actionTypes' => $actionTypes,
            'users' => $users,
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords,
                'limit' => $limit
            ],
            'filters' => [
                'action' => $filterAction,
                'user_id' => $filterUser,
                'date_from' => $filterDateFrom,
                'date_to' => $filterDateTo
            ]
        ];
        
        $this->view('admin/activity-log', $data);
    }
    
    // ==========================================
    // MONITORING BIMBINGAN
    // ==========================================
    
    /**
     * Monitoring Bimbingan page
     */
    public function appointments() {
        $page = (int)($this->get('page') ?? 1);
        $limit = 20;
        $offset = ($page - 1) * $limit;
        
        // Filters
        $filterStatus = $this->get('status');
        $filterDosen = $this->get('dosen_id');
        $filterMahasiswa = $this->get('mahasiswa_id');
        $filterProdi = $this->get('prodi');
        $filterDateFrom = $this->get('date_from');
        $filterDateTo = $this->get('date_to');
        
        $appointmentModel = $this->model('Appointment');
        
        // Build query
        $sql = "SELECT 
                    a.*,
                    u_mhs.full_name as mahasiswa_name,
                    m.nim,
                    m.prodi as mahasiswa_prodi,
                    u_dsn.full_name as dosen_name,
                    d.nidn,
                    d.prodi as dosen_prodi
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u_mhs ON m.user_id = u_mhs.id
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u_dsn ON d.user_id = u_dsn.id
                WHERE 1=1";
        
        $params = [];
        
        if ($filterStatus) {
            $sql .= " AND a.status = :status";
            $params[':status'] = $filterStatus;
        }
        
        if ($filterDosen) {
            $sql .= " AND a.dosen_id = :dosen_id";
            $params[':dosen_id'] = $filterDosen;
        }
        
        if ($filterMahasiswa) {
            $sql .= " AND a.mahasiswa_id = :mahasiswa_id";
            $params[':mahasiswa_id'] = $filterMahasiswa;
        }
        
        if ($filterProdi) {
            $sql .= " AND m.prodi = :prodi";
            $params[':prodi'] = $filterProdi;
        }
        
        if ($filterDateFrom) {
            $sql .= " AND a.appointment_date >= :date_from";
            $params[':date_from'] = $filterDateFrom;
        }
        
        if ($filterDateTo) {
            $sql .= " AND a.appointment_date <= :date_to";
            $params[':date_to'] = $filterDateTo;
        }
        
        // Count total for pagination
        $countSql = "SELECT COUNT(*) as total FROM appointments a
                     INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                     WHERE 1=1";
        if ($filterStatus) $countSql .= " AND a.status = :status";
        if ($filterDosen) $countSql .= " AND a.dosen_id = :dosen_id";
        if ($filterMahasiswa) $countSql .= " AND a.mahasiswa_id = :mahasiswa_id";
        if ($filterProdi) $countSql .= " AND m.prodi = :prodi";
        if ($filterDateFrom) $countSql .= " AND a.appointment_date >= :date_from";
        if ($filterDateTo) $countSql .= " AND a.appointment_date <= :date_to";
        
        $countResult = $appointmentModel->query($countSql, $params)->fetch();
        $totalRecords = $countResult['total'];
        $totalPages = ceil($totalRecords / $limit);
        
        // Get data with pagination
        $sql .= " ORDER BY a.appointment_date DESC, a.start_time DESC LIMIT {$limit} OFFSET {$offset}";
        $appointments = $appointmentModel->query($sql, $params)->fetchAll();
        
        // Get statistics
        $stats = $this->getAppointmentStats();
        
        // Get filter options
        $dosenList = $this->getDosenModel()->getAllWithUser();
        $mahasiswaList = $this->getMahasiswaModel()->getAllWithDetails();
        
        $data = [
            'title' => 'Monitoring Bimbingan - ' . APP_NAME,
            'user' => Session::get('user'),
            'appointments' => $appointments,
            'stats' => $stats,
            'dosenList' => $dosenList,
            'mahasiswaList' => $mahasiswaList,
            'prodiList' => $this->getProdiOptions(),
            'pagination' => [
                'current_page' => $page,
                'total_pages' => $totalPages,
                'total_records' => $totalRecords,
                'limit' => $limit
            ],
            'filters' => [
                'status' => $filterStatus,
                'dosen_id' => $filterDosen,
                'mahasiswa_id' => $filterMahasiswa,
                'prodi' => $filterProdi,
                'date_from' => $filterDateFrom,
                'date_to' => $filterDateTo
            ]
        ];
        
        $this->view('admin/appointments-list', $data);
    }
    
    /**
     * Get appointment statistics
     */
    private function getAppointmentStats() {
        $appointmentModel = $this->model('Appointment');
        
        // Total appointments
        $sql = "SELECT COUNT(*) as total FROM appointments";
        $total = $appointmentModel->query($sql)->fetch()['total'];
        
        // By status
        $sql = "SELECT status, COUNT(*) as count FROM appointments GROUP BY status";
        $byStatus = $appointmentModel->query($sql)->fetchAll();
        $statusCounts = [];
        foreach ($byStatus as $row) {
            $statusCounts[$row['status']] = $row['count'];
        }
        
        // This month
        $sql = "SELECT COUNT(*) as total FROM appointments 
                WHERE MONTH(appointment_date) = MONTH(CURRENT_DATE()) 
                AND YEAR(appointment_date) = YEAR(CURRENT_DATE())";
        $thisMonth = $appointmentModel->query($sql)->fetch()['total'];
        
        // Logbook approved
        $sql = "SELECT COUNT(*) as total FROM appointments WHERE logbook_approved = 1";
        $logbookApproved = $appointmentModel->query($sql)->fetch()['total'];
        
        // Pending logbook (completed but no logbook)
        $sql = "SELECT COUNT(*) as total FROM appointments 
                WHERE status = 'completed' AND (logbook_notes IS NULL OR logbook_notes = '')";
        $pendingLogbook = $appointmentModel->query($sql)->fetch()['total'];
        
        return [
            'total' => $total,
            'pending' => $statusCounts['pending'] ?? 0,
            'confirmed' => $statusCounts['confirmed'] ?? 0,
            'completed' => $statusCounts['completed'] ?? 0,
            'cancelled' => $statusCounts['cancelled'] ?? 0,
            'this_month' => $thisMonth,
            'logbook_approved' => $logbookApproved,
            'pending_logbook' => $pendingLogbook
        ];
    }
    
    // ==========================================
    // LAPORAN / REPORTS
    // ==========================================
    
    /**
     * Reports page
     */
    public function reports() {
        $data = [
            'title' => 'Laporan - ' . APP_NAME,
            'user' => Session::get('user'),
            'dosenList' => $this->getDosenModel()->getAllWithUser(),
            'prodiList' => $this->getProdiOptions()
        ];
        
        $this->view('admin/reports', $data);
    }
    
    /**
     * Generate report
     */
    public function generateReport() {
        $reportType = $this->get('type') ?? 'summary';
        $dateFrom = $this->get('date_from') ?? date('Y-m-01');
        $dateTo = $this->get('date_to') ?? date('Y-m-d');
        $dosenId = $this->get('dosen_id');
        $prodi = $this->get('prodi');
        $format = $this->get('format') ?? 'view';
        
        $appointmentModel = $this->model('Appointment');
        
        $reportData = [];
        
        switch ($reportType) {
            case 'summary':
                $reportData = $this->generateSummaryReport($dateFrom, $dateTo, $prodi);
                break;
            case 'dosen':
                $reportData = $this->generateDosenReport($dateFrom, $dateTo, $dosenId);
                break;
            case 'mahasiswa':
                $reportData = $this->generateMahasiswaReport($dateFrom, $dateTo, $prodi);
                break;
            case 'logbook':
                $reportData = $this->generateLogbookReport($dateFrom, $dateTo, $prodi);
                break;
        }
        
        $data = [
            'title' => 'Hasil Laporan - ' . APP_NAME,
            'user' => Session::get('user'),
            'reportType' => $reportType,
            'dateFrom' => $dateFrom,
            'dateTo' => $dateTo,
            'reportData' => $reportData,
            'dosenList' => $this->getDosenModel()->getAllWithUser(),
            'prodiList' => $this->getProdiOptions()
        ];
        
        if ($format === 'print') {
            $this->view('admin/report-print', $data);
        } else {
            $this->view('admin/report-result', $data);
        }
    }
    
    /**
     * Generate summary report
     */
    private function generateSummaryReport($dateFrom, $dateTo, $prodi = null) {
        $appointmentModel = $this->model('Appointment');
        
        $sql = "SELECT 
                    COUNT(*) as total_bimbingan,
                    SUM(CASE WHEN a.status = 'pending' THEN 1 ELSE 0 END) as pending,
                    SUM(CASE WHEN a.status = 'confirmed' THEN 1 ELSE 0 END) as confirmed,
                    SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.status = 'cancelled' THEN 1 ELSE 0 END) as cancelled,
                    SUM(CASE WHEN a.logbook_approved = 1 THEN 1 ELSE 0 END) as logbook_approved
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";
        
        $params = [':date_from' => $dateFrom, ':date_to' => $dateTo];
        
        if ($prodi) {
            $sql .= " AND m.prodi = :prodi";
            $params[':prodi'] = $prodi;
        }
        
        $summary = $appointmentModel->query($sql, $params)->fetch();
        
        // By prodi
        $sql = "SELECT 
                    m.prodi,
                    COUNT(*) as total
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";
        if ($prodi) {
            $sql .= " AND m.prodi = :prodi";
        }
        $sql .= " GROUP BY m.prodi ORDER BY total DESC";
        
        $byProdi = $appointmentModel->query($sql, $params)->fetchAll();
        
        // Top dosen
        $sql = "SELECT 
                    u.full_name as dosen_name,
                    d.nidn,
                    COUNT(*) as total_bimbingan
                FROM appointments a
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";
        if ($prodi) {
            $sql .= " AND m.prodi = :prodi";
        }
        $sql .= " GROUP BY a.dosen_id ORDER BY total_bimbingan DESC LIMIT 10";
        
        $topDosen = $appointmentModel->query($sql, $params)->fetchAll();
        
        return [
            'summary' => $summary,
            'by_prodi' => $byProdi,
            'top_dosen' => $topDosen
        ];
    }
    
    /**
     * Generate dosen report
     */
    private function generateDosenReport($dateFrom, $dateTo, $dosenId = null) {
        $appointmentModel = $this->model('Appointment');
        
        $sql = "SELECT 
                    u.full_name as dosen_name,
                    d.nidn,
                    d.prodi,
                    COUNT(*) as total_bimbingan,
                    SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.logbook_approved = 1 THEN 1 ELSE 0 END) as logbook_approved,
                    COUNT(DISTINCT a.mahasiswa_id) as unique_mahasiswa
                FROM appointments a
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u ON d.user_id = u.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";
        
        $params = [':date_from' => $dateFrom, ':date_to' => $dateTo];
        
        if ($dosenId) {
            $sql .= " AND a.dosen_id = :dosen_id";
            $params[':dosen_id'] = $dosenId;
        }
        
        $sql .= " GROUP BY a.dosen_id ORDER BY total_bimbingan DESC";
        
        return $appointmentModel->query($sql, $params)->fetchAll();
    }
    
    /**
     * Generate mahasiswa report
     */
    private function generateMahasiswaReport($dateFrom, $dateTo, $prodi = null) {
        $appointmentModel = $this->model('Appointment');
        
        $sql = "SELECT 
                    u.full_name as mahasiswa_name,
                    m.nim,
                    m.prodi,
                    m.angkatan,
                    COUNT(*) as total_bimbingan,
                    SUM(CASE WHEN a.status = 'completed' THEN 1 ELSE 0 END) as completed,
                    SUM(CASE WHEN a.logbook_approved = 1 THEN 1 ELSE 0 END) as logbook_approved
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u ON m.user_id = u.id
                WHERE a.appointment_date BETWEEN :date_from AND :date_to";
        
        $params = [':date_from' => $dateFrom, ':date_to' => $dateTo];
        
        if ($prodi) {
            $sql .= " AND m.prodi = :prodi";
            $params[':prodi'] = $prodi;
        }
        
        $sql .= " GROUP BY a.mahasiswa_id ORDER BY total_bimbingan DESC";
        
        return $appointmentModel->query($sql, $params)->fetchAll();
    }
    
    /**
     * Generate logbook report
     */
    private function generateLogbookReport($dateFrom, $dateTo, $prodi = null) {
        $appointmentModel = $this->model('Appointment');
        
        $sql = "SELECT 
                    u_mhs.full_name as mahasiswa_name,
                    m.nim,
                    m.prodi,
                    u_dsn.full_name as dosen_name,
                    a.appointment_date,
                    a.topic,
                    a.logbook_notes,
                    a.logbook_feedback,
                    a.logbook_approved
                FROM appointments a
                INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
                INNER JOIN users u_mhs ON m.user_id = u_mhs.id
                INNER JOIN dosen d ON a.dosen_id = d.id
                INNER JOIN users u_dsn ON d.user_id = u_dsn.id
                WHERE a.status = 'completed'
                  AND a.appointment_date BETWEEN :date_from AND :date_to";
        
        $params = [':date_from' => $dateFrom, ':date_to' => $dateTo];
        
        if ($prodi) {
            $sql .= " AND m.prodi = :prodi";
            $params[':prodi'] = $prodi;
        }
        
        $sql .= " ORDER BY a.appointment_date DESC";
        
        return $appointmentModel->query($sql, $params)->fetchAll();
    }
    
    // ==========================================
    // SETTINGS / PENGATURAN
    // ==========================================
    
    /**
     * Settings page
     */
    public function settings() {
        // Get current settings from config or database
        $settings = [
            'app_name' => APP_NAME,
            'app_version' => APP_VERSION,
            'max_file_size' => MAX_FILE_SIZE / 1024 / 1024, // Convert to MB
            'allowed_extensions' => implode(', ', ALLOWED_EXTENSIONS),
            'default_slot_duration' => DEFAULT_SLOT_DURATION,
            'default_max_quota' => DEFAULT_MAX_QUOTA,
            'items_per_page' => ITEMS_PER_PAGE
        ];
        
        // Get system stats
        $systemStats = [
            'php_version' => phpversion(),
            'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
            'upload_max_filesize' => ini_get('upload_max_filesize'),
            'post_max_size' => ini_get('post_max_size'),
            'memory_limit' => ini_get('memory_limit'),
            'max_execution_time' => ini_get('max_execution_time'),
            'disk_free_space' => $this->formatBytes(disk_free_space(ROOT_PATH)),
            'uploads_folder_size' => $this->formatBytes($this->getFolderSize(UPLOAD_PATH))
        ];
        
        // Get prodi list
        $sql = "SELECT DISTINCT prodi, COUNT(*) as count FROM mahasiswa GROUP BY prodi ORDER BY prodi";
        $prodiStats = $this->userModel->query($sql)->fetchAll();
        
        $data = [
            'title' => 'Pengaturan - ' . APP_NAME,
            'user' => Session::get('user'),
            'settings' => $settings,
            'systemStats' => $systemStats,
            'prodiStats' => $prodiStats
        ];
        
        $this->view('admin/settings', $data);
    }
    
    /**
     * Clean activity logs
     */
    public function cleanLogs() {
        if (!$this->isPost()) {
            $this->redirect('admin/settings');
            return;
        }
        
        $days = (int)($this->post('days') ?? 90);
        
        require_once HELPER_PATH . '/Activity.php';
        $result = Activity::cleanOldLogs($days);
        
        if ($result) {
            Activity::log('clean_logs', "Admin membersihkan log lebih dari {$days} hari");
            $this->setFlash(MSG_SUCCESS, "Log aktivitas berhasil dibersihkan (lebih dari {$days} hari)");
        } else {
            $this->setFlash(MSG_ERROR, 'Gagal membersihkan log');
        }
        
        $this->redirect('admin/settings');
    }
    
    /**
     * Get folder size
     */
    private function getFolderSize($folder) {
        $size = 0;
        if (is_dir($folder)) {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($folder)) as $file) {
                if ($file->isFile()) {
                    $size += $file->getSize();
                }
            }
        }
        return $size;
    }
    
    /**
     * Format bytes to human readable
     */
    private function formatBytes($bytes, $precision = 2) {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        
        $bytes /= pow(1024, $pow);
        
        return round($bytes, $precision) . ' ' . $units[$pow];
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
