-- =====================================================================
-- IUB & E Web Portal - MySQL schema + seed data (plain PHP / XAMPP)
-- The Islamia University of Bahawalpur, Department of Information Technology
--
-- Import in phpMyAdmin (Import tab) or:  mysql -u root < database.sql
-- WARNING: re-importing DROPS and recreates all portal tables, wiping
-- any data entered since the last import.
--
-- Schema and seed data for the portal; seed data includes
-- seed_database.py. Demo passwords are stored as bcrypt hashes
-- (PHP password_hash / password_verify compatible, $2y$):
--   Admin@12345 / Teacher@12345 / Student@12345  (see README.md)
-- =====================================================================

CREATE DATABASE IF NOT EXISTS `iub_web_portal`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `iub_web_portal`;

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `marks`;
DROP TABLE IF EXISTS `announcements`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `enrollments`;
DROP TABLE IF EXISTS `course_resources`;
DROP TABLE IF EXISTS `courses`;
DROP TABLE IF EXISTS `teachers`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `programmes`;
DROP TABLE IF EXISTS `departments`;
SET FOREIGN_KEY_CHECKS = 1;

-- ---------------------------------------------------------------------
-- Departments / Programmes
-- ---------------------------------------------------------------------
CREATE TABLE `departments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_departments_name` (`name`),
  UNIQUE KEY `uq_departments_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `programmes` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `department_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `code` VARCHAR(20) NOT NULL,
  `total_semesters` TINYINT UNSIGNED NOT NULL DEFAULT 8,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_programmes_code` (`code`),
  KEY `idx_programmes_department` (`department_id`),
  CONSTRAINT `fk_programmes_department` FOREIGN KEY (`department_id`)
    REFERENCES `departments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Users + student/teacher profiles
