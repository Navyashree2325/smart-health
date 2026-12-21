-- =====================================================================
-- Smart Health Camp Management System (VTU 3rd Sem Mini Project)
-- Database Schema - MySQL / MariaDB (XAMPP)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS smart_health_camp
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE smart_health_camp;

-- Drop in reverse dependency order for clean re-import
DROP TABLE IF EXISTS feedback;
DROP TABLE IF EXISTS health_records;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS camps;
DROP TABLE IF EXISTS users;

-- 1. Users Table (Admin, Doctor, Patient)
CREATE TABLE users (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(120) NOT NULL,
  email VARCHAR(150) NOT NULL UNIQUE,
  password VARCHAR(255) NOT NULL,
  role ENUM('admin', 'doctor', 'patient') NOT NULL DEFAULT 'patient',
  phone VARCHAR(20) DEFAULT NULL,
  gender ENUM('Male', 'Female', 'Other') DEFAULT NULL,
  age SMALLINT UNSIGNED DEFAULT NULL,
  specialization VARCHAR(120) DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_users_role (role)
) ENGINE=InnoDB;

-- 2. Health Camps Table
CREATE TABLE camps (
  id INT AUTO_INCREMENT PRIMARY KEY,
  title VARCHAR(160) NOT NULL,
  description TEXT,
  camp_date DATE NOT NULL,
  camp_time TIME DEFAULT NULL,
  location VARCHAR(200) NOT NULL,
  services VARCHAR(255) DEFAULT NULL,
  max_capacity INT UNSIGNED NOT NULL DEFAULT 100,
  doctor_id INT DEFAULT NULL,
  status ENUM('Upcoming', 'Ongoing', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Upcoming',
  created_by INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_camps_date (camp_date),
  INDEX idx_camps_status (status),
  FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE SET NULL,
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 3. Appointments & Queue Tokens Table
CREATE TABLE appointments (
  id INT AUTO_INCREMENT PRIMARY KEY,
  patient_id INT NOT NULL,
  camp_id INT NOT NULL,
  token_no INT UNSIGNED NOT NULL,
  token_code VARCHAR(32) NOT NULL UNIQUE,
  status ENUM('Booked', 'Checked In', 'Completed', 'Cancelled') NOT NULL DEFAULT 'Booked',
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_patient_camp (patient_id, camp_id),
  INDEX idx_appointments_camp (camp_id),
  INDEX idx_appointments_status (status),
  FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE,
  FOREIGN KEY (camp_id) REFERENCES camps(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- 4. Health Records Table (Vitals, BMI, Prescription)
CREATE TABLE health_records (
  id INT AUTO_INCREMENT PRIMARY KEY,
  appointment_id INT NOT NULL UNIQUE,
  blood_pressure VARCHAR(30) DEFAULT NULL,
  heart_rate SMALLINT UNSIGNED DEFAULT NULL,
  blood_sugar VARCHAR(30) DEFAULT NULL,
  temperature DECIMAL(4,1) DEFAULT NULL,
  weight DECIMAL(5,2) DEFAULT NULL,
  height DECIMAL(5,2) DEFAULT NULL,
  bmi DECIMAL(4,1) DEFAULT NULL,
  bmi_category VARCHAR(30) DEFAULT NULL,
  notes TEXT,
  prescription TEXT,
  follow_up_date DATE DEFAULT NULL,
  doctor_id INT DEFAULT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE CASCADE,
  FOREIGN KEY (doctor_id) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB;

-- 5. Camp Feedback Table
CREATE TABLE feedback (
  id INT AUTO_INCREMENT PRIMARY KEY,
  camp_id INT NOT NULL,
  patient_id INT NOT NULL,
  rating TINYINT UNSIGNED NOT NULL,
  comments TEXT,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  UNIQUE KEY unique_camp_patient_feedback (camp_id, patient_id),
  CHECK (rating BETWEEN 1 AND 5),
  FOREIGN KEY (camp_id) REFERENCES camps(id) ON DELETE CASCADE,
  FOREIGN KEY (patient_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- =====================================================================
-- After importing database.sql, open in your browser:
--   http://localhost/smart_health_camp_management_system/seed.php
-- This creates sample Admin, Doctor, Patient accounts (using PHP's
-- native password_hash), sample camps, bookings, records & feedback.
-- =====================================================================
