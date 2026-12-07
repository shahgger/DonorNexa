-- ============================================================================
-- DonorNexa Database Schema
-- Smart Emergency Blood-Donor Coordination Portal
-- Meets 3NF Normalization Standards, Foreign Keys, ENUM/CHECK constraints,
-- Indexes, Views, Triggers, and Audit Logging.
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `donornexa` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `donornexa`;

-- Drop existing views, triggers, and tables in reverse dependency order
DROP TRIGGER IF EXISTS `trg_after_donation_insert`;
DROP VIEW IF EXISTS `v_eligible_donors`;
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `donations`;
DROP TABLE IF EXISTS `request_matches`;
DROP TABLE IF EXISTS `blood_requests`;
DROP TABLE IF EXISTS `blood_inventory`;
DROP TABLE IF EXISTS `hospitals`;
DROP TABLE IF EXISTS `donors`;
DROP TABLE IF EXISTS `cities`;
DROP TABLE IF EXISTS `system_settings`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- 1. Users Table (Core Authentication & Role Management)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(150) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('admin', 'hospital', 'donor') NOT NULL,
    `status` ENUM('active', 'pending', 'blocked') NOT NULL DEFAULT 'active',
    `remember_token` VARCHAR(100) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX `idx_users_role_status` (`role`, `status`),
    INDEX `idx_users_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. System Settings Table (Configurable Business Rules)
-- ----------------------------------------------------------------------------
CREATE TABLE `system_settings` (
    `setting_key` VARCHAR(60) PRIMARY KEY,
    `setting_value` VARCHAR(255) NOT NULL,
    `description` VARCHAR(255) NULL,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Cities Table (Lookup for Geographic Matching)
-- ----------------------------------------------------------------------------
CREATE TABLE `cities` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `city_name` VARCHAR(100) NOT NULL,
    `province` VARCHAR(100) NOT NULL,
    UNIQUE KEY `uniq_city_province` (`city_name`, `province`),
    INDEX `idx_city_name` (`city_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Donors Table (Medical Eligibility & Personal Information)
