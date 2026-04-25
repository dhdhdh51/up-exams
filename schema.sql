-- ============================================================
--  UP Exams - Mock Test Platform  |  Database Schema v1.0
--  Compatible: MySQL 5.7+ / MariaDB 10.3+
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+05:30";

CREATE DATABASE IF NOT EXISTS `up_exams`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;
USE `up_exams`;

-- ─── USERS ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `users` (
  `id`              INT UNSIGNED     NOT NULL AUTO_INCREMENT,
  `name`            VARCHAR(120)     NOT NULL,
  `email`           VARCHAR(180)     NOT NULL,
  `password`        VARCHAR(255)         NULL COMMENT 'NULL for OAuth-only accounts',
  `google_id`       VARCHAR(120)         NULL,
  `avatar`          VARCHAR(500)         NULL,
  `phone`           VARCHAR(20)          NULL,
  `role`            ENUM('student','admin') NOT NULL DEFAULT 'student',
  `status`          ENUM('active','suspended','pending') NOT NULL DEFAULT 'pending',
  `email_verified`  TINYINT(1)       NOT NULL DEFAULT 0,
  `premium`         TINYINT(1)       NOT NULL DEFAULT 0,
  `premium_expiry`  DATE                 NULL,
  `lang_pref`       ENUM('en','hi')  NOT NULL DEFAULT 'en',
  `dark_mode`       TINYINT(1)       NOT NULL DEFAULT 0,
  `created_at`      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `last_login`      DATETIME             NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_email`     (`email`),
  UNIQUE KEY `uq_google_id` (`google_id`),
  KEY `idx_role`   (`role`),
  KEY `idx_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── CATEGORIES ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `categories` (
  `id`          TINYINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name`        VARCHAR(80)      NOT NULL,
  `name_hi`     VARCHAR(120)         NULL,
  `slug`        VARCHAR(80)      NOT NULL,
  `description` TEXT                 NULL,
  `icon`        VARCHAR(60)          NULL COMMENT 'Bootstrap/FontAwesome class',
  `color`       VARCHAR(20)          NULL DEFAULT '#4f46e5',
  `sort_order`  TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `status`      TINYINT(1)       NOT NULL DEFAULT 1,
  `created_at`  DATETIME         NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── TOPICS ─────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `topics` (
  `id`          SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` TINYINT UNSIGNED  NOT NULL,
  `name`        VARCHAR(120)      NOT NULL,
  `name_hi`     VARCHAR(160)          NULL,
  `sort_order`  SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_category` (`category_id`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── QUESTIONS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `questions` (
  `id`              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `category_id`     TINYINT UNSIGNED  NOT NULL,
  `topic_id`        SMALLINT UNSIGNED     NULL,
  `question_en`     TEXT              NOT NULL,
  `question_hi`     TEXT                  NULL,
  `explanation_en`  TEXT                  NULL,
  `explanation_hi`  TEXT                  NULL,
  `difficulty`      ENUM('easy','medium','hard') NOT NULL DEFAULT 'medium',
  `tags`            VARCHAR(300)          NULL COMMENT 'comma-separated',
  `hash`            CHAR(64)          NOT NULL COMMENT 'SHA-256 of normalized question_en',
  `image_path`      VARCHAR(500)          NULL,
  `status`          TINYINT(1)        NOT NULL DEFAULT 1,
  `created_by`      INT UNSIGNED          NULL,
  `created_at`      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_hash`       (`hash`),
  KEY `idx_category`         (`category_id`),
  KEY `idx_topic`            (`topic_id`),
  KEY `idx_difficulty`       (`difficulty`),
  KEY `idx_status`           (`status`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT,
  FOREIGN KEY (`topic_id`)    REFERENCES `topics`(`id`)     ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── OPTIONS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `options` (
  `id`            INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id`   INT UNSIGNED NOT NULL,
  `option_en`     TEXT         NOT NULL,
  `option_hi`     TEXT             NULL,
  `is_correct`    TINYINT(1)   NOT NULL DEFAULT 0,
  `sort_order`    TINYINT      NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `idx_question` (`question_id`),
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── TESTS ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `tests` (
  `id`              INT UNSIGNED      NOT NULL AUTO_INCREMENT,
  `category_id`     TINYINT UNSIGNED  NOT NULL,
  `title`           VARCHAR(200)      NOT NULL,
  `title_hi`        VARCHAR(300)          NULL,
  `description`     TEXT                  NULL,
  `total_questions` SMALLINT UNSIGNED NOT NULL DEFAULT 25,
  `duration`        SMALLINT UNSIGNED NOT NULL DEFAULT 60 COMMENT 'minutes',
  `marks_correct`   DECIMAL(4,2)      NOT NULL DEFAULT 1.00,
  `marks_negative`  DECIMAL(4,2)      NOT NULL DEFAULT 0.25,
  `pass_marks`      DECIMAL(6,2)          NULL,
  `is_free`         TINYINT(1)        NOT NULL DEFAULT 1,
  `is_active`       TINYINT(1)        NOT NULL DEFAULT 1,
  `starts_at`       DATETIME              NULL COMMENT 'Schedule start',
  `ends_at`         DATETIME              NULL COMMENT 'Schedule end',
  `instructions`    TEXT                  NULL,
  `sort_order`      INT UNSIGNED      NOT NULL DEFAULT 0,
  `created_by`      INT UNSIGNED          NULL,
  `created_at`      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`      DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_category`   (`category_id`),
  KEY `idx_is_active`  (`is_active`),
  KEY `idx_is_free`    (`is_free`),
  FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── TEST QUESTIONS (join) ──────────────────────────────────
CREATE TABLE IF NOT EXISTS `test_questions` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `test_id`     INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `sort_order`  SMALLINT     NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_test_question` (`test_id`,`question_id`),
  KEY `idx_test`     (`test_id`),
  KEY `idx_question` (`question_id`),
  FOREIGN KEY (`test_id`)     REFERENCES `tests`(`id`)     ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── ATTEMPTS ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `attempts` (
  `id`           INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`      INT UNSIGNED NOT NULL,
  `test_id`      INT UNSIGNED NOT NULL,
  `status`       ENUM('ongoing','completed','abandoned') NOT NULL DEFAULT 'ongoing',
  `started_at`   DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `completed_at` DATETIME         NULL,
  `time_taken`   SMALLINT UNSIGNED NULL COMMENT 'seconds',
  `q_order`      TEXT             NULL COMMENT 'JSON-encoded randomized question ID array',
  PRIMARY KEY (`id`),
  KEY `idx_user`   (`user_id`),
  KEY `idx_test`   (`test_id`),
  KEY `idx_status` (`status`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`test_id`) REFERENCES `tests`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── ATTEMPT ANSWERS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `attempt_answers` (
  `id`              INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `attempt_id`      INT UNSIGNED NOT NULL,
  `question_id`     INT UNSIGNED NOT NULL,
  `selected_option` INT UNSIGNED     NULL COMMENT 'NULL = unattempted',
  `is_correct`      TINYINT(1)       NULL,
  `is_marked`       TINYINT(1)   NOT NULL DEFAULT 0 COMMENT 'Review flag',
  `visited`         TINYINT(1)   NOT NULL DEFAULT 0,
  `time_spent`      SMALLINT UNSIGNED NOT NULL DEFAULT 0 COMMENT 'seconds on this question',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt_question` (`attempt_id`,`question_id`),
  KEY `idx_attempt`  (`attempt_id`),
  KEY `idx_question` (`question_id`),
  FOREIGN KEY (`attempt_id`)      REFERENCES `attempts`(`id`)  ON DELETE CASCADE,
  FOREIGN KEY (`question_id`)     REFERENCES `questions`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`selected_option`) REFERENCES `options`(`id`)   ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── RESULTS ────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `results` (
  `id`            INT UNSIGNED   NOT NULL AUTO_INCREMENT,
  `attempt_id`    INT UNSIGNED   NOT NULL,
  `user_id`       INT UNSIGNED   NOT NULL,
  `test_id`       INT UNSIGNED   NOT NULL,
  `score`         DECIMAL(8,2)   NOT NULL DEFAULT 0,
  `total_marks`   DECIMAL(8,2)   NOT NULL,
  `correct`       SMALLINT       NOT NULL DEFAULT 0,
  `wrong`         SMALLINT       NOT NULL DEFAULT 0,
  `unattempted`   SMALLINT       NOT NULL DEFAULT 0,
  `accuracy`      DECIMAL(5,2)   NOT NULL DEFAULT 0,
  `percentile`    DECIMAL(5,2)       NULL,
  `rank_in_test`  INT UNSIGNED       NULL,
  `created_at`    DATETIME       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_attempt` (`attempt_id`),
  KEY `idx_user`   (`user_id`),
  KEY `idx_test`   (`test_id`),
  KEY `idx_score`  (`score`),
  FOREIGN KEY (`attempt_id`) REFERENCES `attempts`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`user_id`)    REFERENCES `users`(`id`)    ON DELETE CASCADE,
  FOREIGN KEY (`test_id`)    REFERENCES `tests`(`id`)    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── BOOKMARKS ──────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `bookmarks` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_question` (`user_id`,`question_id`),
  KEY `idx_user`     (`user_id`),
  KEY `idx_question` (`question_id`),
  FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)     ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── NOTES ──────────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notes` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`     INT UNSIGNED NOT NULL,
  `question_id` INT UNSIGNED     NULL,
  `title`       VARCHAR(200)     NULL,
  `content`     TEXT         NOT NULL,
  `created_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user`     (`user_id`),
  KEY `idx_question` (`question_id`),
  FOREIGN KEY (`user_id`)     REFERENCES `users`(`id`)     ON DELETE CASCADE,
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── PASSWORD RESETS ────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `password_resets` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `email`      VARCHAR(180) NOT NULL,
  `token`      CHAR(64)     NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `used`       TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_email` (`email`),
  KEY `idx_token` (`token`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── EMAIL VERIFICATIONS ────────────────────────────────────
CREATE TABLE IF NOT EXISTS `email_verifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `token`      CHAR(64)     NOT NULL,
  `expires_at` DATETIME     NOT NULL,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_token`   (`token`),
  KEY `idx_user_id` (`user_id`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── DAILY QUIZ ─────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `daily_quiz` (
  `id`          INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `question_id` INT UNSIGNED NOT NULL,
  `quiz_date`   DATE         NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_date` (`quiz_date`),
  KEY `idx_question` (`question_id`),
  FOREIGN KEY (`question_id`) REFERENCES `questions`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── SETTINGS ───────────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `settings` (
  `id`         SMALLINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `key`        VARCHAR(80)       NOT NULL,
  `value`      TEXT                  NULL,
  `group`      VARCHAR(40)       NOT NULL DEFAULT 'general',
  `updated_at` DATETIME          NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_key` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─── NOTIFICATIONS ──────────────────────────────────────────
CREATE TABLE IF NOT EXISTS `notifications` (
  `id`         INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`    INT UNSIGNED NOT NULL,
  `type`       VARCHAR(40)  NOT NULL,
  `title`      VARCHAR(200) NOT NULL,
  `body`       TEXT             NULL,
  `link`       VARCHAR(500)     NULL,
  `is_read`    TINYINT(1)   NOT NULL DEFAULT 0,
  `created_at` DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_user`    (`user_id`),
  KEY `idx_is_read` (`is_read`),
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ============================================================
--  SEED DATA
-- ============================================================

-- Categories
INSERT INTO `categories` (`id`,`name`,`name_hi`,`slug`,`description`,`icon`,`color`,`sort_order`) VALUES
(1,'UP Home Guard','यूपी होम गार्ड','up-home-guard','Mock tests for UP Home Guard recruitment examination','bi-shield-shaded','#7c3aed',1),
(2,'SSC GD','एसएससी जीडी','ssc-gd','Mock tests for SSC GD Constable recruitment examination','bi-star-fill','#1d4ed8',2);

-- Topics for UP Home Guard
INSERT INTO `topics` (`category_id`,`name`,`name_hi`,`sort_order`) VALUES
(1,'General Hindi','सामान्य हिन्दी',1),
(1,'General Knowledge','सामान्य ज्ञान',2),
(1,'Reasoning','तर्कशक्ति',3),
(1,'Numerical Ability','संख्यात्मक अभिरुचि',4),
(1,'General Science','सामान्य विज्ञान',5),
(1,'Indian History','भारतीय इतिहास',6),
(1,'Geography','भूगोल',7),
(1,'Indian Polity','भारतीय राज्यव्यवस्था',8),
(1,'Current Affairs','समसामयिकी',9),
(1,'UP Specific','उत्तर प्रदेश विशेष',10);

-- Topics for SSC GD
INSERT INTO `topics` (`category_id`,`name`,`name_hi`,`sort_order`) VALUES
(2,'General Intelligence & Reasoning','सामान्य बुद्धि और तर्क',1),
(2,'General Knowledge & Awareness','सामान्य ज्ञान और जागरूकता',2),
(2,'Elementary Mathematics','प्रारंभिक गणित',3),
(2,'English / Hindi','अंग्रेजी / हिन्दी',4),
(2,'Indian History & Culture','भारतीय इतिहास और संस्कृति',5),
(2,'Geography of India','भारत का भूगोल',6),
(2,'Indian Economy','भारतीय अर्थव्यवस्था',7),
(2,'Indian Polity & Constitution','भारतीय राजव्यवस्था और संविधान',8),
(2,'Science & Technology','विज्ञान एवं प्रौद्योगिकी',9),
(2,'Sports','खेल-कूद',10);

-- Default Settings
INSERT INTO `settings` (`key`,`value`,`group`) VALUES
('site_name','UP Exams','general'),
('site_tagline','India''s Best Mock Test Platform','general'),
('maintenance_mode','0','general'),
('allow_registration','1','general'),
('smtp_host','smtp.gmail.com','smtp'),
('smtp_port','587','smtp'),
('smtp_secure','tls','smtp'),
('smtp_user','','smtp'),
('smtp_pass','','smtp'),
('smtp_from','','smtp'),
('smtp_from_name','UP Exams','smtp'),
('google_client_id','','oauth'),
('razorpay_key','','payment'),
('razorpay_secret','','payment'),
('premium_price','299','payment'),
('premium_duration','30','payment');

-- Admin user (password: Admin@1234)
INSERT INTO `users` (`name`,`email`,`password`,`role`,`status`,`email_verified`) VALUES
('Administrator','admin@upexams.in','$2y$12$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','admin','active',1);
