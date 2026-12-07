-- ============================================================================
-- DonorNexa Realistic Seed Data
-- Includes:
-- - System Settings
-- - Major Cities of Pakistan
-- - 1 System Administrator
-- - 6 Verified/Pending Hospitals with realistic details
-- - 35 Diverse Donors across all 8 blood groups and Pakistani cities
-- - 22 Blood Requests across Critical, Urgent, and Normal priorities
-- - Realistic Request Matches, Donations, Inventories, Notifications & Audit Logs
-- Default Password for all seeded users: Password@123
-- Hash: $2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.
-- ============================================================================

USE `donornexa`;

-- 1. System Settings
INSERT INTO `system_settings` (`setting_key`, `setting_value`, `description`) VALUES
('cooldown_days', '90', 'Minimum cooldown days between blood donations for a donor'),
('critical_max_open', '3', 'Maximum concurrent open Critical requests allowed per hospital'),
('matching_radius_expand', '1', 'Automatically expand donor pool to compatible groups on Critical urgency'),
('min_weight_kg', '50', 'Minimum body weight required in kg for donor eligibility'),
('min_age_years', '18', 'Minimum donor age in years'),
('max_age_years', '60', 'Maximum donor age in years');

-- 2. Major Cities across Pakistan
INSERT INTO `cities` (`id`, `city_name`, `province`) VALUES
(1, 'Karachi', 'Sindh'),
(2, 'Lahore', 'Punjab'),
(3, 'Islamabad', 'Federal Capital'),
(4, 'Rawalpindi', 'Punjab'),
(5, 'Peshawar', 'Khyber Pakhtunkhwa'),
(6, 'Quetta', 'Balochistan'),
(7, 'Multan', 'Punjab'),
(8, 'Faisalabad', 'Punjab'),
(9, 'Hyderabad', 'Sindh'),
(10, 'Sukkur', 'Sindh'),
(11, 'Gujranwala', 'Punjab'),
(12, 'Abbottabad', 'Khyber Pakhtunkhwa');