-- ----------------------------------------------------------------------------
CREATE TABLE `donors` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `dob` DATE NOT NULL,
    `weight` DECIMAL(5, 2) NOT NULL,
    `city_id` INT UNSIGNED NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `cnic` VARCHAR(20) NOT NULL UNIQUE,
    `last_donation_date` DATE NULL,
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `photo` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_donors_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_donors_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE RESTRICT,
    -- Justified Indexes: fast query matching on blood group, availability and geographic proximity
    INDEX `idx_donors_match` (`blood_group`, `is_available`, `city_id`),
    INDEX `idx_donors_last_donation` (`last_donation_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Hospitals Table (Verification, Accreditation & Trust Score)
-- ----------------------------------------------------------------------------
CREATE TABLE `hospitals` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL UNIQUE,
    `hospital_name` VARCHAR(200) NOT NULL,
    `licence_no` VARCHAR(100) NOT NULL UNIQUE,
    `licence_file` VARCHAR(255) NOT NULL,
    `city_id` INT UNSIGNED NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `address` TEXT NOT NULL,
    `verification_status` ENUM('pending', 'verified', 'rejected') NOT NULL DEFAULT 'pending',
    `trust_score` INT NOT NULL DEFAULT 100,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_hospitals_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_hospitals_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE RESTRICT,
    INDEX `idx_hospitals_verification` (`verification_status`),
    INDEX `idx_hospitals_city` (`city_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Blood Inventory Table (Hospital Stock Management)
-- ----------------------------------------------------------------------------
CREATE TABLE `blood_inventory` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `hospital_id` INT UNSIGNED NOT NULL,
    `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `units_available` INT NOT NULL DEFAULT 0,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_hospital_blood_group` (`hospital_id`, `blood_group`),
    CONSTRAINT `fk_inventory_hospital` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Blood Requests Table (Urgent and Standard Demands)
-- ----------------------------------------------------------------------------
CREATE TABLE `blood_requests` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `hospital_id` INT UNSIGNED NOT NULL,
    `blood_group` ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-') NOT NULL,
    `units_needed` INT NOT NULL,
    `units_fulfilled` INT NOT NULL DEFAULT 0,
    `urgency` ENUM('Critical', 'Urgent', 'Normal') NOT NULL DEFAULT 'Normal',
    `required_by` DATETIME NOT NULL,
    `ward_notes` TEXT NULL,
    `status` ENUM('open', 'fulfilled', 'expired', 'cancelled') NOT NULL DEFAULT 'open',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT `fk_requests_hospital` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
    INDEX `idx_requests_status_urgency` (`status`, `urgency`),
    INDEX `idx_requests_required_by` (`required_by`),
    INDEX `idx_requests_blood_group` (`blood_group`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Request Matches Table (Ranking, Notifications & Concurrency Safe State)
-- ----------------------------------------------------------------------------
CREATE TABLE `request_matches` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `request_id` INT UNSIGNED NOT NULL,
    `donor_id` INT UNSIGNED NOT NULL,
    `score` DECIMAL(6, 2) NOT NULL DEFAULT 0.00,
    `status` ENUM('notified', 'accepted', 'declined', 'no_response', 'donated') NOT NULL DEFAULT 'notified',
    `decline_reason` VARCHAR(255) NULL,
    `responded_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY `uniq_request_donor` (`request_id`, `donor_id`),
    CONSTRAINT `fk_matches_request` FOREIGN KEY (`request_id`) REFERENCES `blood_requests` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_matches_donor` FOREIGN KEY (`donor_id`) REFERENCES `donors` (`id`) ON DELETE CASCADE,
    INDEX `idx_matches_status` (`status`),
    INDEX `idx_matches_score` (`score`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Donations Table (Completed Donations & Unit Fulfilment)
-- ----------------------------------------------------------------------------
CREATE TABLE `donations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `match_id` INT UNSIGNED NOT NULL UNIQUE,
    `units` INT NOT NULL DEFAULT 1,
    `donated_on` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `verified_by` INT UNSIGNED NULL,
    `notes` TEXT NULL,
    CONSTRAINT `fk_donations_match` FOREIGN KEY (`match_id`) REFERENCES `request_matches` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_donations_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_donations_date` (`donated_on`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Notifications Table (In-app real-time alerts)
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NOT NULL,
    `message` TEXT NOT NULL,
    `link` VARCHAR(255) NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    INDEX `idx_notifications_user_read` (`user_id`, `is_read`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Audit Logs Table (Full Traceability, Anti-misuse & Privacy Reveal Tracking)
-- ----------------------------------------------------------------------------
CREATE TABLE `audit_logs` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT UNSIGNED NULL,
    `action` VARCHAR(100) NOT NULL,
    `entity` VARCHAR(100) NOT NULL,
    `old_value` TEXT NULL,
    `new_value` TEXT NULL,
    `ip_address` VARCHAR(45) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_audit_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    INDEX `idx_audit_action` (`action`),
    INDEX `idx_audit_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Mandatory Database Features: VIEW
-- v_eligible_donors: Calculates age dynamically, enforces weight >= 50,
-- active status, availability, and standard 90-day donation cooldown.
-- ============================================================================
CREATE OR REPLACE VIEW `v_eligible_donors` AS
SELECT 
    d.id AS donor_id,
    d.user_id,
    u.name,
    u.email,
    d.phone,
    d.blood_group,
    d.dob,
    TIMESTAMPDIFF(YEAR, d.dob, CURDATE()) AS age,
    d.weight,
    d.city_id,
    c.city_name,
    c.province,
    d.last_donation_date,
    d.is_available,
    d.photo,
    DATE_ADD(COALESCE(d.last_donation_date, '1970-01-01'), INTERVAL 90 DAY) AS eligible_again_on,
    CASE 
        WHEN d.last_donation_date IS NULL THEN 9999
        ELSE DATEDIFF(CURDATE(), d.last_donation_date)
    END AS days_since_last_donation
FROM donors d
JOIN users u ON d.user_id = u.id
JOIN cities c ON d.city_id = c.id
WHERE u.status = 'active'
  AND d.is_available = 1
  AND TIMESTAMPDIFF(YEAR, d.dob, CURDATE()) BETWEEN 18 AND 60
  AND d.weight >= 50.00
  AND (d.last_donation_date IS NULL OR DATEDIFF(CURDATE(), d.last_donation_date) >= 90);

-- ============================================================================
-- Mandatory Database Features: TRIGGER
-- trg_after_donation_insert: Automatically updates the donor's last_donation_date,
-- marks the match as 'donated', and increments the hospital's blood_inventory.
-- ============================================================================
CREATE TRIGGER `trg_after_donation_insert`
AFTER INSERT ON `donations`
FOR EACH ROW
BEGIN
    DECLARE v_donor_id INT UNSIGNED;
    DECLARE v_request_id INT UNSIGNED;
    DECLARE v_hospital_id INT UNSIGNED;
    DECLARE v_blood_group ENUM('A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-');

    -- Retrieve match details
    SELECT rm.donor_id, rm.request_id, br.hospital_id, br.blood_group
    INTO v_donor_id, v_request_id, v_hospital_id, v_blood_group
    FROM request_matches rm
    JOIN blood_requests br ON rm.request_id = br.id
    WHERE rm.id = NEW.match_id;

    -- 1. Update donor's last donation date
    UPDATE donors 
    SET last_donation_date = DATE(NEW.donated_on)
    WHERE id = v_donor_id;

    -- 2. Update match status to 'donated'
    UPDATE request_matches
    SET status = 'donated'
    WHERE id = NEW.match_id;

    -- 3. Upsert into hospital blood inventory
    INSERT INTO blood_inventory (hospital_id, blood_group, units_available, updated_at)
    VALUES (v_hospital_id, v_blood_group, NEW.units, NOW())
    ON DUPLICATE KEY UPDATE 
        units_available = units_available + NEW.units,
        updated_at = NOW();

END;
