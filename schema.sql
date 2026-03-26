-- ============================================================
-- ÉGLISE CITÉ DE REFUGE — Database Schema
-- MySQL 8.0+
-- ============================================================

SET FOREIGN_KEY_CHECKS = 0;
SET NAMES utf8mb4;

-- ============================================================
-- DATABASE
-- ============================================================
CREATE DATABASE IF NOT EXISTS eglise_cite_refuge
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE eglise_cite_refuge;

-- ============================================================
-- TABLE: users
-- ============================================================
CREATE TABLE IF NOT EXISTS users (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  username    VARCHAR(80)  NOT NULL UNIQUE,
  email       VARCHAR(180) NOT NULL UNIQUE,
  password    VARCHAR(255) NOT NULL,             -- bcrypt hash
  role        ENUM('admin','member') NOT NULL DEFAULT 'member',
  is_active   TINYINT(1) NOT NULL DEFAULT 1,
  avatar      VARCHAR(255) DEFAULT NULL,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  last_login  DATETIME DEFAULT NULL,
  INDEX idx_username  (username),
  INDEX idx_role      (role),
  INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: departments (Organigramme)
-- ============================================================
CREATE TABLE IF NOT EXISTS departments (
  id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  name        VARCHAR(150) NOT NULL,
  description TEXT DEFAULT NULL,
  parent_id   INT UNSIGNED DEFAULT NULL,
  sort_order  SMALLINT NOT NULL DEFAULT 0,
  created_at  DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_parent_id (parent_id),
  FOREIGN KEY (parent_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: staff_members
-- ============================================================
CREATE TABLE IF NOT EXISTS staff_members (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  department_id INT UNSIGNED DEFAULT NULL,
  full_name     VARCHAR(200) NOT NULL,
  role_title    VARCHAR(150) NOT NULL,
  photo         VARCHAR(255) DEFAULT NULL,
  bio           TEXT DEFAULT NULL,
  sort_order    SMALLINT NOT NULL DEFAULT 0,
  is_active     TINYINT(1) NOT NULL DEFAULT 1,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_department_id (department_id),
  FOREIGN KEY (department_id) REFERENCES departments(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: sermons
-- ============================================================
CREATE TABLE IF NOT EXISTS sermons (
  id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title         VARCHAR(255) NOT NULL,
  speaker       VARCHAR(200) NOT NULL,
  description   TEXT DEFAULT NULL,
  audio_file    VARCHAR(255) DEFAULT NULL,
  type          ENUM('sermon','podcast') NOT NULL DEFAULT 'sermon',
  preached_date DATE NOT NULL,
  duration_sec  INT UNSIGNED DEFAULT NULL,       -- audio duration in seconds
  cover_image   VARCHAR(255) DEFAULT NULL,
  is_published  TINYINT(1) NOT NULL DEFAULT 1,
  created_by    INT UNSIGNED DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_type         (type),
  INDEX idx_preached_date(preached_date),
  INDEX idx_is_published (is_published),
  FULLTEXT idx_search    (title, speaker, description),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: live_stream
-- ============================================================
CREATE TABLE IF NOT EXISTS live_stream (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  platform     VARCHAR(100) NOT NULL DEFAULT 'YouTube',
  stream_url   VARCHAR(500) NOT NULL,
  is_live      TINYINT(1) NOT NULL DEFAULT 0,
  scheduled_at DATETIME DEFAULT NULL,
  title        VARCHAR(255) DEFAULT NULL,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: announcements
-- ============================================================
CREATE TABLE IF NOT EXISTS announcements (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  title        VARCHAR(255) NOT NULL,
  content      TEXT NOT NULL,
  category     VARCHAR(100) DEFAULT NULL,
  event_date   DATETIME DEFAULT NULL,
  image        VARCHAR(255) DEFAULT NULL,
  is_published TINYINT(1) NOT NULL DEFAULT 1,
  is_pinned    TINYINT(1) NOT NULL DEFAULT 0,
  created_by   INT UNSIGNED DEFAULT NULL,
  created_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX idx_is_published (is_published),
  INDEX idx_event_date   (event_date),
  FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: testimonies
-- ============================================================
CREATE TABLE IF NOT EXISTS testimonies (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  author_name  VARCHAR(200) DEFAULT 'Anonyme',
  type         ENUM('audio','written') NOT NULL DEFAULT 'written',
  content      TEXT DEFAULT NULL,               -- written content
  audio_file   VARCHAR(255) DEFAULT NULL,       -- audio file path
  duration_sec INT UNSIGNED DEFAULT NULL,
  is_approved  TINYINT(1) NOT NULL DEFAULT 0,
  submitted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  approved_at  DATETIME DEFAULT NULL,
  INDEX idx_type        (type),
  INDEX idx_is_approved (is_approved)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: donations  (ANONYMOUS — no donor identity stored)
-- ============================================================
CREATE TABLE IF NOT EXISTS donations (
  id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  amount         DECIMAL(12,2) NOT NULL,
  currency       CHAR(3) NOT NULL DEFAULT 'XAF',
  payment_method ENUM('UBA','orange_money','mtn_momo') NOT NULL,
  transaction_ref VARCHAR(100) DEFAULT NULL,    -- operator reference only
  donated_at     DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_donated_at     (donated_at),
  INDEX idx_payment_method (payment_method)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: settings (Key-Value admin configuration)
-- ============================================================
CREATE TABLE IF NOT EXISTS settings (
  `key`        VARCHAR(100) NOT NULL PRIMARY KEY,
  `value`      TEXT DEFAULT NULL,
  `label`      VARCHAR(200) DEFAULT NULL,
  updated_at   DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: login_attempts (rate limiting)
-- ============================================================
CREATE TABLE IF NOT EXISTS login_attempts (
  id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  ip_address   VARCHAR(45) NOT NULL,
  username     VARCHAR(80) DEFAULT NULL,
  attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_ip_address   (ip_address),
  INDEX idx_attempted_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- TABLE: sessions
-- ============================================================
CREATE TABLE IF NOT EXISTS user_sessions (
  session_token VARCHAR(128) NOT NULL PRIMARY KEY,
  user_id       INT UNSIGNED NOT NULL,
  ip_address    VARCHAR(45) NOT NULL,
  user_agent    TEXT DEFAULT NULL,
  created_at    DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  expires_at    DATETIME NOT NULL,
  INDEX idx_user_id    (user_id),
  INDEX idx_expires_at (expires_at),
  FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- DEFAULT DATA
-- ============================================================

-- Admin user: username=.admin1234 / password=.admin1234
INSERT INTO users (username, email, password, role) VALUES
('.admin1234', 'admin@eglisecitederefuge.org',
 '$2y$12$LwQgz2XrHoNHmzFZ2ld.MO1r8YM2k7MRFuTMl.tHzFB0rnmL4AOWK', -- .admin1234
 'admin');

-- Test user: username=.test0000 / password=.test0000
INSERT INTO users (username, email, password, role) VALUES
('.test0000', 'test@eglisecitederefuge.org',
 '$2y$12$3JMWgJQ8FWjjJcRFxkFsyOiGHDDkpPqE/Wc4qABuHqlP8HdJXbLBq', -- .test0000
 'member');

-- Default settings
INSERT INTO settings (`key`, `value`, `label`) VALUES
('church_name',        'Église Cité de Refuge',              'Nom de l\'église'),
('church_tagline',     'Un refuge pour toutes les nations',  'Sous-titre'),
('church_address',     'Yaoundé, Cameroun',                  'Adresse'),
('church_phone',       '+237 000 000 000',                   'Téléphone'),
('church_email',       'contact@eglisecitederefuge.org',      'Email'),
('uba_number',         '',                                   'Numéro UBA'),
('orange_money_number','',                                   'Numéro Orange Money'),
('mtn_momo_number',    '',                                   'Numéro MTN MoMo'),
('live_stream_url',    '',                                   'Lien Live Stream'),
('live_stream_active', '0',                                  'Stream actif (0/1)'),
('facebook_url',       '',                                   'Page Facebook'),
('youtube_url',        '',                                   'Chaîne YouTube');

-- Default departments
INSERT INTO departments (name, description, sort_order) VALUES
('Direction Pastorale', 'Pasteur et équipe de direction', 1),
('Louange & Adoration', 'Équipe de louange et de chorale', 2),
('Intercession',        'Équipe d\'intercession et de prière', 3),
('Évangélisation',      'Équipe d\'évangélisation', 4),
('Jeunesse',            'Ministère de la jeunesse', 5),
('Administration',      'Secrétariat et administration', 6);

SET FOREIGN_KEY_CHECKS = 1;
