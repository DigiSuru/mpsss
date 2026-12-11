-- =====================================================================
-- School Marks System — Database Schema (MySQL / MariaDB)
-- Modern Public Sr. Sec. School style marks register
-- Import: phpMyAdmin me naya database banao (marks_system), phir ye
-- file import karo. Config me wahi DB naam/user/password daalo.
-- =====================================================================

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher') NOT NULL DEFAULT 'teacher',
    display_name VARCHAR(100) NOT NULL DEFAULT 'Admin',
    is_active TINYINT(1) NOT NULL DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Default login: admin / admin123  (pehle login ke baad password badal lena)
INSERT INTO users (username, password_hash, role, display_name) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 'Administrator')
ON DUPLICATE KEY UPDATE username = username;

-- Teacher ko kaunsi class(es) mili hain (teacher sirf apni class dekhega)
CREATE TABLE IF NOT EXISTS teacher_classes (
    user_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, class_id),
    CONSTRAINT fk_tc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tc_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS classes (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(50) NOT NULL,          -- LKG, UKG, 1st, 2nd, 3rd ...
    section VARCHAR(10) NOT NULL DEFAULT 'A',
    sort_order INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_class_section (class_name, section)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS students (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_id INT UNSIGNED NOT NULL,
    roll_no INT NOT NULL,
    sr_no VARCHAR(30) NULL,                   -- school SR number (optional)
    student_name VARCHAR(100) NOT NULL,
    father_name VARCHAR(100) NULL,
    status ENUM('active','left') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_class_roll (class_id, roll_no),
    KEY idx_students_class (class_id),
    CONSTRAINT fk_students_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS subjects (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    subject_name VARCHAR(60) NOT NULL UNIQUE, -- Hindi, English, Maths, EVS, G.K. ...
    sort_order INT NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Kaunsi class me kaunse subjects hain (har class ka set alag ho sakta hai)
CREATE TABLE IF NOT EXISTS class_subjects (
    class_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (class_id, subject_id),
    CONSTRAINT fk_cs_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE,
    CONSTRAINT fk_cs_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS exams (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_name VARCHAR(60) NOT NULL,           -- 1st Unit Test, Half Yearly ...
    session VARCHAR(20) NOT NULL DEFAULT '2026-27',
    sort_order INT NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_exam_session (exam_name, session)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Har exam me har subject ke max marks (Unit = 10, Half Yearly = 100 jaise)
CREATE TABLE IF NOT EXISTS exam_subjects (
    exam_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    max_marks DECIMAL(6,2) NOT NULL DEFAULT 100,
    PRIMARY KEY (exam_id, subject_id),
    CONSTRAINT fk_es_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_es_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS marks (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id INT UNSIGNED NOT NULL,
    exam_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    marks_obtained DECIMAL(6,2) NULL,         -- NULL = absent / not entered
    is_absent TINYINT(1) NOT NULL DEFAULT 0,  -- 1 = absent ('-' print hoga)
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_mark (student_id, exam_id, subject_id),
    KEY idx_marks_exam (exam_id),
    CONSTRAINT fk_marks_student FOREIGN KEY (student_id) REFERENCES students(id) ON DELETE CASCADE,
    CONSTRAINT fk_marks_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE,
    CONSTRAINT fk_marks_subject FOREIGN KEY (subject_id) REFERENCES subjects(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ---------------- Seed data (bad me admin panel se badal sakte ho) ----------------
INSERT INTO classes (class_name, section, sort_order) VALUES
('LKG','A',1),('UKG','A',2),('1st','A',3),('2nd','A',4),('3rd','A',5),
('4th','A',6),('5th','A',7),('6th','A',8),('7th','A',9),('8th','A',10),
('9th','A',11),('10th','A',12),('11th','A',13),('12th','A',14)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

INSERT INTO subjects (subject_name, sort_order) VALUES
('Hindi',1),('English',2),('Maths',3),('EVS',4),('G.K.',5),
('Science',6),('Social Science',7),('Sanskrit',8),('Computer',9),('Art',10)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

INSERT INTO exams (exam_name, session, sort_order) VALUES
('1st Unit Test','2026-27',1),
('2nd Unit Test','2026-27',2),
('Half Yearly','2026-27',3),
('3rd Unit Test','2026-27',4),
('Annual','2026-27',5)
ON DUPLICATE KEY UPDATE sort_order = VALUES(sort_order);

-- API tokens (Vercel frontend login ke liye)
CREATE TABLE IF NOT EXISTS api_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
