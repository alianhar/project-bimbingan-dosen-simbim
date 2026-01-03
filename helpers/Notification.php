<?php
/**
 * Notification Helper
 * Handle in-app notifications and email notifications
 */

class Notification {
    private static $db = null;
    
    // Notification types
    const TYPE_BOOKING = 'booking';
    const TYPE_REMINDER = 'reminder';
    const TYPE_LOGBOOK = 'logbook';
    const TYPE_RESCHEDULE = 'reschedule';
    const TYPE_CANCELLATION = 'cancellation';
    const TYPE_SYSTEM = 'system';
    const TYPE_FEEDBACK = 'feedback';
    
    /**
     * Get database connection
     */
    private static function getDb() {
        if (self::$db === null) {
            require_once CONFIG_PATH . '/database.php';
            $database = new Database();
            self::$db = $database->getConnection();
        }
        return self::$db;
    }
    
    /**
     * Create a notification
     * 
     * @param int $userId User to notify
     * @param string $title Notification title
     * @param string $message Notification message
     * @param string $type Notification type
     * @param int|null $referenceId Related appointment ID
     * @param bool $sendEmail Also send email notification
     * @return int|false Notification ID or false on failure
     */
    public static function create($userId, $title, $message, $type = 'booking', $referenceId = null, $sendEmail = true) {
        try {
            $db = self::getDb();
            
            // Handle type that might not be in ENUM
            $validTypes = ['booking', 'reminder', 'logbook', 'reschedule', 'cancellation'];
            if (!in_array($type, $validTypes)) {
                $type = 'booking'; // fallback to booking
            }
            
            $sql = "INSERT INTO notifications (user_id, title, message, type, reference_id, created_at)
                    VALUES (:user_id, :title, :message, :type, :reference_id, NOW())";
            
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->bindValue(':title', $title);
            $stmt->bindValue(':message', $message);
            $stmt->bindValue(':type', $type);
            $stmt->bindValue(':reference_id', $referenceId, $referenceId ? PDO::PARAM_INT : PDO::PARAM_NULL);
            
            if ($stmt->execute()) {
                $notificationId = $db->lastInsertId();
                
                // Send email if enabled
                if ($sendEmail && defined('EMAIL_ENABLED') && EMAIL_ENABLED) {
                    self::sendEmailNotification($userId, $title, $message);
                }
                
                return $notificationId;
            }
            
            return false;
        } catch (PDOException $e) {
            error_log("Notification create error: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Send email notification
     */
    private static function sendEmailNotification($userId, $title, $message) {
        try {
            // Get user email
            $db = self::getDb();
            $stmt = $db->prepare("SELECT email, full_name FROM users WHERE id = :id");
            $stmt->bindValue(':id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if ($user && $user['email']) {
                require_once HELPER_PATH . '/Mailer.php';
                return Mailer::send(
                    $user['email'],
                    $user['full_name'],
                    $title,
                    $message
                );
            }
        } catch (Exception $e) {
            error_log("Email notification error: " . $e->getMessage());
        }
        return false;
    }
    
    /**
     * Get unread count for user
     */
    public static function getUnreadCount($userId) {
        try {
            $db = self::getDb();
            $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id AND is_read = 0";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    /**
     * Get notifications for user
     */
    public static function getForUser($userId, $limit = 10, $offset = 0, $unreadOnly = false) {
        try {
            $db = self::getDb();
            
            $sql = "SELECT n.*, a.appointment_date, a.start_time
                    FROM notifications n
                    LEFT JOIN appointments a ON n.reference_id = a.id
                    WHERE n.user_id = :user_id";
            
            if ($unreadOnly) {
                $sql .= " AND n.is_read = 0";
            }
            
            $sql .= " ORDER BY n.created_at DESC LIMIT {$limit} OFFSET {$offset}";
            
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            return [];
        }
    }
    
    /**
     * Get recent notifications (for navbar dropdown)
     */
    public static function getRecent($userId, $limit = 5) {
        return self::getForUser($userId, $limit, 0, false);
    }
    
    /**
     * Mark notification as read
     */
    public static function markAsRead($notificationId, $userId = null) {
        try {
            $db = self::getDb();
            
            $sql = "UPDATE notifications SET is_read = 1 WHERE id = :id";
            $params = [':id' => $notificationId];
            
            if ($userId) {
                $sql .= " AND user_id = :user_id";
                $params[':user_id'] = $userId;
            }
            
            $stmt = $db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, is_int($value) ? PDO::PARAM_INT : PDO::PARAM_STR);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Mark all notifications as read for user
     */
    public static function markAllAsRead($userId) {
        try {
            $db = self::getDb();
            $sql = "UPDATE notifications SET is_read = 1 WHERE user_id = :user_id AND is_read = 0";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Delete a notification
     */
    public static function delete($notificationId, $userId = null) {
        try {
            $db = self::getDb();
            
            $sql = "DELETE FROM notifications WHERE id = :id";
            $params = [':id' => $notificationId];
            
            if ($userId) {
                $sql .= " AND user_id = :user_id";
                $params[':user_id'] = $userId;
            }
            
            $stmt = $db->prepare($sql);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value, PDO::PARAM_INT);
            }
            
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Delete old notifications (cleanup)
     */
    public static function cleanOld($days = 30) {
        try {
            $db = self::getDb();
            $sql = "DELETE FROM notifications WHERE created_at < DATE_SUB(NOW(), INTERVAL :days DAY) AND is_read = 1";
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':days', $days, PDO::PARAM_INT);
            return $stmt->execute();
        } catch (PDOException $e) {
            return false;
        }
    }
    
    /**
     * Get total count for pagination
     */
    public static function getTotalCount($userId, $unreadOnly = false) {
        try {
            $db = self::getDb();
            $sql = "SELECT COUNT(*) as count FROM notifications WHERE user_id = :user_id";
            
            if ($unreadOnly) {
                $sql .= " AND is_read = 0";
            }
            
            $stmt = $db->prepare($sql);
            $stmt->bindValue(':user_id', $userId, PDO::PARAM_INT);
            $stmt->execute();
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
            return (int)$result['count'];
        } catch (PDOException $e) {
            return 0;
        }
    }
    
    // =========================================
    // NOTIFICATION TEMPLATES
    // =========================================
    
    /**
     * Notify mahasiswa: booking confirmed
     */
    public static function notifyBookingConfirmed($appointmentId, $mahasiswaUserId, $dosenName, $date, $time) {
        $title = "Bimbingan Dikonfirmasi";
        $message = "Pengajuan bimbingan Anda dengan {$dosenName} pada tanggal " . 
                   date('d M Y', strtotime($date)) . " pukul {$time} telah dikonfirmasi.";
        
        return self::create($mahasiswaUserId, $title, $message, self::TYPE_BOOKING, $appointmentId);
    }
    
    /**
     * Notify mahasiswa: booking rejected
     */
    public static function notifyBookingRejected($appointmentId, $mahasiswaUserId, $dosenName, $reason = '') {
        $title = "Bimbingan Ditolak";
        $message = "Pengajuan bimbingan Anda dengan {$dosenName} telah ditolak.";
        if ($reason) {
            $message .= " Alasan: {$reason}";
        }
        
        return self::create($mahasiswaUserId, $title, $message, self::TYPE_CANCELLATION, $appointmentId);
    }
    
    /**
     * Notify mahasiswa: booking completed (reminder to fill logbook)
     */
    public static function notifyBookingCompleted($appointmentId, $mahasiswaUserId, $dosenName) {
        $title = "Bimbingan Selesai - Isi Logbook";
        $message = "Bimbingan Anda dengan {$dosenName} telah selesai. Jangan lupa mengisi logbook untuk dokumentasi.";
        
        return self::create($mahasiswaUserId, $title, $message, self::TYPE_LOGBOOK, $appointmentId);
    }
    
    /**
     * Notify mahasiswa: logbook feedback from dosen
     */
    public static function notifyLogbookFeedback($appointmentId, $mahasiswaUserId, $dosenName, $approved) {
        if ($approved) {
            $title = "Logbook Disetujui";
            $message = "Logbook bimbingan Anda telah disetujui oleh {$dosenName}.";
        } else {
            $title = "Logbook Perlu Revisi";
            $message = "Logbook bimbingan Anda perlu direvisi. Silakan cek feedback dari {$dosenName}.";
        }
        
        return self::create($mahasiswaUserId, $title, $message, self::TYPE_LOGBOOK, $appointmentId);
    }
    
    /**
     * Notify dosen: new booking request
     */
    public static function notifyNewBooking($appointmentId, $dosenUserId, $mahasiswaName, $date, $time) {
        $title = "Pengajuan Bimbingan Baru";
        $message = "{$mahasiswaName} mengajukan bimbingan pada tanggal " . 
                   date('d M Y', strtotime($date)) . " pukul {$time}.";
        
        return self::create($dosenUserId, $title, $message, self::TYPE_BOOKING, $appointmentId);
    }
    
    /**
     * Notify dosen: mahasiswa submitted logbook
     */
    public static function notifyLogbookSubmitted($appointmentId, $dosenUserId, $mahasiswaName) {
        $title = "Logbook Baru";
        $message = "{$mahasiswaName} telah mengisi logbook bimbingan. Silakan review.";
        
        return self::create($dosenUserId, $title, $message, self::TYPE_LOGBOOK, $appointmentId);
    }
    
    /**
     * Notify dosen: logbook updated after revision
     */
    public static function notifyLogbookUpdated($appointmentId, $dosenUserId, $mahasiswaName) {
        $title = "Logbook Diperbarui";
        $message = "{$mahasiswaName} telah memperbarui logbook setelah revisi. Silakan review kembali.";
        
        return self::create($dosenUserId, $title, $message, self::TYPE_LOGBOOK, $appointmentId);
    }
    
    /**
     * Send reminder for upcoming appointment
     */
    public static function notifyUpcomingAppointment($appointmentId, $userId, $partnerName, $date, $time, $isMahasiswa = true) {
        $title = "Reminder: Bimbingan Besok";
        $role = $isMahasiswa ? "dengan dosen" : "dengan mahasiswa";
        $message = "Pengingat: Anda memiliki jadwal bimbingan {$role} {$partnerName} besok " .
                   "tanggal " . date('d M Y', strtotime($date)) . " pukul {$time}.";
        
        return self::create($userId, $title, $message, self::TYPE_REMINDER, $appointmentId);
    }
    
    /**
     * Get notification icon based on type
     */
    public static function getIcon($type) {
        $icons = [
            'booking' => 'calendar-check',
            'reminder' => 'bell',
            'logbook' => 'book',
            'reschedule' => 'clock',
            'cancellation' => 'times-circle',
            'system' => 'info-circle',
            'feedback' => 'comment'
        ];
        
        return $icons[$type] ?? 'bell';
    }
    
    /**
     * Get notification color based on type
     */
    public static function getColor($type) {
        $colors = [
            'booking' => 'primary',
            'reminder' => 'warning',
            'logbook' => 'info',
            'reschedule' => 'secondary',
            'cancellation' => 'danger',
            'system' => 'dark',
            'feedback' => 'success'
        ];
        
        return $colors[$type] ?? 'secondary';
    }
}
