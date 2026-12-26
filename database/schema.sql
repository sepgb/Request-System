CREATE DATABASE IF NOT EXISTS library_request_system CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE library_request_system;
CREATE TABLE IF NOT EXISTS admin (
  id INT AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(50) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  full_name VARCHAR(100) NOT NULL,
  role ENUM('full_admin', 'document_admin') NOT NULL DEFAULT 'full_admin',
  photo VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE = InnoDB;
CREATE TABLE IF NOT EXISTS admin_document_scope (
  id INT AUTO_INCREMENT PRIMARY KEY,
  admin_id INT NOT NULL,
  document_type VARCHAR(150) NOT NULL,
  FOREIGN KEY (admin_id) REFERENCES admin(id) ON DELETE CASCADE,
  UNIQUE KEY uniq_admin_doc (admin_id, document_type)
) ENGINE = InnoDB;
CREATE TABLE IF NOT EXISTS requests (
  id INT AUTO_INCREMENT PRIMARY KEY,
  reference_no VARCHAR(20) NOT NULL UNIQUE,
  student_number VARCHAR(20) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  course VARCHAR(150) NOT NULL,
  year_level VARCHAR(30) NOT NULL,
  semester VARCHAR(30) NULL,
  document_type VARCHAR(150) NOT NULL,
  copies INT NOT NULL DEFAULT 1,
  purpose TEXT NOT NULL,
  amount DECIMAL(8, 2) NOT NULL DEFAULT 20.00,
  claim_date DATE NULL,
  request_status ENUM(
    'Pending',
    'Processing',
    'Ready for Pickup',
    'Rejected',
    'Cancelled'
  ) NOT NULL DEFAULT 'Pending',
  admin_remarks TEXT NULL,
  date_requested TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  date_updated TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_student_number (student_number),
  INDEX idx_status (request_status)
) ENGINE = InnoDB;
CREATE TABLE IF NOT EXISTS audit_log (
  id INT AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL,
  reference_no VARCHAR(20) NOT NULL,
  student_number VARCHAR(20) NOT NULL,
  full_name VARCHAR(150) NOT NULL,
  document_type VARCHAR(150) NOT NULL,
  action VARCHAR(30) NOT NULL,
  old_status VARCHAR(30) NULL,
  new_status VARCHAR(30) NULL,
  performed_by_admin_id INT NULL,
  performed_by_username VARCHAR(50) NULL,
  date_requested DATETIME NULL,
  is_read TINYINT(1) NOT NULL DEFAULT 0,
  is_dismissed TINYINT(1) NOT NULL DEFAULT 0,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_reference_no (reference_no),
  INDEX idx_request_id (request_id)
) ENGINE = InnoDB;
CREATE TABLE IF NOT EXISTS lookup_attempts (
  id INT AUTO_INCREMENT PRIMARY KEY,
  ip_address VARCHAR(45) NOT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_time (ip_address, created_at)
) ENGINE = InnoDB;