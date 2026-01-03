<?php
/**
 * Notification Controller
 * Handle notification viewing, marking as read, etc.
 */
class NotificationController extends Controller
{
    protected $notification;
    
    public function __construct()
    {
        // Require login for all notification actions
        if (!Session::isLoggedIn()) {
            if ($this->isAjaxRequest()) {
                $this->jsonResponse(['success' => false, 'message' => 'Unauthorized'], 401);
            }
            redirect('auth/login');
        }
    }
    
    /**
     * Notification list page
     */
    public function index()
    {
        $userId = Session::get(SESSION_USER_ID);
        $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
        $limit = 15;
        $offset = ($page - 1) * $limit;
        $filter = isset($_GET['filter']) ? $_GET['filter'] : 'all';
        
        $unreadOnly = ($filter === 'unread');
        
        $notifications = Notification::getForUser($userId, $limit, $offset, $unreadOnly);
        $totalCount = Notification::getTotalCount($userId, $unreadOnly);
        $unreadCount = Notification::getUnreadCount($userId);
        $totalPages = ceil($totalCount / $limit);
        
        $data = [
            'title' => 'Notifikasi',
            'notifications' => $notifications,
            'unreadCount' => $unreadCount,
            'currentPage' => $page,
            'totalPages' => $totalPages,
            'filter' => $filter
        ];
        
        $this->view('notifications/index', $data);
    }
    
    /**
     * Mark single notification as read
     */
    public function markRead($id = null)
    {
        if (!$id) {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        }
        
        if (!$id) {
            if ($this->isAjaxRequest()) {
                $this->jsonResponse(['success' => false, 'message' => 'Invalid notification ID']);
            }
            Session::setFlash(MSG_ERROR, 'ID notifikasi tidak valid');
            redirect('notification');
        }
        
        $userId = Session::get(SESSION_USER_ID);
        $result = Notification::markAsRead($id, $userId);
        
        if ($this->isAjaxRequest()) {
            $this->jsonResponse([
                'success' => $result,
                'message' => $result ? 'Notification marked as read' : 'Failed to mark notification',
                'unreadCount' => Notification::getUnreadCount($userId)
            ]);
        }
        
        redirect('notification');
    }
    
    /**
     * Mark all notifications as read
     */
    public function markAllRead()
    {
        $userId = Session::get(SESSION_USER_ID);
        $result = Notification::markAllAsRead($userId);
        
        if ($this->isAjaxRequest()) {
            $this->jsonResponse([
                'success' => $result,
                'message' => $result ? 'All notifications marked as read' : 'Failed to mark notifications',
                'unreadCount' => 0
            ]);
        }
        
        Session::setFlash(MSG_SUCCESS, 'Semua notifikasi telah ditandai sudah dibaca');
        redirect('notification');
    }
    
    /**
     * Get notifications for header dropdown (AJAX)
     */
    public function getRecent()
    {
        $userId = Session::get(SESSION_USER_ID);
        $notifications = Notification::getRecent($userId, 5);
        $unreadCount = Notification::getUnreadCount($userId);
        
        // Add icon and color to each notification
        foreach ($notifications as &$notif) {
            $notif['icon'] = Notification::getIcon($notif['type']);
            $notif['color'] = Notification::getColor($notif['type']);
            $notif['time_ago'] = $this->timeAgo($notif['created_at']);
        }
        
        $this->jsonResponse([
            'success' => true,
            'notifications' => $notifications,
            'unreadCount' => $unreadCount
        ]);
    }
    
    /**
     * Get unread count (AJAX)
     */
    public function getUnreadCount()
    {
        $userId = Session::get(SESSION_USER_ID);
        $count = Notification::getUnreadCount($userId);
        
        $this->jsonResponse([
            'success' => true,
            'count' => $count
        ]);
    }
    
    /**
     * Delete a notification
     */
    public function delete($id = null)
    {
        if (!$id) {
            $id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        }
        
        if (!$id) {
            if ($this->isAjaxRequest()) {
                $this->jsonResponse(['success' => false, 'message' => 'Invalid notification ID']);
            }
            Session::setFlash(MSG_ERROR, 'ID notifikasi tidak valid');
            redirect('notification');
        }
        
        $userId = Session::get(SESSION_USER_ID);
        $result = Notification::delete($id, $userId);
        
        if ($this->isAjaxRequest()) {
            $this->jsonResponse([
                'success' => $result,
                'message' => $result ? 'Notification deleted' : 'Failed to delete notification',
                'unreadCount' => Notification::getUnreadCount($userId)
            ]);
        }
        
        Session::setFlash(MSG_SUCCESS, 'Notifikasi berhasil dihapus');
        redirect('notification');
    }
    
    /**
     * Check if request is AJAX
     */
    private function isAjaxRequest()
    {
        return !empty($_SERVER['HTTP_X_REQUESTED_WITH']) && 
               strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest';
    }
    
    /**
     * Send JSON response
     */
    private function jsonResponse($data, $statusCode = 200)
    {
        http_response_code($statusCode);
        header('Content-Type: application/json');
        echo json_encode($data);
        exit;
    }
    
    /**
     * Convert timestamp to "time ago" format
     */
    private function timeAgo($datetime)
    {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        
        if ($diff < 60) {
            return 'Baru saja';
        } elseif ($diff < 3600) {
            $mins = floor($diff / 60);
            return $mins . ' menit lalu';
        } elseif ($diff < 86400) {
            $hours = floor($diff / 3600);
            return $hours . ' jam lalu';
        } elseif ($diff < 604800) {
            $days = floor($diff / 86400);
            return $days . ' hari lalu';
        } else {
            return date('d M Y', $time);
        }
    }
}
