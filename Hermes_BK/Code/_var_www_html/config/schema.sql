-- 通用可擴充功能的後台系統 — 資料庫結構
-- Charset: utf8mb4

CREATE DATABASE IF NOT EXISTS `webapp_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `webapp_db`;

-- 使用者資料表
CREATE TABLE IF NOT EXISTS `users` (
    `id`          INT           NOT NULL AUTO_INCREMENT,
    `username`    VARCHAR(50)   NOT NULL,
    `password`    VARCHAR(255)  NOT NULL,
    `role`        VARCHAR(20)   NOT NULL DEFAULT 'user',
    `status`      TINYINT       NOT NULL DEFAULT 1 COMMENT '1=active, 0=disabled',
    `created_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  DATETIME      NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Token 黑名單（登出後使 token 失效）
CREATE TABLE IF NOT EXISTS `token_blacklist` (
    `jti`         VARCHAR(64)   NOT NULL,
    `expired_at`  DATETIME      NOT NULL,
    PRIMARY KEY (`jti`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 插入預設 admin 帳號（密碼：admin123）
-- 使用 PHP password_hash('admin123', PASSWORD_DEFAULT) 產生的 hash
INSERT INTO `users` (`username`, `password`, `role`, `status`)
VALUES ('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', 1)
ON DUPLICATE KEY UPDATE `username` = `username`;
