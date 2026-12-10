-- BloodLink MySQL schema (WAMP / phpMyAdmin)
-- This file is intentionally safe to run repeatedly: never drop tables/data.
-- CHECK on FK columns is not allowed in MySQL (error 3823); those rules are in PHP.
CREATE DATABASE IF NOT EXISTS bloodlink CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE bloodlink;

CREATE TABLE IF NOT EXISTS account (
    account_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_type ENUM('Personal Account','Institutional Account') NOT NULL,
    email VARCHAR(255) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    account_status ENUM('Active','Suspended') NOT NULL DEFAULT 'Active',
    suspension_reason VARCHAR(500) NULL,
    suspended_at DATETIME NULL,
    suspended_by_account_id BIGINT UNSIGNED NULL,
    KEY idx_account_status_created (account_status, created_at),
    KEY idx_account_created (created_at, account_id),
    CONSTRAINT fk_account_suspended_by FOREIGN KEY (suspended_by_account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

-- Admin privilege is separate from the public-facing account type and granted only by CLI bootstrap.
CREATE TABLE IF NOT EXISTS admin_account (
    account_id BIGINT UNSIGNED PRIMARY KEY,
    granted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    granted_by_account_id BIGINT UNSIGNED NULL,
    CONSTRAINT fk_admin_account FOREIGN KEY (account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_admin_granted_by FOREIGN KEY (granted_by_account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS admin_audit_event (
    event_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    actor_account_id BIGINT UNSIGNED NULL,
    action_type VARCHAR(80) NOT NULL,
    target_type VARCHAR(40) NOT NULL,
    target_id BIGINT UNSIGNED NULL,
    outcome ENUM('SUCCESS','FAILURE') NOT NULL,
    reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_admin_audit_created (created_at, event_id),
    KEY idx_admin_audit_action_created (action_type, created_at),
    KEY idx_admin_audit_target (target_type, target_id),
    CONSTRAINT fk_admin_audit_actor FOREIGN KEY (actor_account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS password_reset_code (
    reset_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    account_id BIGINT UNSIGNED NULL,
    email_hash CHAR(64) NOT NULL,
    request_ip_hash CHAR(64) NOT NULL,
    code_hash VARCHAR(255),
    attempt_count TINYINT UNSIGNED NOT NULL DEFAULT 0,
    expires_at DATETIME NULL,
    consumed_at DATETIME NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    KEY idx_password_reset_created (created_at),
    KEY idx_password_reset_account_created (account_id, created_at),
    KEY idx_password_reset_email_created (email_hash, created_at),
    KEY idx_password_reset_ip_created (request_ip_hash, created_at),
    CONSTRAINT fk_password_reset_account FOREIGN KEY (account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS personal_user (
    user_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(150) NOT NULL,
    profile_picture VARCHAR(500),
    phone_number VARCHAR(30) NOT NULL UNIQUE,
    email VARCHAR(255) NOT NULL UNIQUE,
    country VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    police_station VARCHAR(100) NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    gender ENUM('Male','Female','Other') NOT NULL,
    date_of_birth DATE NOT NULL,
    available_for_donation TINYINT(1) NOT NULL DEFAULT 1,
    current_school_college_university VARCHAR(255),
    last_blood_donation_date DATE,
    account_id BIGINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT fk_personal_account FOREIGN KEY (account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS institution (
    institution_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_name VARCHAR(255) NOT NULL,
    hospital_registration_number VARCHAR(100) NOT NULL UNIQUE,
    official_email VARCHAR(255) NOT NULL UNIQUE,
    contact_number VARCHAR(30) NOT NULL,
    country VARCHAR(100) NOT NULL,
    district VARCHAR(100) NOT NULL,
    police_station VARCHAR(100) NOT NULL,
    map_location VARCHAR(500),
    account_id BIGINT UNSIGNED NOT NULL UNIQUE,
    CONSTRAINT fk_institution_account FOREIGN KEY (account_id) REFERENCES account(account_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS patient (
    patient_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_name VARCHAR(150) NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    country VARCHAR(100) NOT NULL DEFAULT 'Bangladesh',
    district VARCHAR(100),
    hospital_location VARCHAR(500) NOT NULL,
    hospital_map_lat DECIMAL(10,7),
    hospital_map_lng DECIMAL(10,7),
    police_station VARCHAR(100),
    required_bags INT NOT NULL DEFAULT 1,
    description TEXT,
    required_date DATETIME NOT NULL,
    status ENUM('Open','Matched','Completed','Cancelled') NOT NULL DEFAULT 'Open',
    added_by_user_id BIGINT UNSIGNED NOT NULL,
    institution_id BIGINT UNSIGNED NULL,
    manual_institution_name VARCHAR(255) NULL,
    CONSTRAINT fk_patient_user FOREIGN KEY (added_by_user_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_patient_institution FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS blood_request (
    request_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    patient_id BIGINT UNSIGNED NOT NULL,
    requester_id BIGINT UNSIGNED NOT NULL,
    donor_id BIGINT UNSIGNED NOT NULL,
    institution_id BIGINT UNSIGNED NULL,
    request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    required_date DATETIME NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    status ENUM('Pending','Accepted','Rejected','Expired','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
    KEY idx_blood_request_status_date (status, request_date),
    KEY idx_blood_request_date_id (request_date, request_id),
    accepted_at DATETIME NULL,
    rejected_at DATETIME NULL,
    CONSTRAINT fk_request_patient FOREIGN KEY (patient_id) REFERENCES patient(patient_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_request_requester FOREIGN KEY (requester_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_request_donor FOREIGN KEY (donor_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_request_institution FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS user_notification (
    notification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED NULL,
    notification_type VARCHAR(80) NOT NULL,
    notification_message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_un_user FOREIGN KEY (user_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_un_request FOREIGN KEY (request_id) REFERENCES blood_request(request_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS message (
    message_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL,
    sender_id BIGINT UNSIGNED NOT NULL,
    receiver_id BIGINT UNSIGNED NOT NULL,
    message_text TEXT NOT NULL,
    sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    delivered_at DATETIME NULL,
    seen_at DATETIME NULL,
    deleted_for_sender_at DATETIME NULL,
    deleted_for_receiver_at DATETIME NULL,
    deleted_globally_at DATETIME NULL,
    KEY idx_message_request_sent (request_id, sent_at, message_id),
    KEY idx_message_receiver_seen (receiver_id, seen_at),
    CONSTRAINT fk_message_request FOREIGN KEY (request_id) REFERENCES blood_request(request_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_message_sender FOREIGN KEY (sender_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_message_receiver FOREIGN KEY (receiver_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS notification (
    notification_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    institution_id BIGINT UNSIGNED NOT NULL,
    request_id BIGINT UNSIGNED NOT NULL,
    notification_type VARCHAR(80) NOT NULL,
    notification_message TEXT NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    CONSTRAINT fk_notification_institution FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
        ON UPDATE CASCADE ON DELETE CASCADE,
    CONSTRAINT fk_notification_request FOREIGN KEY (request_id) REFERENCES blood_request(request_id)
        ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS donation (
    donation_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    request_id BIGINT UNSIGNED NOT NULL UNIQUE,
    donor_id BIGINT UNSIGNED NOT NULL,
    patient_id BIGINT UNSIGNED NOT NULL,
    institution_id BIGINT UNSIGNED NULL,
    donation_date DATETIME NOT NULL,
    blood_group ENUM('A+','A-','B+','B-','AB+','AB-','O+','O-') NOT NULL,
    blood_quantity DECIMAL(8,2) NOT NULL,
    status ENUM('Scheduled','Hospital Approved','Completed','Rejected') NOT NULL DEFAULT 'Scheduled',
    KEY idx_donation_status_date (status, donation_date),
    KEY idx_donation_date_id (donation_date, donation_id),
    hospital_approved_at DATETIME NULL,
    CONSTRAINT fk_donation_request FOREIGN KEY (request_id) REFERENCES blood_request(request_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_donation_donor FOREIGN KEY (donor_id) REFERENCES personal_user(user_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_donation_patient FOREIGN KEY (patient_id) REFERENCES patient(patient_id)
        ON UPDATE CASCADE ON DELETE RESTRICT,
    CONSTRAINT fk_donation_institution FOREIGN KEY (institution_id) REFERENCES institution(institution_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS emergency_zone (
    zone_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    zone_name VARCHAR(150) NOT NULL UNIQUE
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS badhon_member (
    member_id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    member_name VARCHAR(150) NOT NULL,
    designation VARCHAR(150) NOT NULL,
    phone_number VARCHAR(30) NULL,
    unit_zone VARCHAR(150),
    zone_id INT UNSIGNED NULL,
    active_status TINYINT(1) NOT NULL DEFAULT 1,
    KEY idx_badhon_member_zone_status (zone_id, active_status),
    CONSTRAINT fk_badhon_member_emergency_zone FOREIGN KEY (zone_id) REFERENCES emergency_zone(zone_id)
        ON UPDATE CASCADE ON DELETE RESTRICT
) ENGINE=InnoDB;
