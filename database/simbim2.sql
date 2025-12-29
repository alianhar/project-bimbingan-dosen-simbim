-- ============================================
-- SIMBIM - Sistem Informasi Bimbingan
-- Database Schema v1.0 (Simplified)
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
    
    CONSTRAINT chk_availability_day CHECK (day_of_week BETWEEN 0 AND 6),
    CONSTRAINT chk_availability_time CHECK (end_time > start_time),
    CONSTRAINT chk_availability_duration CHECK (slot_duration IN (15, 30, 45, 60, 90, 120))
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
    INDEX idx_appointments_status_date (status, appointment_date),
    INDEX idx_appointments_mahasiswa_status (mahasiswa_id, status),
    INDEX idx_appointments_dosen_date (dosen_id, appointment_date, start_time),
    
    CONSTRAINT chk_appointment_time CHECK (end_time > start_time)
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
-- 8. ACTIVITY LOGS (Audit trail)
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
-- Hash generated using: password_hash('password123', PASSWORD_BCRYPT)

INSERT INTO users (username, email, password, role, full_name, is_active) VALUES
-- Admin
('admin', 'admin@simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'admin', 'Administrator', 1),

-- Dosen
('dosen1', 'dosen1@simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'dosen', 'Dr. Budi Santoso, M.Kom', 1),
('dosen2', 'dosen2@simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'dosen', 'Dr. Siti Aminah, M.T', 1),
('dosen3', 'dosen3@simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'dosen', 'Ir. Ahmad Dahlan, M.Sc', 1),

-- Mahasiswa
('mahasiswa1', 'mahasiswa1@student.simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'mahasiswa', 'Andi Pratama', 1),
('mahasiswa2', 'mahasiswa2@student.simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'mahasiswa', 'Dewi Lestari', 1),
('mahasiswa3', 'mahasiswa3@student.simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'mahasiswa', 'Rudi Hermawan', 1),
('mahasiswa4', 'mahasiswa4@student.simbim.ac.id', '$2y$10$aJW4ibRSAV.eEKTpWb7X1OgxQCrMWGh9U1ygBXF5GV6Aq4rWakuwS', 'mahasiswa', 'Sari Indah', 1);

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
-- END OF SCHEMA
-- ============================================