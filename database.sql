-- ============================================================
-- Stress & Sleep Disorder Prediction System - Database Schema
-- ============================================================

CREATE DATABASE IF NOT EXISTS sleep_disorder_db
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sleep_disorder_db;

-- ----------------------------
-- Table: users
-- ----------------------------
CREATE TABLE IF NOT EXISTS users (
    id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name        VARCHAR(100)    NOT NULL,
    email       VARCHAR(150)    NOT NULL UNIQUE,
    password    VARCHAR(255)    NOT NULL,
    created_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at  DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Table: predictions
-- ----------------------------
CREATE TABLE IF NOT EXISTS predictions (
    id                  INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id             INT UNSIGNED    NOT NULL,
    gender              ENUM('Male','Female') NOT NULL,
    age                 TINYINT UNSIGNED NOT NULL,
    occupation          VARCHAR(100)    NOT NULL,
    sleep_duration      DECIMAL(4,1)    NOT NULL COMMENT 'Hours per night',
    quality_sleep       TINYINT UNSIGNED NOT NULL COMMENT '1–10 scale',
    physical_activity   TINYINT UNSIGNED NOT NULL COMMENT '1–100 scale',
    stress_level        TINYINT UNSIGNED NOT NULL COMMENT '1–10 scale',
    bmi_category        ENUM('Normal','Overweight','Obese') NOT NULL,
    blood_pressure      VARCHAR(10)     NOT NULL COMMENT 'e.g. 126/83',
    heart_rate          TINYINT UNSIGNED NOT NULL,
    daily_steps         MEDIUMINT UNSIGNED NOT NULL,
    prediction_result   VARCHAR(50)     NOT NULL COMMENT 'None | Sleep Apnea | Insomnia',
    confidence          DECIMAL(5,2)    NULL COMMENT 'Model confidence %',
    created_at          DATETIME        NOT NULL DEFAULT CURRENT_TIMESTAMP,

    CONSTRAINT fk_predictions_user
        FOREIGN KEY (user_id) REFERENCES users(id)
        ON DELETE CASCADE ON UPDATE CASCADE,

    INDEX idx_user_id   (user_id),
    INDEX idx_created   (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- ----------------------------
-- Demo user (password: Admin@123)
-- ----------------------------
INSERT INTO users (name, email, password) VALUES
('Demo User', 'demo@sleepguard.ai',
 '$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');
