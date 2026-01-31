-- ========================================
-- DATABASE
-- ========================================
CREATE DATABASE IF NOT EXISTS bookings_db;
USE bookings_db;

-- ========================================
-- BOOKINGS TABLE (FINAL VERSION)
-- ========================================
CREATE TABLE bookings (
    booking_id INT AUTO_INCREMENT PRIMARY KEY,

    -- Who made the booking (from login session)
    requester_name VARCHAR(100) NOT NULL,
    requester_role ENUM('student','supervisor','admin') NOT NULL,

    -- What was requested
    facility_id INT NOT NULL,
    facility_location VARCHAR(120) NOT NULL,

    purpose VARCHAR(255) NOT NULL,
    purpose_tag ENUM('normal','urgent') NOT NULL DEFAULT 'normal',

    -- When
    booking_date DATE NOT NULL,
    start_time TIME NOT NULL,
    end_time TIME NOT NULL,

    -- Workflow & priority
    priority_score INT NOT NULL DEFAULT 0,
    status ENUM('pending','approved','rejected', 'cancelled') NOT NULL DEFAULT 'pending',

    -- Audit / tracking
    original_submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    decided_at DATETIME NULL,
    decided_by VARCHAR(100) NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE facilities (
    facility_id INT AUTO_INCREMENT PRIMARY KEY,
    facility_name VARCHAR(255) NOT NULL
);

INSERT INTO facilities (facility_name) VALUES
('Robotics & Automation Centre'),
('TP-HRG Robotics Innovation Centre'),
('T-Nvidia AI Technology Centre'),
('Digital Fabrication & Additive Manufacturing Centre'),
('Clean Energy Research Centre Laboratories'),
('Healthcare Engineering Centre Laboratories');

-- Create audit_logs table
CREATE TABLE IF NOT EXISTS audit_logs (
    log_id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    user_name VARCHAR(100) NULL,
    user_role VARCHAR(30) NULL,

    action VARCHAR(50) NOT NULL,
    table_name VARCHAR(50),
    record_id INT NULL,

    old_values TEXT NULL,
    new_values TEXT NULL,

    ip_address VARCHAR(45) NULL,
    user_agent VARCHAR(500) NULL,

    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,

    INDEX idx_action (action),
    INDEX idx_table_record (table_name, record_id),
    INDEX idx_created_at (created_at),
    INDEX idx_user (user_id)
);

DELIMITER //

-- Prevent UPDATE on audit logs
CREATE TRIGGER prevent_audit_update
BEFORE UPDATE ON audit_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' 
    SET MESSAGE_TEXT = 'UPDATE not allowed on audit_logs - ISO27001 compliance';
END//

-- Prevent DELETE on audit logs  
CREATE TRIGGER prevent_audit_delete
BEFORE DELETE ON audit_logs
FOR EACH ROW
BEGIN
    SIGNAL SQLSTATE '45000' 
    SET MESSAGE_TEXT = 'DELETE not allowed on audit_logs - ISO27001 compliance';
END//

DELIMITER ;

CREATE DATABASE IF NOT EXISTS booking_system;
USE booking_system;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    name VARCHAR(100) NOT NULL,
    role ENUM('student','supervisor','admin') NOT NULL DEFAULT 'student',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS user_requests (
    id INT AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(100),
    email VARCHAR(255) NOT NULL UNIQUE,
    contact VARCHAR(20),
    purpose TEXT,
    student_id VARCHAR(50),
    staff_id VARCHAR(50),
    company_name VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    requested_password VARCHAR(255) NOT NULL
);

