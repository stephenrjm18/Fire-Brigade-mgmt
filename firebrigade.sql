-- Fire Brigade Digital Management System
-- Database: firebrigade_db

CREATE DATABASE IF NOT EXISTS firebrigade_db;
USE firebrigade_db;

-- Admin Login
CREATE TABLE IF NOT EXISTS admin (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Default admin: username=admin, password=admin123
INSERT INTO admin (username, password) VALUES ('admin', MD5('admin123'));

-- a) Fire Incident Reports
CREATE TABLE IF NOT EXISTS fire_incidents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_date DATE NOT NULL,
    location VARCHAR(255) NOT NULL,
    description TEXT,
    cause VARCHAR(255),
    damage_details TEXT,
    action_taken TEXT,
    reported_by VARCHAR(100),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- b) Fire Inspection Schedule
CREATE TABLE IF NOT EXISTS inspection_schedule (
    id INT AUTO_INCREMENT PRIMARY KEY,
    inspection_date DATE NOT NULL,
    area_inspected VARCHAR(255) NOT NULL,
    inspected_by VARCHAR(100),
    status ENUM('Scheduled','Completed','Pending') DEFAULT 'Scheduled',
    remarks TEXT,
    next_inspection_date DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- c) Firemen Deployment
CREATE TABLE IF NOT EXISTS firemen_deployment (
    id INT AUTO_INCREMENT PRIMARY KEY,
    fireman_name VARCHAR(100) NOT NULL,
    rank VARCHAR(100),
    shift ENUM('Morning','Afternoon','Night') NOT NULL,
    deployment_date DATE NOT NULL,
    post_location VARCHAR(255),
    contact_number VARCHAR(20),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- d) Fire Prevention Equipment
CREATE TABLE IF NOT EXISTS equipment_availability (
    id INT AUTO_INCREMENT PRIMARY KEY,
    equipment_type ENUM('Fire Extinguisher','Dry Chemical Powder','CO2 Type A','CO2 Type B','CO2 Type C','Mechanical Foam') NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    location VARCHAR(255),
    manufacture_date DATE,
    expiry_date DATE NOT NULL,
    condition_status ENUM('Good','Fair','Needs Replacement') DEFAULT 'Good',
    last_checked DATE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- e) Training Records
CREATE TABLE IF NOT EXISTS training_records (
    id INT AUTO_INCREMENT PRIMARY KEY,
    training_date DATE NOT NULL,
    employee_name VARCHAR(100) NOT NULL,
    department VARCHAR(100),
    employee_id VARCHAR(50),
    training_type VARCHAR(100) DEFAULT 'First Aid Fire Fighting',
    trainer_name VARCHAR(100),
    remarks TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- f) Mock Drill Records
CREATE TABLE IF NOT EXISTS mock_drills (
    id INT AUTO_INCREMENT PRIMARY KEY,
    drill_date DATE NOT NULL,
    drill_type VARCHAR(100),
    location VARCHAR(255),
    participants_count INT DEFAULT 0,
    duration_minutes INT,
    conducted_by VARCHAR(100),
    observations TEXT,
    outcome ENUM('Satisfactory','Needs Improvement','Unsatisfactory') DEFAULT 'Satisfactory',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- g) Suggestions & Recommendations
CREATE TABLE IF NOT EXISTS suggestions (
    id INT AUTO_INCREMENT PRIMARY KEY,
    incident_ref VARCHAR(100),
    suggestion_date DATE NOT NULL,
    suggested_by VARCHAR(100),
    subject VARCHAR(255),
    description TEXT,
    priority ENUM('High','Medium','Low') DEFAULT 'Medium',
    status ENUM('Open','Under Review','Implemented','Rejected') DEFAULT 'Open',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Part B: Static Documents
CREATE TABLE IF NOT EXISTS static_documents (
    id INT AUTO_INCREMENT PRIMARY KEY,
    category ENUM(
        'Static Water Tank Location',
        'Fire Hydrant Location',
        'Standard Operating Fire Drill Procedure',
        'Fire Brigade Emergency Phone Numbers',
        'Fire Tender Vehicles',
        'Fire Precautions Dos and Donts',
        'HVF Fire Station Location',
        'Allied Fire Station Contacts'
    ) NOT NULL,
    document_title VARCHAR(255) NOT NULL,
    file_name VARCHAR(255) NOT NULL,
    file_path VARCHAR(500) NOT NULL,
    uploaded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Activity / Audit Log
CREATE TABLE IF NOT EXISTS activity_log (
    id INT AUTO_INCREMENT PRIMARY KEY,
    admin_user VARCHAR(100) NOT NULL,
    action ENUM('ADD','EDIT','DELETE','LOGIN','LOGOUT','EXPORT') NOT NULL,
    module VARCHAR(100) NOT NULL,
    record_id INT DEFAULT NULL,
    details TEXT,
    ip_address VARCHAR(45),
    logged_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Notifications (system-generated alerts)
CREATE TABLE IF NOT EXISTS notifications (
    id INT AUTO_INCREMENT PRIMARY KEY,
    type ENUM('EXPIRY','INSPECTION','DRILL','GENERAL') DEFAULT 'GENERAL',
    message TEXT NOT NULL,
    ref_table VARCHAR(100),
    ref_id INT DEFAULT NULL,
    is_read TINYINT(1) DEFAULT 0,
    dismissed TINYINT(1) DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
