<?php
/**
 * Application Configuration
 * Define all constants and settings here
 */

// Error Reporting (Development mode)
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Timezone
date_default_timezone_set('Asia/Jakarta');

// Session Configuration (only set if session is not active yet)
if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    ini_set('session.cookie_secure', 0); // Set to 1 if using HTTPS
    ini_set('session.gc_maxlifetime', 1800); // 30 minutes
}

// Application Settings
define('APP_NAME', 'SIMBIM');
define('APP_VERSION', '1.0.0');
define('APP_URL', 'http://localhost/simbim/public');

// Path Configuration
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('CORE_PATH', ROOT_PATH . '/core');
define('CONFIG_PATH', ROOT_PATH . '/config');
define('HELPER_PATH', ROOT_PATH . '/helpers');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('UPLOAD_PATH', PUBLIC_PATH . '/uploads');
define('LOGBOOK_PATH', UPLOAD_PATH . '/logbooks');

// URL Paths
define('BASE_URL', APP_URL . '/');
define('ASSETS_URL', BASE_URL . 'assets/');
define('CSS_URL', ASSETS_URL . 'css/');
define('JS_URL', ASSETS_URL . 'js/');
define('IMG_URL', ASSETS_URL . 'img/');

// File Upload Settings
define('MAX_FILE_SIZE', 5 * 1024 * 1024); // 5MB
define('ALLOWED_EXTENSIONS', ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png']);
define('ALLOWED_MIME_TYPES', [
    'application/pdf',
    'application/msword',
    'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'image/jpeg',
    'image/png'
]);

// Pagination
define('ITEMS_PER_PAGE', 10);

// Session Keys
define('SESSION_USER_ID', 'user_id');
define('SESSION_USER_ROLE', 'user_role');
define('SESSION_USER_NAME', 'user_name');
define('SESSION_USER_EMAIL', 'user_email');
define('SESSION_LOGGED_IN', 'logged_in');
define('SESSION_CSRF_TOKEN', 'csrf_token');

// User Roles
define('ROLE_ADMIN', 'admin');
define('ROLE_DOSEN', 'dosen');
define('ROLE_MAHASISWA', 'mahasiswa');

// Appointment Status
define('STATUS_PENDING', 'pending');
define('STATUS_CONFIRMED', 'confirmed');
define('STATUS_COMPLETED', 'completed');
define('STATUS_CANCELLED', 'cancelled');

// Notification Types
define('NOTIF_BOOKING', 'booking');
define('NOTIF_REMINDER', 'reminder');
define('NOTIF_LOGBOOK', 'logbook');
define('NOTIF_RESCHEDULE', 'reschedule');
define('NOTIF_CANCELLATION', 'cancellation');

// Day of Week (for availability schedules)
define('DAY_MINGGU', 0);
define('DAY_SENIN', 1);
define('DAY_SELASA', 2);
define('DAY_RABU', 3);
define('DAY_KAMIS', 4);
define('DAY_JUMAT', 5);
define('DAY_SABTU', 6);

// Slot Duration Options (in minutes)
define('SLOT_DURATIONS', [15, 30, 45, 60, 90, 120]);

// Default Settings
define('DEFAULT_SLOT_DURATION', 30);
define('DEFAULT_MAX_QUOTA', 3);
define('DEFAULT_AUTO_APPROVE', 1);

// Security
define('PASSWORD_MIN_LENGTH', 8);
define('SESSION_LIFETIME', 1800); // 30 minutes
define('REMEMBER_ME_LIFETIME', 604800); // 7 days

// Email Configuration (Gmail SMTP)
// To use Gmail, you need to:
// 1. Enable 2-Step Verification in your Google Account
// 2. Generate an App Password at https://myaccount.google.com/apppasswords
// 3. Use the App Password (16 characters) as EMAIL_PASSWORD
define('EMAIL_ENABLED', false); // Set to true to enable email notifications
define('EMAIL_HOST', 'smtp.gmail.com');
define('EMAIL_PORT', 587);
define('EMAIL_USERNAME', ''); // Your Gmail address
define('EMAIL_PASSWORD', ''); // Your Gmail App Password (16 characters, no spaces)
define('EMAIL_ENCRYPTION', 'tls'); // tls or ssl
define('EMAIL_FROM', ''); // Sender email (usually same as EMAIL_USERNAME)
define('EMAIL_FROM_NAME', APP_NAME); // Sender name
define('EMAIL_REPLY_TO', ''); // Optional: Reply-to email
define('EMAIL_DEBUG', false); // Set to true for debugging SMTP issues

// Messages
define('MSG_SUCCESS', 'success');
define('MSG_ERROR', 'error');
define('MSG_WARNING', 'warning');
define('MSG_INFO', 'info');

/**
 * Autoloader function
 */
spl_autoload_register(function ($class) {
    $paths = [
        CORE_PATH . '/' . $class . '.php',
        HELPER_PATH . '/' . $class . '.php',
        APP_PATH . '/models/' . $class . '.php',
        APP_PATH . '/controllers/' . $class . '.php',
    ];
    
    foreach ($paths as $path) {
        if (file_exists($path)) {
            require_once $path;
            return;
        }
    }
});

/**
 * Helper function to get base URL
 */
function base_url($path = '') {
    return BASE_URL . ltrim($path, '/');
}

/**
 * Helper function to get asset URL
 */
function asset($path = '') {
    return ASSETS_URL . ltrim($path, '/');
}

/**
 * Helper function to redirect
 */
function redirect($url) {
    header("Location: " . base_url($url));
    exit;
}

/**
 * Helper function to sanitize output
 */
function e($string) {
    return htmlspecialchars($string, ENT_QUOTES, 'UTF-8');
}

/**
 * Helper function to format date
 */
function format_date($date, $format = 'd M Y') {
    return date($format, strtotime($date));
}

/**
 * Helper function to format time
 */
function format_time($time, $format = 'H:i') {
    return date($format, strtotime($time));
}

/**
 * Helper function to get day name in Indonesian
 */
function get_day_name($day_number) {
    $days = [
        0 => 'Minggu',
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu'
    ];
    return $days[$day_number] ?? '';
}

/**
 * Helper function to get status badge color
 */
function get_status_color($status) {
    $colors = [
        STATUS_PENDING => 'warning',
        STATUS_CONFIRMED => 'info',
        STATUS_COMPLETED => 'success',
        STATUS_CANCELLED => 'danger'
    ];
    return $colors[$status] ?? 'secondary';
}

/**
 * Helper function to generate random string
 */
function generate_random_string($length = 32) {
    return bin2hex(random_bytes($length / 2));
}