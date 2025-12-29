-- ============================================
-- SIMBIM - Sistem Informasi Bimbingan
-- Database Schema v1.0
-- ============================================

-- Create Database
CREATE DATABASE IF NOT EXISTS simbim 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE simbim;

-- ============================================
-- 1. USERS TABLE (Master untuk semua user)
-- ============================================
CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL COMMENT 'bcrypt hashed password',
    role ENUM('admin', 'dosen', 'mahasiswa') NOT NULL,
    full_name VARCHAR(100) NOT NULL,
    is_active TINYINT(1) DEFAULT 1 COMMENT '1=active, 0=inactive',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX idx_role (role),
    INDEX idx_email (email),
    INDEX idx_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 2. DOSEN TABLE (Extended info untuk dosen)
-- ============================================
CREATE TABLE dosen (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED UNIQUE NOT NULL,
    nidn VARCHAR(20) UNIQUE NOT NULL,
    prodi VARCHAR(100) NOT NULL,
    phone VARCHAR(20),
    auto_approve TINYINT(1) DEFAULT 1 COMMENT '1=auto approve booking, 0=manual',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    INDEX idx_nidn (nidn),
    INDEX idx_prodi (prodi)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 3. MAHASISWA TABLE (Extended info)
-- ============================================
CREATE TABLE mahasiswa (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED UNIQUE NOT NULL,
    nim VARCHAR(20) UNIQUE NOT NULL,
    prodi VARCHAR(100) NOT NULL,
    angkatan YEAR NOT NULL,
    phone VARCHAR(20),
    dosen_pembimbing_1 INT UNSIGNED NOT NULL COMMENT 'Pembimbing utama',
    dosen_pembimbing_2 INT UNSIGNED NULL COMMENT 'Pembimbing kedua (optional)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (dosen_pembimbing_1) REFERENCES dosen(id) ON DELETE RESTRICT ON UPDATE CASCADE,
    FOREIGN KEY (dosen_pembimbing_2) REFERENCES dosen(id) ON DELETE SET NULL ON UPDATE CASCADE,
    
    INDEX idx_nim (nim),
    INDEX idx_prodi (prodi),
    INDEX idx_angkatan (angkatan),
    INDEX idx_pembimbing_1 (dosen_pembimbing_1),
    INDEX idx_pembimbing_2 (dosen_pembimbing_2)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 4. AVAILABILITY SCHEDULES (Jadwal tetap dosen)
-- ============================================
CREATE TABLE availability_schedules (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dosen_id INT UNSIGNED NOT NULL,
    day_of_week TINYINT UNSIGNED NOT NULL COMMENT '0=Minggu, 1=Senin, ..., 6=Sabtu',
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    slot_duration INT UNSIGNED DEFAULT 30 COMMENT 'Durasi slot dalam menit',
    max_quota TINYINT UNSIGNED DEFAULT 3 COMMENT 'Max mahasiswa per slot',
    is_active TINYINT(1) DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE ON UPDATE CASCADE,
    
    INDEX idx_dosen_day (dosen_id, day_of_week),
    INDEX idx_active (is_active),
    
    CONSTRAINT chk_day_of_week CHECK (day_of_week BETWEEN 0 AND 6),
    CONSTRAINT chk_time_range CHECK (end_time > start_time),
    CONSTRAINT chk_slot_duration CHECK (slot_duration IN (15, 30, 45, 60, 90, 120))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 5. BLOCKED DATES (Tanggal libur/cuti dosen)
-- ============================================
CREATE TABLE blocked_dates (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    dosen_id INT UNSIGNED NOT NULL,
    blocked_date DATE NOT NULL,
    reason TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE ON UPDATE CASCADE,
    
    UNIQUE KEY unique_block (dosen_id, blocked_date),
    INDEX idx_blocked_date (blocked_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 6. APPOINTMENTS (Booking bimbingan)
-- ============================================
CREATE TABLE appointments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    mahasiswa_id INT UNSIGNED NOT NULL,
    dosen_id INT UNSIGNED NOT NULL,
    appointment_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,
    topic TEXT NOT NULL COMMENT 'Topik/keperluan bimbingan',
    status ENUM('pending', 'confirmed', 'completed', 'cancelled') DEFAULT 'pending',
    cancel_reason TEXT NULL,
    
    -- Logbook fields
    logbook_notes TEXT NULL COMMENT 'Catatan hasil bimbingan dari mahasiswa',
    logbook_feedback TEXT NULL COMMENT 'Feedback dari dosen',
    logbook_approved TINYINT(1) DEFAULT 0 COMMENT '1=approved by dosen',
    file_attachment VARCHAR(255) NULL COMMENT 'Path ke file upload',
    
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    FOREIGN KEY (mahasiswa_id) REFERENCES mahasiswa(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (dosen_id) REFERENCES dosen(id) ON DELETE CASCADE ON UPDATE CASCADE,
    
    INDEX idx_mahasiswa (mahasiswa_id),
    INDEX idx_dosen (dosen_id),
    INDEX idx_date (appointment_date),
    INDEX idx_status (status),
    INDEX idx_datetime (appointment_date, start_time),
    INDEX idx_logbook_approved (logbook_approved),
    
    CONSTRAINT chk_time_range CHECK (end_time > start_time)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 7. NOTIFICATIONS (In-app notification)
-- ============================================
CREATE TABLE notifications (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    type ENUM('booking', 'reminder', 'logbook', 'reschedule', 'cancellation') NOT NULL,
    reference_id INT UNSIGNED NULL COMMENT 'FK ke appointments.id',
    is_read TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    FOREIGN KEY (reference_id) REFERENCES appointments(id) ON DELETE SET NULL ON UPDATE CASCADE,
    
    INDEX idx_user_read (user_id, is_read),
    INDEX idx_created (created_at DESC),
    INDEX idx_type (type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- 8. ACTIVITY LOGS (Audit trail - Optional)
-- ============================================
CREATE TABLE activity_logs (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    action VARCHAR(100) NOT NULL COMMENT 'create_appointment, update_user, etc',
    description TEXT NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE ON UPDATE CASCADE,
    
    INDEX idx_user (user_id),
    INDEX idx_action (action),
    INDEX idx_created (created_at DESC)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- DUMMY DATA FOR TESTING
-- ============================================

-- 1. Insert Users
-- Password untuk semua user: "password123" (hashed dengan bcrypt)
-- Hash: $2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi

INSERT INTO users (username, email, password, role, full_name, is_active) VALUES
-- Admin
('admin', 'admin@simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator', 1),

-- Dosen
('dosen1', 'dosen1@simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', 'Dr. Budi Santoso, M.Kom', 1),
('dosen2', 'dosen2@simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', 'Dr. Siti Aminah, M.T', 1),
('dosen3', 'dosen3@simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'dosen', 'Ir. Ahmad Dahlan, M.Sc', 1),

-- Mahasiswa
('mahasiswa1', 'mahasiswa1@student.simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 'Andi Pratama', 1),
('mahasiswa2', 'mahasiswa2@student.simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 'Dewi Lestari', 1),
('mahasiswa3', 'mahasiswa3@student.simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 'Rudi Hermawan', 1),
('mahasiswa4', 'mahasiswa4@student.simbim.ac.id', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'mahasiswa', 'Sari Indah', 1);

-- 2. Insert Dosen
INSERT INTO dosen (user_id, nidn, prodi, phone, auto_approve) VALUES
(2, '0101018901', 'Teknik Informatika', '081234567890', 1),
(3, '0102018902', 'Sistem Informasi', '081234567891', 0),
(4, '0103018903', 'Teknik Komputer', '081234567892', 1);

-- 3. Insert Mahasiswa
INSERT INTO mahasiswa (user_id, nim, prodi, angkatan, phone, dosen_pembimbing_1, dosen_pembimbing_2) VALUES
(5, '21010001', 'Teknik Informatika', 2021, '085234567890', 1, 2),
(6, '21010002', 'Teknik Informatika', 2021, '085234567891', 1, 3),
(7, '22020001', 'Sistem Informasi', 2022, '085234567892', 2, 1),
(8, '22020002', 'Sistem Informasi', 2022, '085234567893', 2, 3);

-- 4. Insert Availability Schedules
-- Dosen 1: Senin 09:00-12:00, Rabu 13:00-16:00
INSERT INTO availability_schedules (dosen_id, day_of_week, start_time, end_time, slot_duration, max_quota, is_active) VALUES
(1, 1, '09:00:00', '12:00:00', 30, 3, 1),  -- Senin
(1, 3, '13:00:00', '16:00:00', 30, 3, 1);  -- Rabu

-- Dosen 2: Selasa 10:00-12:00, Kamis 14:00-17:00
INSERT INTO availability_schedules (dosen_id, day_of_week, start_time, end_time, slot_duration, max_quota, is_active) VALUES
(2, 2, '10:00:00', '12:00:00', 60, 2, 1),  -- Selasa
(2, 4, '14:00:00', '17:00:00', 60, 2, 1);  -- Kamis

-- Dosen 3: Senin 13:00-15:00, Jumat 09:00-11:00
INSERT INTO availability_schedules (dosen_id, day_of_week, start_time, end_time, slot_duration, max_quota, is_active) VALUES
(3, 1, '13:00:00', '15:00:00', 30, 4, 1),  -- Senin
(3, 5, '09:00:00', '11:00:00', 30, 4, 1);  -- Jumat

-- 5. Insert Blocked Dates (Contoh: dosen 1 cuti)
INSERT INTO blocked_dates (dosen_id, blocked_date, reason) VALUES
(1, '2025-01-15', 'Cuti tahunan'),
(1, '2025-02-20', 'Seminar nasional');

-- 6. Insert Sample Appointments
INSERT INTO appointments (mahasiswa_id, dosen_id, appointment_date, start_time, end_time, topic, status, logbook_notes, logbook_feedback, logbook_approved) VALUES
-- Completed appointment with logbook
(1, 1, '2024-12-20', '09:00:00', '09:30:00', 'Konsultasi Bab 1 Skripsi', 'completed', 
 'Telah membahas outline bab 1, struktur penulisan latar belakang, dan rumusan masalah. Perlu revisi pada bagian tujuan penelitian.',
 'Baik, segera revisi bagian tujuan dan kirimkan draft bab 1 lengkap minggu depan.',
 1),

-- Confirmed upcoming appointment
(1, 1, '2025-01-05', '09:30:00', '10:00:00', 'Review Bab 2 Tinjauan Pustaka', 'confirmed', NULL, NULL, 0),

-- Pending appointment (need approval from dosen 2)
(3, 2, '2025-01-07', '10:00:00', '11:00:00', 'Konsultasi KRS Semester 6', 'pending', NULL, NULL, 0),

-- Cancelled appointment
(2, 3, '2024-12-28', '13:00:00', '13:30:00', 'Diskusi metodologi penelitian', 'cancelled', NULL, NULL, 0);

-- 7. Insert Sample Notifications
INSERT INTO notifications (user_id, title, message, type, reference_id, is_read) VALUES
-- Untuk mahasiswa 1
(5, 'Bimbingan Dikonfirmasi', 'Bimbingan dengan Dr. Budi Santoso pada 05 Jan 2025, 09:30 telah dikonfirmasi', 'booking', 2, 0),
(5, 'Reminder Bimbingan', 'Anda memiliki bimbingan besok dengan Dr. Budi Santoso', 'reminder', 2, 0),

-- Untuk dosen 1
(2, 'Booking Baru', 'Andi Pratama telah membuat jadwal bimbingan pada 05 Jan 2025', 'booking', 2, 1),

-- Untuk mahasiswa 3
(7, 'Menunggu Persetujuan', 'Jadwal bimbingan Anda menunggu persetujuan dosen', 'booking', 3, 0);

-- 8. Insert Sample Activity Logs
INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES
(5, 'create_appointment', 'Mahasiswa membuat booking bimbingan dengan dosen 1', '127.0.0.1'),
(2, 'approve_appointment', 'Dosen mengkonfirmasi appointment ID: 2', '127.0.0.1'),
(1, 'create_user', 'Admin menambahkan mahasiswa baru: Sari Indah', '127.0.0.1');

-- ============================================
-- USEFUL VIEWS (Optional - untuk kemudahan query)
-- ============================================

-- View untuk melihat appointments dengan detail lengkap
CREATE OR REPLACE VIEW v_appointments_detail AS
SELECT 
    a.id,
    a.appointment_date,
    a.start_time,
    a.end_time,
    a.topic,
    a.status,
    a.logbook_approved,
    
    m.nim,
    um.full_name AS mahasiswa_name,
    um.email AS mahasiswa_email,
    
    d.nidn,
    ud.full_name AS dosen_name,
    ud.email AS dosen_email,
    
    a.created_at
FROM appointments a
INNER JOIN mahasiswa m ON a.mahasiswa_id = m.id
INNER JOIN users um ON m.user_id = um.id
INNER JOIN dosen d ON a.dosen_id = d.id
INNER JOIN users ud ON d.user_id = ud.id;

-- View untuk statistik per dosen
CREATE OR REPLACE VIEW v_dosen_statistics AS
SELECT 
    d.id AS dosen_id,
    u.full_name AS dosen_name,
    d.nidn,
    COUNT(DISTINCT m.id) AS total_mahasiswa_bimbingan,
    COUNT(DISTINCT CASE WHEN a.status = 'completed' THEN a.id END) AS total_completed,
    COUNT(DISTINCT CASE WHEN a.status = 'pending' THEN a.id END) AS total_pending,
    COUNT(DISTINCT CASE WHEN a.status = 'confirmed' THEN a.id END) AS total_confirmed
FROM dosen d
INNER JOIN users u ON d.user_id = u.id
LEFT JOIN mahasiswa m ON d.id IN (m.dosen_pembimbing_1, m.dosen_pembimbing_2)
LEFT JOIN appointments a ON d.id = a.dosen_id
GROUP BY d.id, u.full_name, d.nidn;

-- ============================================
-- INDEXES OPTIMIZATION (Additional)
-- ============================================

-- Composite index untuk query yang sering dipakai
CREATE INDEX idx_appointments_status_date ON appointments(status, appointment_date);
CREATE INDEX idx_appointments_mahasiswa_status ON appointments(mahasiswa_id, status);
CREATE INDEX idx_appointments_dosen_date ON appointments(dosen_id, appointment_date, start_time);

-- ============================================
-- STORED PROCEDURES (Helper functions)
-- ============================================

-- Procedure untuk check conflict booking
DELIMITER //
CREATE PROCEDURE sp_check_booking_conflict(
    IN p_mahasiswa_id INT,
    IN p_appointment_date DATE,
    IN p_start_time TIME,
    IN p_end_time TIME,
    OUT p_has_conflict BOOLEAN
)
BEGIN
    DECLARE conflict_count INT;
    
    SELECT COUNT(*) INTO conflict_count
    FROM appointments
    WHERE mahasiswa_id = p_mahasiswa_id
      AND appointment_date = p_appointment_date
      AND status IN ('pending', 'confirmed')
      AND (
          (start_time < p_end_time AND end_time > p_start_time)
      );
    
    SET p_has_conflict = (conflict_count > 0);
END //
DELIMITER ;

-- Procedure untuk check slot availability
DELIMITER //
CREATE PROCEDURE sp_check_slot_availability(
    IN p_dosen_id INT,
    IN p_appointment_date DATE,
    IN p_start_time TIME,
    IN p_end_time TIME,
    OUT p_current_booking INT,
    OUT p_max_quota INT,
    OUT p_is_available BOOLEAN
)
BEGIN
    -- Get max quota from availability schedule
    SELECT COALESCE(MAX(max_quota), 0) INTO p_max_quota
    FROM availability_schedules
    WHERE dosen_id = p_dosen_id
      AND day_of_week = DAYOFWEEK(p_appointment_date) - 1
      AND is_active = 1;
    
    -- Count current bookings at this slot
    SELECT COUNT(*) INTO p_current_booking
    FROM appointments
    WHERE dosen_id = p_dosen_id
      AND appointment_date = p_appointment_date
      AND start_time = p_start_time
      AND status IN ('pending', 'confirmed');
    
    -- Check if available
    SET p_is_available = (p_current_booking < p_max_quota AND p_max_quota > 0);
END //
DELIMITER ;

-- ============================================
-- TRIGGERS (Auto-actions)
-- ============================================

-- Trigger untuk auto-create notification saat appointment dibuat
DELIMITER //
CREATE TRIGGER trg_after_appointment_insert
AFTER INSERT ON appointments
FOR EACH ROW
BEGIN
    DECLARE v_mahasiswa_user_id INT;
    DECLARE v_dosen_user_id INT;
    DECLARE v_mahasiswa_name VARCHAR(100);
    
    -- Get user IDs
    SELECT user_id INTO v_mahasiswa_user_id FROM mahasiswa WHERE id = NEW.mahasiswa_id;
    SELECT user_id INTO v_dosen_user_id FROM dosen WHERE id = NEW.dosen_id;
    SELECT full_name INTO v_mahasiswa_name FROM users WHERE id = v_mahasiswa_user_id;
    
    -- Notification untuk mahasiswa
    INSERT INTO notifications (user_id, title, message, type, reference_id)
    VALUES (
        v_mahasiswa_user_id,
        'Booking Berhasil',
        CONCAT('Booking bimbingan pada ', DATE_FORMAT(NEW.appointment_date, '%d %M %Y'), ' telah dibuat'),
        'booking',
        NEW.id
    );
    
    -- Notification untuk dosen
    INSERT INTO notifications (user_id, title, message, type, reference_id)
    VALUES (
        v_dosen_user_id,
        'Booking Baru',
        CONCAT(v_mahasiswa_name, ' telah membuat booking bimbingan pada ', DATE_FORMAT(NEW.appointment_date, '%d %M %Y')),
        'booking',
        NEW.id
    );
END //
DELIMITER ;

-- Trigger untuk notification saat logbook approved
DELIMITER //
CREATE TRIGGER trg_after_logbook_approved
AFTER UPDATE ON appointments
FOR EACH ROW
BEGIN
    DECLARE v_mahasiswa_user_id INT;
    
    IF OLD.logbook_approved = 0 AND NEW.logbook_approved = 1 THEN
        SELECT user_id INTO v_mahasiswa_user_id FROM mahasiswa WHERE id = NEW.mahasiswa_id;
        
        INSERT INTO notifications (user_id, title, message, type, reference_id)
        VALUES (
            v_mahasiswa_user_id,
            'Logbook Disetujui',
            CONCAT('Logbook bimbingan tanggal ', DATE_FORMAT(NEW.appointment_date, '%d %M %Y'), ' telah disetujui'),
            'logbook',
            NEW.id
        );
    END IF;
END //
DELIMITER ;

-- ============================================
-- GRANTS (Database User Privileges)
-- ============================================

-- Create dedicated user for application (OPTIONAL - untuk production)
-- CREATE USER 'simbim_app'@'localhost' IDENTIFIED BY 'your_secure_password';
-- GRANT SELECT, INSERT, UPDATE, DELETE ON simbim.* TO 'simbim_app'@'localhost';
-- FLUSH PRIVILEGES;

-- ============================================
-- VERIFICATION QUERIES
-- ============================================

-- Check all tables
-- SELECT TABLE_NAME, TABLE_ROWS 
-- FROM information_schema.TABLES 
-- WHERE TABLE_SCHEMA = 'simbim';

-- Check relationships
-- SELECT TABLE_NAME, CONSTRAINT_NAME, CONSTRAINT_TYPE
-- FROM information_schema.TABLE_CONSTRAINTS
-- WHERE TABLE_SCHEMA = 'simbim' AND CONSTRAINT_TYPE = 'FOREIGN KEY';

-- ============================================
-- END OF SCHEMA
-- ============================================