-- ---------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `password_hash` VARCHAR(255) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(254) NOT NULL,
  `phone` VARCHAR(11) NOT NULL DEFAULT '',
  `role` ENUM('student','teacher','admin') NOT NULL DEFAULT 'student',
  `department_id` INT UNSIGNED NULL,
  `status` ENUM('pending','active','inactive') NOT NULL DEFAULT 'pending',
  `photo` VARCHAR(255) NULL,
  `registration_number` VARCHAR(50) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_registration_number` (`registration_number`),
  KEY `idx_users_department` (`department_id`),
  KEY `idx_users_role_status` (`role`, `status`),
  CONSTRAINT `fk_users_department` FOREIGN KEY (`department_id`)
    REFERENCES `departments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `programme_id` INT UNSIGNED NULL,
  `current_semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `address` VARCHAR(255) NOT NULL DEFAULT '',
  `cgpa` DECIMAL(3,2) NOT NULL DEFAULT 0.00,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_students_user` (`user_id`),
  KEY `idx_students_programme` (`programme_id`),
  CONSTRAINT `fk_students_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_students_programme` FOREIGN KEY (`programme_id`)
    REFERENCES `programmes` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `teachers` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `qualification` VARCHAR(100) NOT NULL DEFAULT '',
  `specialization` VARCHAR(100) NOT NULL DEFAULT '',
  `office_location` VARCHAR(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_teachers_user` (`user_id`),
  CONSTRAINT `fk_teachers_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Courses, resources, enrollments
-- ---------------------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_code` VARCHAR(15) NOT NULL,
  `course_title` VARCHAR(120) NOT NULL,
  `credit_hours` TINYINT UNSIGNED NOT NULL DEFAULT 3,
  `department_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `teacher_id` INT UNSIGNED NULL,
  `description` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_courses_code` (`course_code`),
  KEY `idx_courses_department` (`department_id`),
  KEY `idx_courses_teacher` (`teacher_id`),
  CONSTRAINT `fk_courses_department` FOREIGN KEY (`department_id`)
    REFERENCES `departments` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fk_courses_teacher` FOREIGN KEY (`teacher_id`)
    REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `course_resources` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `uploaded_by` INT UNSIGNED NULL,
  `title` VARCHAR(150) NOT NULL,
  `file` VARCHAR(255) NULL,
  `external_url` VARCHAR(300) NULL,
  `description` TEXT NULL,
  `uploaded_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_resources_course` (`course_id`),
  KEY `idx_resources_uploaded_by` (`uploaded_by`),
  CONSTRAINT `fk_resources_course` FOREIGN KEY (`course_id`)
    REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_resources_uploaded_by` FOREIGN KEY (`uploaded_by`)
    REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `enrollments` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `enrollment_date` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `status` ENUM('active','completed','dropped') NOT NULL DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_enrollments_student_course` (`student_id`, `course_id`),
  KEY `idx_enrollments_course` (`course_id`),
  CONSTRAINT `fk_enrollments_student` FOREIGN KEY (`student_id`)
    REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_enrollments_course` FOREIGN KEY (`course_id`)
    REFERENCES `courses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ---------------------------------------------------------------------
-- Attendance / announcements / marks / activity logs
-- ---------------------------------------------------------------------
CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('present','absent') NOT NULL,
  `created_by` INT UNSIGNED NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attendance_student_course_date` (`student_id`, `course_id`, `attendance_date`),
  KEY `idx_attendance_student_course` (`student_id`, `course_id`),
  KEY `idx_attendance_course_date` (`course_id`, `attendance_date`),
  KEY `idx_attendance_created_by` (`created_by`),
  CONSTRAINT `fk_attendance_student` FOREIGN KEY (`student_id`)
    REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attendance_course` FOREIGN KEY (`course_id`)
    REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_attendance_created_by` FOREIGN KEY (`created_by`)
    REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `announcements` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `course_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED NOT NULL,
  `title` VARCHAR(150) NOT NULL,
  `content` TEXT NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_announcements_course` (`course_id`),
  KEY `idx_announcements_teacher` (`teacher_id`),
  CONSTRAINT `fk_announcements_course` FOREIGN KEY (`course_id`)
    REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_announcements_teacher` FOREIGN KEY (`teacher_id`)
    REFERENCES `teachers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `marks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `mid_term` DECIMAL(5,2) NULL,
  `final_term` DECIMAL(5,2) NULL,
  `assignment` DECIMAL(5,2) NULL,
  `total_marks` DECIMAL(5,2) NULL,
  `grade` VARCHAR(2) NULL,
  `grade_point` DECIMAL(3,2) NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
  `updated_by` INT UNSIGNED NULL,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_marks_student_course` (`student_id`, `course_id`),
  KEY `idx_marks_student_course` (`student_id`, `course_id`),
  KEY `idx_marks_course` (`course_id`),
  KEY `idx_marks_updated_by` (`updated_by`),
  CONSTRAINT `fk_marks_student` FOREIGN KEY (`student_id`)
    REFERENCES `students` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_marks_course` FOREIGN KEY (`course_id`)
    REFERENCES `courses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_marks_updated_by` FOREIGN KEY (`updated_by`)
    REFERENCES `teachers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `activity_logs` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NULL,
  `action` VARCHAR(100) NOT NULL,
  `ip_address` VARCHAR(45) NULL,
  `details` TEXT NULL,
  `timestamp` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_activity_logs_user` (`user_id`),
  KEY `idx_activity_logs_timestamp` (`timestamp`),
  CONSTRAINT `fk_activity_logs_user` FOREIGN KEY (`user_id`)
    REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================================
-- SEED DATA (mirrors seed_database.py, explicit IDs)
-- =====================================================================

INSERT INTO `departments` (`id`, `name`, `code`, `description`) VALUES
  (1, 'Department of Information Technology', 'IT', 'Faculty of Computing - The Islamia University of Bahawalpur'),
  (2, 'Department of Computer Science',       'CS', 'Faculty of Computing - The Islamia University of Bahawalpur'),
  (3, 'Department of Software Engineering',   'SE', 'Faculty of Computing - The Islamia University of Bahawalpur');

INSERT INTO `programmes` (`id`, `department_id`, `name`, `code`, `total_semesters`) VALUES
  (1, 1, 'BS Information Technology', 'BSIT', 8),
  (2, 2, 'BS Computer Science',       'BSCS', 8);

-- Passwords (bcrypt $2y$, verify with PHP password_verify):
--   admin   -> Admin@12345    teachers -> Teacher@12345    students -> Student@12345
INSERT INTO `users`
  (`id`, `password_hash`, `full_name`, `email`, `phone`, `role`, `department_id`, `status`, `photo`, `registration_number`) VALUES
  (1, '$2y$10$qOyD.bL6v/9kRfnkNnBEeONeEtKjFD0pYTsxJ9WiVjkw6Fa96gZyy', 'Central System Administrator', 'admin@iub.edu.pk',     '03001234567', 'admin',   1, 'active',  NULL, 'IUB-ADMIN-001'),
  (2, '$2y$10$V4UbJsM8vF8bVHGycGgYmenVpeGpcIBCXXAxLPZMcwvDuxlGUhaQ2', 'Dr. Rizwan Ali Shah',          'dr.rizwan@iub.edu.pk', '03019876543', 'teacher', 1, 'active',  NULL, 'IUB-FAC-101'),
  (3, '$2y$10$V4UbJsM8vF8bVHGycGgYmenVpeGpcIBCXXAxLPZMcwvDuxlGUhaQ2', 'Dr. Asif Mehmood',             'dr.asif@iub.edu.pk',   '03028765432', 'teacher', 1, 'active',  NULL, 'IUB-FAC-102'),
  (4, '$2y$10$.IzG/zLDvTF64Siav/8.fOi8c192itTXAP43Oz2YFFOjKZQk3V5AK', 'Masood Ul Rehman',             'masood@iub.edu.pk',    '03009988776', 'student', 1, 'active',  NULL, 'S23BINFT1M01101'),
  (5, '$2y$10$.IzG/zLDvTF64Siav/8.fOi8c192itTXAP43Oz2YFFOjKZQk3V5AK', 'Ayesha Khan',                  'ayesha@iub.edu.pk',    '03011122334', 'student', 1, 'active',  NULL, 'S23BINFT1M01102'),
  (6, '$2y$10$.IzG/zLDvTF64Siav/8.fOi8c192itTXAP43Oz2YFFOjKZQk3V5AK', 'Muhammad Usman',               'usman@iub.edu.pk',     '03035556677', 'student', 1, 'pending', NULL, 'S23BINFT1M01103');

INSERT INTO `teachers` (`id`, `user_id`, `qualification`, `specialization`, `office_location`) VALUES
  (1, 2, 'Ph.D. in Computer Science',    'Information Systems & Advanced Networking', 'Faculty Block A, Room 102'),
  (2, 3, 'Ph.D. in Software Engineering','Web Engineering & Database Design',         'Faculty Block A, Room 108');

-- CGPA: seed_database.py starts Masood at 3.85 / Ayesha at 3.60, but saving
-- their marks recalculates CGPA (all A grades) to 4.00 for both; the final
-- values below match that end state.
INSERT INTO `students` (`id`, `user_id`, `programme_id`, `current_semester`, `address`, `cgpa`) VALUES
  (1, 4, 1, 4, 'Model Town, Bahawalpur',       4.00),
  (2, 5, 1, 4, 'Satellite Town, Bahawalpur',   4.00),
  (3, 6, 1, 4, 'University Colony, Bahawalpur', 0.00);

INSERT INTO `courses`
  (`id`, `course_code`, `course_title`, `credit_hours`, `department_id`, `semester`, `teacher_id`, `description`) VALUES
  (1, 'IT-1101', 'Object Oriented Programming',            3, 1, 4, 1, 'Advanced principles of object-oriented design, inheritance, polymorphism, design patterns, and clean code architecture.'),
  (2, 'IT-2201', 'Database Management Systems',            4, 1, 4, 1, 'Relational data modeling, SQL queries, normalization, ACID transactions, and MySQL database optimization.'),
  (3, 'IT-3301', 'Web Engineering & Technologies',         3, 1, 4, 2, 'Web architectures, frontend frameworks, responsive UI design with Bootstrap, and full-stack backend development.'),
  (4, 'IT-4401', 'Final Year Project - IUB & E Web Portal', 6, 1, 4, 1, 'Capstone university software engineering project: developing the official web portal for IUB & E academic operations.');

-- Both active students enrolled in all four courses (semester 4).
INSERT INTO `enrollments` (`id`, `student_id`, `course_id`, `semester`, `status`) VALUES
  (1, 1, 1, 4, 'active'),
  (2, 1, 2, 4, 'active'),
  (3, 1, 3, 4, 'active'),
  (4, 1, 4, 4, 'active'),
  (5, 2, 1, 4, 'active'),
  (6, 2, 2, 4, 'active'),
  (7, 2, 3, 4, 'active'),
  (8, 2, 4, 4, 'active');

-- Attendance for IT-1101 + IT-2201 over the last 5 class dates
-- (14, 11, 7, 4 and 1 days before import, as in seed_database.py).
-- Ayesha Khan is absent for IT-1101 on the second date; all others present.
INSERT INTO `attendance` (`id`, `student_id`, `course_id`, `attendance_date`, `status`, `created_by`) VALUES
  (1,  1, 1, CURDATE() - INTERVAL 14 DAY, 'present', 1),
  (2,  2, 1, CURDATE() - INTERVAL 14 DAY, 'present', 1),
  (3,  1, 2, CURDATE() - INTERVAL 14 DAY, 'present', 1),
  (4,  2, 2, CURDATE() - INTERVAL 14 DAY, 'present', 1),
  (5,  1, 1, CURDATE() - INTERVAL 11 DAY, 'present', 1),
  (6,  2, 1, CURDATE() - INTERVAL 11 DAY, 'absent',  1),
  (7,  1, 2, CURDATE() - INTERVAL 11 DAY, 'present', 1),
  (8,  2, 2, CURDATE() - INTERVAL 11 DAY, 'present', 1),
  (9,  1, 1, CURDATE() - INTERVAL 7 DAY,  'present', 1),
  (10, 2, 1, CURDATE() - INTERVAL 7 DAY,  'present', 1),
  (11, 1, 2, CURDATE() - INTERVAL 7 DAY,  'present', 1),
  (12, 2, 2, CURDATE() - INTERVAL 7 DAY,  'present', 1),
  (13, 1, 1, CURDATE() - INTERVAL 4 DAY,  'present', 1),
  (14, 2, 1, CURDATE() - INTERVAL 4 DAY,  'present', 1),
  (15, 1, 2, CURDATE() - INTERVAL 4 DAY,  'present', 1),
  (16, 2, 2, CURDATE() - INTERVAL 4 DAY,  'present', 1),
  (17, 1, 1, CURDATE() - INTERVAL 1 DAY,  'present', 1),
  (18, 2, 1, CURDATE() - INTERVAL 1 DAY,  'present', 1),
  (19, 1, 2, CURDATE() - INTERVAL 1 DAY,  'present', 1),
  (20, 2, 2, CURDATE() - INTERVAL 1 DAY,  'present', 1);

-- Marks: total = midterm (30) + final (50) + assignment (20); grade auto-derived.
INSERT INTO `marks`
  (`id`, `student_id`, `course_id`, `mid_term`, `final_term`, `assignment`, `total_marks`, `grade`, `grade_point`, `semester`, `is_locked`, `updated_by`) VALUES
  (1, 1, 1, 28.50, 47.00, 19.00, 94.50, 'A', 4.00, 4, 0, 1),
  (2, 1, 2, 27.00, 46.00, 18.50, 91.50, 'A', 4.00, 4, 0, 1),
  (3, 1, 3, 26.00, 44.00, 18.00, 88.00, 'A', 4.00, 4, 0, 2),
  (4, 2, 1, 24.00, 40.00, 16.00, 80.00, 'A', 4.00, 4, 0, 1);

INSERT INTO `course_resources` (`id`, `course_id`, `uploaded_by`, `title`, `file`, `external_url`, `description`) VALUES
  (1, 1, 1, 'Course Outline & Lecture 01 Slides', NULL, 'https://my.iub.edu.pk/resources/it1101-syllabus.pdf', 'Comprehensive syllabus, textbook references, and week-by-week lecture plan.'),
  (2, 2, 1, 'MySQL Schema Design Guide & Lab Exercises', NULL, 'https://dev.mysql.com/doc/refman/8.0/en/', 'Standard normalization guidelines, indexing rules, and relational modeling.');

INSERT INTO `announcements` (`id`, `course_id`, `teacher_id`, `title`, `content`) VALUES
  (1, 1, 1, 'Midterm Examination Announcement', 'Dear students, the Midterm Examination for Object Oriented Programming is scheduled for next Monday in Lab 04. Please bring your official university ID cards.'),
  (2, 4, 1, 'FYP Architecture & SDD Review Meeting', 'Final Year Project progress review session will take place this Thursday at 11:00 AM in the IT Department Conference Room.');

INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `ip_address`, `details`) VALUES
  (1, 1, 'SYSTEM_INITIALIZED', '127.0.0.1', 'IUB & E Web Portal academic database initialized and seeded successfully.');