-- 3. Administrator User (ID: 1)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(1, 'DonorNexa SuperAdmin', 'admin@donornexa.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'admin', 'active', NOW());

-- 4. Hospital Users (IDs: 2 - 7)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(2, 'Aga Khan University Hospital', 'contact@akuh.edu.pk', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'hospital', 'active', NOW()),
(3, 'Shaukat Khanum Memorial Cancer Hospital', 'bloodbank@skm.org.pk', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'hospital', 'active', NOW()),
(4, 'Pakistan Institute of Medical Sciences (PIMS)', 'emergency@pims.gov.pk', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'hospital', 'active', NOW()),
(5, 'Lady Reading Hospital', 'bloodcenter@lrh.edu.pk', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'hospital', 'active', NOW()),
(6, 'Civil Hospital Karachi', 'bloodinfo@chk.gov.pk', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'hospital', 'active', NOW()),
(7, 'Holy Family Hospital Rawalpindi', 'admin@hfh.punjab.gov.pk', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'hospital', 'pending', NOW());

-- Hospitals Profile Data
INSERT INTO `hospitals` (`id`, `user_id`, `hospital_name`, `licence_no`, `licence_file`, `city_id`, `phone`, `address`, `verification_status`, `trust_score`, `created_at`) VALUES
(1, 2, 'Aga Khan University Hospital', 'SHC-LIC-2023-0891', 'uploads/licenses/akuh_license.pdf', 1, '021-34930051', 'Stadium Road, Karachi', 'verified', 98, NOW()),
(2, 3, 'Shaukat Khanum Memorial Cancer Hospital', 'PHC-LIC-2022-4412', 'uploads/licenses/skm_license.pdf', 2, '042-35905000', '7A Block R-3 Johar Town, Lahore', 'verified', 100, NOW()),
(3, 4, 'Pakistan Institute of Medical Sciences (PIMS)', 'IHRA-LIC-2023-1109', 'uploads/licenses/pims_license.pdf', 3, '051-9261170', 'G-8/3, Islamabad', 'verified', 95, NOW()),
(4, 5, 'Lady Reading Hospital', 'KPHCC-LIC-2021-9982', 'uploads/licenses/lrh_license.pdf', 5, '091-9211430', 'Soekarno Road, Peshawar', 'verified', 92, NOW()),
(5, 6, 'Civil Hospital Karachi (Dr. Ruth Pfau CHK)', 'SHC-LIC-2020-0012', 'uploads/licenses/chk_license.pdf', 1, '021-99215740', 'Mission Road, Nanak Wara, Karachi', 'verified', 90, NOW()),
(6, 7, 'Holy Family Hospital Rawalpindi', 'PHC-LIC-2024-5541', 'uploads/licenses/hfh_license.pdf', 4, '051-9290321', 'Satellite Town, Rawalpindi', 'pending', 85, NOW());

-- 5. Donor Users (IDs: 8 - 42: Total 35 Donors)
INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `role`, `status`, `created_at`) VALUES
(8, 'Muhammad Usman Khan', 'usman.khan@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(9, 'Ayesha Fatima', 'ayesha.f@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(10, 'Ali Raza', 'aliraza_sw@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(11, 'Zainab Bibi', 'zainab.b@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(12, 'Hamza Tariq', 'hamza.tariq@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(13, 'Bilal Ahmed', 'bilal.ahmed@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(14, 'Sana Mir', 'sanamir@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(15, 'Tariq Mehmood', 'tariq.m@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(16, 'Farhan Saeed', 'farhan.s@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(17, 'Hina Kashif', 'hina.kashif@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(18, 'Omer Farooq', 'omer.f@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(19, 'Saad Sheikh', 'saad.sheikh@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(20, 'Maryam Nawaz Khan', 'maryam.nk@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(21, 'Daniyal Aslam', 'daniyal.a@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(22, 'Khadija Rehman', 'khadija.r@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(23, 'Waqas Javed', 'waqas.j@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(24, 'Noman Bashir', 'noman.b@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(25, 'Sidra Tul Muntaha', 'sidra.m@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(26, 'Hassan Ali', 'hassan.ali99@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(27, 'Imran Siddiqui', 'imran.sidd@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(28, 'Zubair Shah', 'zubair.shah@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(29, 'Rabia Basri', 'rabia.basri@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(30, 'Adnan Qureshi', 'adnan.q@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(31, 'Fahad Mustafa', 'fahad.m@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(32, 'Mehwish Hayat', 'mehwish.h@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(33, 'Kashif Abbasi', 'kashif.a@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(34, 'Shahid Afridi', 'shahid.a@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(35, 'Naveed Akram', 'naveed.ak@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(36, 'Asim Munir', 'asim.munir@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(37, 'Junaid Jamshed', 'junaid.j@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(38, 'Samina Baig', 'samina.b@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(39, 'Haris Rauf', 'haris.rauf@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(40, 'Shaheen Shah', 'shaheen.s@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(41, 'Babar Azam', 'babar.azam@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW()),
(42, 'Rizwan Ahmed', 'm.rizwan@gmail.com', '$2y$10$Kt6eiN0KIdz9YTxfhc9dz.oCRmK6.6R0gm6F2s8/SgtaKeLpIGxI.', 'donor', 'active', NOW());

-- 6. Donors Profile Table (35 Donors with full parameters: blood group, dob, weight, city, cnic, phone, last donation)
INSERT INTO `donors` (`id`, `user_id`, `blood_group`, `dob`, `weight`, `city_id`, `phone`, `cnic`, `last_donation_date`, `is_available`, `created_at`) VALUES
(1, 8, 'O-', '1998-05-14', 68.5, 1, '0300-1234567', '42101-1234567-1', '2026-06-10', 1, NOW()),
(2, 9, 'A+', '2001-11-20', 54.0, 1, '0321-9876543', '42201-9876543-2', '2026-05-12', 1, NOW()),
(3, 10, 'B+', '1995-02-18', 76.0, 2, '0333-5551234', '35202-5551234-3', '2026-07-01', 1, NOW()),
(4, 11, 'O+', '2000-09-09', 58.0, 2, '0345-4443210', '35201-4443210-4', '2026-04-15', 1, NOW()),
(5, 12, 'AB+', '1996-03-22', 80.0, 3, '0312-3339988', '61101-3339988-5', NULL, 1, NOW()),
(6, 13, 'A-', '1999-07-11', 65.5, 3, '0301-8882233', '61101-8882233-6', '2026-08-01', 1, NOW()),
(7, 14, 'B-', '2002-01-30', 52.0, 4, '0302-7771122', '37405-7771122-7', NULL, 1, NOW()),
(8, 15, 'AB-', '1992-12-05', 82.0, 4, '0334-6660011', '37405-6660011-8', '2026-01-10', 1, NOW()),
(9, 16, 'O+', '1997-08-19', 71.0, 5, '0313-5559900', '17301-5559900-9', '2026-07-20', 1, NOW()),
(10, 17, 'A+', '2003-04-16', 55.0, 5, '0322-4448899', '17301-4448899-1', '2026-05-25', 1, NOW()),
(11, 18, 'O-', '1994-10-02', 74.0, 2, '0300-9998877', '35202-9998877-3', '2026-07-15', 1, NOW()),
(12, 19, 'B+', '1999-06-14', 69.0, 1, '0346-1122334', '42301-1122334-5', NULL, 1, NOW()),
(13, 20, 'O+', '2001-08-08', 56.5, 7, '0305-6677889', '36302-6677889-2', '2026-08-05', 1, NOW()),
(14, 21, 'A+', '1996-12-25', 73.0, 8, '0315-9988776', '33100-9988776-7', '2026-06-30', 1, NOW()),
(15, 22, 'B-', '2000-03-17', 53.0, 9, '0323-5544332', '41303-5544332-4', NULL, 1, NOW()),
(16, 23, 'AB+', '1993-05-29', 85.0, 6, '0335-2233445', '54400-2233445-9', '2026-02-14', 1, NOW()),
(17, 24, 'O-', '1998-11-11', 67.0, 3, '0308-4455667', '61101-4455667-1', '2026-06-18', 1, NOW()),
(18, 25, 'A-', '2002-07-04', 51.5, 2, '0314-7788990', '35201-7788990-8', '2026-07-10', 1, NOW()),
(19, 26, 'B+', '1995-09-15', 77.0, 1, '0307-3344556', '42201-3344556-3', '2026-05-02', 1, NOW()),
(20, 27, 'O+', '1991-01-28', 75.0, 1, '0324-8899001', '42101-8899001-5', '2026-07-28', 1, NOW()),
(21, 28, 'A+', '1997-04-03', 66.0, 5, '0331-6677880', '17301-6677880-7', NULL, 1, NOW()),
(22, 29, 'AB-', '2001-10-10', 57.0, 4, '0343-2211445', '37405-2211445-6', '2026-03-03', 1, NOW()),
(23, 30, 'B+', '1993-08-21', 79.0, 11, '0304-5566778', '34101-5566778-9', '2026-06-05', 1, NOW()),
(24, 31, 'O-', '1999-02-14', 68.0, 10, '0311-9900112', '45501-9900112-2', NULL, 1, NOW()),
(25, 32, 'A-', '2000-12-01', 54.0, 7, '0320-1122445', '36302-1122445-4', '2026-05-18', 1, NOW()),
(26, 33, 'O+', '1990-06-19', 82.0, 3, '0336-7788112', '61101-7788112-1', '2026-07-05', 1, NOW()),
(27, 34, 'B+', '1992-03-01', 84.0, 5, '0309-8877665', '17301-8877665-3', '2026-04-12', 1, NOW()),
(28, 35, 'AB+', '1996-07-27', 72.0, 2, '0316-4433221', '35202-4433221-7', NULL, 1, NOW()),
(29, 36, 'O-', '1995-11-05', 78.0, 4, '0325-6655443', '37405-6655443-8', '2026-06-25', 1, NOW()),
(30, 37, 'A+', '1993-09-03', 70.0, 1, '0337-1199887', '42401-1199887-5', '2026-07-12', 1, NOW()),
(31, 38, 'B-', '2002-05-15', 52.5, 12, '0347-8899223', '13101-8899223-4', NULL, 1, NOW()),
(32, 39, 'O+', '1998-04-20', 74.0, 4, '0303-3322110', '37405-3322110-6', '2026-07-18', 1, NOW()),
(33, 40, 'A+', '2000-02-28', 75.0, 5, '0317-5544119', '17301-5544119-2', '2026-05-30', 1, NOW()),
(34, 41, 'AB+', '1997-10-15', 68.0, 2, '0326-7788334', '35202-7788334-1', '2026-06-14', 1, NOW()),
(35, 42, 'B+', '1996-01-12', 71.0, 1, '0332-9988221', '42101-9988221-9', '2026-07-09', 1, NOW());

-- 7. Hospital Blood Inventory (Pre-stocked units across hospitals)
INSERT INTO `blood_inventory` (`hospital_id`, `blood_group`, `units_available`) VALUES
(1, 'A+', 12), (1, 'A-', 3), (1, 'B+', 15), (1, 'B-', 2), (1, 'AB+', 6), (1, 'AB-', 1), (1, 'O+', 20), (1, 'O-', 4),
(2, 'A+', 8),  (2, 'A-', 2), (2, 'B+', 14), (2, 'B-', 4), (2, 'AB+', 5), (2, 'AB-', 2), (2, 'O+', 18), (2, 'O-', 3),
(3, 'A+', 10), (3, 'A-', 4), (3, 'B+', 12), (3, 'B-', 1), (3, 'AB+', 4), (3, 'AB-', 1), (3, 'O+', 15), (3, 'O-', 5),
(4, 'A+', 6),  (4, 'A-', 1), (4, 'B+', 9),  (4, 'B-', 2), (4, 'AB+', 3), (4, 'AB-', 0), (4, 'O+', 11), (4, 'O-', 2),
(5, 'A+', 14), (5, 'A-', 2), (5, 'B+', 18), (5, 'B-', 3), (5, 'AB+', 7), (5, 'AB-', 1), (5, 'O+', 22), (5, 'O-', 3);

-- 8. Blood Requests (22 Requests across Critical, Urgent, Normal priorities)
INSERT INTO `blood_requests` (`id`, `hospital_id`, `blood_group`, `units_needed`, `units_fulfilled`, `urgency`, `required_by`, `ward_notes`, `status`, `created_at`) VALUES
(1, 1, 'O-', 2, 1, 'Critical', DATE_ADD(NOW(), INTERVAL 4 HOUR), 'Emergency Trauma ICU - Road Traffic Accident', 'open', NOW()),
(2, 1, 'A+', 3, 3, 'Urgent', DATE_SUB(NOW(), INTERVAL 119 DAY), 'Cardiovascular Surgery Ward 4B', 'fulfilled', DATE_SUB(NOW(), INTERVAL 120 DAY)),
(3, 2, 'B+', 2, 0, 'Critical', DATE_ADD(NOW(), INTERVAL 6 HOUR), 'Pediatric Oncology Ward - Chemotherapy anemia', 'open', NOW()),
(4, 2, 'O+', 4, 1, 'Urgent', DATE_ADD(NOW(), INTERVAL 18 HOUR), 'Bone Marrow Transplant Unit', 'open', NOW()),
(5, 3, 'AB-', 1, 0, 'Critical', DATE_ADD(NOW(), INTERVAL 3 HOUR), 'Gynecology Emergency OT - Postpartum Hemorrhage', 'open', NOW()),
(6, 3, 'A-', 2, 0, 'Normal', DATE_ADD(NOW(), INTERVAL 48 HOUR), 'Orthopedic Surgery scheduled replacement', 'open', NOW()),
(7, 4, 'O-', 3, 0, 'Critical', DATE_ADD(NOW(), INTERVAL 5 HOUR), 'Mass Casualty Emergency Triage', 'open', NOW()),
(8, 4, 'B-', 1, 1, 'Urgent', DATE_SUB(NOW(), INTERVAL 124 DAY), 'Nephrology Ward - Dialysis support', 'fulfilled', DATE_SUB(NOW(), INTERVAL 125 DAY)),
(9, 5, 'AB+', 2, 0, 'Normal', DATE_ADD(NOW(), INTERVAL 36 HOUR), 'Surgical Ward 7 - Hernia repair with low platelets', 'open', NOW()),
(10, 5, 'O+', 3, 3, 'Urgent', DATE_SUB(NOW(), INTERVAL 109 DAY), 'Dengue Hemorrhagic fever ICU', 'fulfilled', DATE_SUB(NOW(), INTERVAL 110 DAY)),
(11, 1, 'B+', 2, 1, 'Urgent', DATE_ADD(NOW(), INTERVAL 8 HOUR), 'Burn Center High Dependency Unit', 'open', NOW()),
(12, 2, 'A+', 1, 0, 'Normal', DATE_ADD(NOW(), INTERVAL 72 HOUR), 'Thalassemia Daycare transfusion', 'open', NOW()),
(13, 3, 'O+', 2, 0, 'Normal', DATE_ADD(NOW(), INTERVAL 48 HOUR), 'General Surgery Ward C', 'open', NOW()),
(14, 4, 'A+', 2, 2, 'Urgent', DATE_SUB(NOW(), INTERVAL 5 HOUR), 'Emergency Ward - Stabbing trauma', 'fulfilled', DATE_SUB(NOW(), INTERVAL 1 DAY)),
(15, 5, 'B+', 4, 0, 'Critical', DATE_ADD(NOW(), INTERVAL 2 HOUR), 'Obstetrics Emergency OT', 'open', NOW()),
(16, 1, 'AB-', 1, 0, 'Critical', DATE_SUB(NOW(), INTERVAL 10 HOUR), 'Expired emergency request sample', 'expired', DATE_SUB(NOW(), INTERVAL 20 HOUR)),
(17, 2, 'O-', 2, 0, 'Critical', DATE_ADD(NOW(), INTERVAL 7 HOUR), 'Acute Leukemia patient crisis', 'open', NOW()),
(18, 3, 'B+', 1, 0, 'Normal', DATE_ADD(NOW(), INTERVAL 60 HOUR), 'Elective Knee Replacement', 'open', NOW()),
(19, 5, 'A-', 2, 1, 'Urgent', DATE_ADD(NOW(), INTERVAL 15 HOUR), 'Gastric Ulcer bleed unit', 'open', NOW()),
(20, 1, 'O+', 2, 0, 'Normal', DATE_ADD(NOW(), INTERVAL 50 HOUR), 'Scheduled CABG Surgery', 'open', NOW()),
(21, 2, 'AB+', 1, 1, 'Urgent', DATE_SUB(NOW(), INTERVAL 2 DAY), 'Liver Transplant recipient', 'fulfilled', DATE_SUB(NOW(), INTERVAL 3 DAY)),
(22, 4, 'O+', 3, 0, 'Critical', DATE_ADD(NOW(), INTERVAL 4 HOUR), 'Highway accident multiple polytrauma victims', 'open', NOW());

-- 9. Request Matches (Generated algorithmic donor matches)
INSERT INTO `request_matches` (`id`, `request_id`, `donor_id`, `score`, `status`, `responded_at`, `created_at`) VALUES
(1, 1, 1, 95.00, 'accepted', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(2, 1, 11, 75.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(3, 1, 17, 72.00, 'declined', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(4, 2, 2, 98.00, 'donated', DATE_SUB(NOW(), INTERVAL 120 DAY), DATE_SUB(NOW(), INTERVAL 120 DAY)),
(5, 2, 30, 92.00, 'donated', DATE_SUB(NOW(), INTERVAL 120 DAY), DATE_SUB(NOW(), INTERVAL 120 DAY)),
(6, 2, 33, 90.00, 'donated', DATE_SUB(NOW(), INTERVAL 120 DAY), DATE_SUB(NOW(), INTERVAL 120 DAY)),
(7, 3, 3, 95.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(8, 3, 28, 85.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(9, 4, 4, 96.00, 'accepted', DATE_SUB(NOW(), INTERVAL 2 HOUR), DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(10, 4, 11, 80.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 4 HOUR)),
(11, 5, 8, 92.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(12, 5, 22, 88.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(13, 7, 9, 85.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(14, 8, 7, 96.00, 'donated', DATE_SUB(NOW(), INTERVAL 125 DAY), DATE_SUB(NOW(), INTERVAL 125 DAY)),
(15, 10, 1, 85.00, 'donated', DATE_SUB(NOW(), INTERVAL 110 DAY), DATE_SUB(NOW(), INTERVAL 110 DAY)),
(16, 10, 19, 95.00, 'donated', DATE_SUB(NOW(), INTERVAL 110 DAY), DATE_SUB(NOW(), INTERVAL 110 DAY)),
(17, 10, 20, 93.00, 'donated', DATE_SUB(NOW(), INTERVAL 110 DAY), DATE_SUB(NOW(), INTERVAL 110 DAY)),
(18, 11, 12, 94.00, 'accepted', DATE_SUB(NOW(), INTERVAL 1 HOUR), DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(19, 15, 12, 90.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(20, 15, 19, 88.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(21, 17, 1, 95.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(22, 22, 9, 90.00, 'notified', NULL, DATE_SUB(NOW(), INTERVAL 1 HOUR));

-- 10. Completed Donations
INSERT INTO `donations` (`id`, `match_id`, `units`, `donated_on`, `verified_by`, `notes`) VALUES
(1, 4, 1, DATE_SUB(NOW(), INTERVAL 120 DAY), 2, 'Successful screening & 450ml donation.'),
(2, 5, 1, DATE_SUB(NOW(), INTERVAL 120 DAY), 2, 'Standard healthy donation completed.'),
(3, 6, 1, DATE_SUB(NOW(), INTERVAL 120 DAY), 2, 'Donor arrived on urgent notification.'),
(4, 14, 1, DATE_SUB(NOW(), INTERVAL 125 DAY), 5, 'Rare B- unit secured for pediatric dialysis.'),
(5, 15, 1, DATE_SUB(NOW(), INTERVAL 110 DAY), 6, 'Universal O- emergency transfusion unit.'),
(6, 16, 1, DATE_SUB(NOW(), INTERVAL 110 DAY), 6, 'Completed without complications.'),
(7, 17, 1, DATE_SUB(NOW(), INTERVAL 110 DAY), 6, 'Dengue recovery patient received unit.');

-- 11. In-App Notifications
INSERT INTO `notifications` (`user_id`, `message`, `link`, `is_read`, `created_at`) VALUES
(8, 'URGENT: Aga Khan University Hospital urgently needs O- blood for a critical patient.', 'donor_dashboard.php', 1, DATE_SUB(NOW(), INTERVAL 2 HOUR)),
(9, 'Aga Khan University Hospital verified and accepted your blood donation. Thank you for saving lives!', 'donor_dashboard.php', 1, DATE_SUB(NOW(), INTERVAL 2 DAY)),
(10, 'Shaukat Khanum Memorial Hospital has matched your B+ profile for a pediatric emergency.', 'donor_dashboard.php', 0, DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(2, 'Donor Muhammad Usman Khan (O-) accepted your Critical blood request #1.', 'hospital_request.php?id=1', 0, DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(1, 'New hospital registration awaiting review: Holy Family Hospital Rawalpindi.', 'admin_hospitals.php', 0, NOW());

-- 12. Audit Logs (Compliance & Privacy Tracking)
INSERT INTO `audit_logs` (`user_id`, `action`, `entity`, `old_value`, `new_value`, `ip_address`, `created_at`) VALUES
(1, 'VERIFY_HOSPITAL', 'hospitals:1', 'verification_status:pending', 'verification_status:verified', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(1, 'VERIFY_HOSPITAL', 'hospitals:2', 'verification_status:pending', 'verification_status:verified', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 5 DAY)),
(2, 'CREATE_REQUEST', 'blood_requests:1', NULL, 'BloodGroup: O-, Urgency: Critical, Units: 2', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 3 HOUR)),
(8, 'ACCEPT_MATCH', 'request_matches:1', 'status:notified', 'status:accepted', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 1 HOUR)),
(2, 'REVEAL_DONOR_CONTACT', 'donors:1', 'phone:MASKED', 'phone:REVEALED_0300-1234567', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 50 MINUTE)),
(2, 'COMPLETE_DONATION', 'donations:1', 'match_id:4', 'units:1, verified_by:2', '127.0.0.1', DATE_SUB(NOW(), INTERVAL 2 DAY));
