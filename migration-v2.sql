-- =====================================================================
-- Marks System v2 migration — Admin + Teacher panels
-- Agar database.sql (v2) se fresh install kiya hai to ye NAHI chalana.
-- Ye sirf purane v1 database ko upgrade karta hai.
-- =====================================================================

ALTER TABLE users
    ADD COLUMN role ENUM('admin','teacher') NOT NULL DEFAULT 'teacher' AFTER password_hash,
    ADD COLUMN is_active TINYINT(1) NOT NULL DEFAULT 1 AFTER display_name;

-- Pehle wala admin account admin hi rahe
UPDATE users SET role = 'admin' WHERE username = 'admin';

-- Teacher ko kaunsi class(es) mili hain
CREATE TABLE IF NOT EXISTS teacher_classes (
    user_id INT UNSIGNED NOT NULL,
    class_id INT UNSIGNED NOT NULL,
    PRIMARY KEY (user_id, class_id),
    CONSTRAINT fk_tc_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_tc_class FOREIGN KEY (class_id) REFERENCES classes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
