-- ============================================================
-- SleepGuard AI — Admin Panel Migration (Add-On)
-- Run this AFTER the original database.sql
-- ============================================================

USE sleep_disorder_db;

-- ----------------------------
-- 1. Add 'role' column to users
-- ----------------------------
ALTER TABLE users
    ADD COLUMN role ENUM('user','admin') NOT NULL DEFAULT 'user'
    AFTER password;

-- ----------------------------
-- 2. Activity logs table
-- ----------------------------
CREATE TABLE IF NOT EXISTS activity_logs (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id     INT UNSIGNED    NOT NULL,
    action      VARCHAR(200)    NOT NULL,
    ip_address  VARCHAR(45)     NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_logs_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX idx_logs_user    (user_id),
    INDEX idx_logs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- 3. Seed admin account
--    password: Admin@123
-- ----------------------------
INSERT INTO users (name, email, password, role) VALUES
('System Admin', 'admin@sleepguard.ai',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',
 'admin')
ON DUPLICATE KEY UPDATE role = 'admin';

-- Update the demo user to have 'user' role explicitly
UPDATE users SET role = 'user' WHERE email = 'demo@sleepguard.ai';

-- ----------------------------
-- 4. Helpful view: prediction summary per user
-- ----------------------------
CREATE OR REPLACE VIEW vw_user_prediction_summary AS
SELECT
    u.id                            AS user_id,
    u.name,
    u.email,
    u.role,
    u.created_at                    AS registered_at,
    COUNT(p.id)                     AS total_predictions,
    SUM(p.prediction_result != 'None') AS disorder_count,
    MAX(p.created_at)               AS last_prediction
FROM users u
LEFT JOIN predictions p ON p.user_id = u.id
GROUP BY u.id;
