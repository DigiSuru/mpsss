-- =====================================================================
-- Marks System v3 migration — API tokens (Vercel frontend ke liye)
-- Fresh install par database.sql me ye table pehle se hai; ye file sirf
-- purane database (v1/v2) ko upgrade karne ke liye hai. Ek hi baar chalao.
-- =====================================================================

CREATE TABLE IF NOT EXISTS api_tokens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    token_hash CHAR(64) NOT NULL UNIQUE,
    expires_at DATETIME NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_token_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
