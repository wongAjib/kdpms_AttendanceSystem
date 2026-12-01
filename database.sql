-- ============================================================
-- KDPMS Attendance System — Database Schema
-- MySQL / MariaDB
-- Encoding: UTF-8
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ─────────────────────────────────────────
-- Hapus tabel jika sudah ada (urut dari FK)
-- ─────────────────────────────────────────
DROP TABLE IF EXISTS `audit_logs`;
DROP TABLE IF EXISTS `leave_requests`;
DROP TABLE IF EXISTS `attendances`;
DROP TABLE IF EXISTS `holidays`;
DROP TABLE IF EXISTS `users`;

-- ─────────────────────────────────────────
-- Tabel: users
-- ─────────────────────────────────────────
CREATE TABLE `users` (
  `id`          INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `employee_id` VARCHAR(20)     NOT NULL COMMENT 'NIP / Kode Karyawan',
  `name`        VARCHAR(100)    NOT NULL,
  `email`       VARCHAR(150)    NOT NULL,
  `password`    VARCHAR(255)    NOT NULL COMMENT 'bcrypt hash',
  `role`        ENUM('karyawan','manager','ketua','hr','admin') NOT NULL DEFAULT 'karyawan',
  `department`  VARCHAR(100)    DEFAULT NULL,
  `position`    VARCHAR(100)    DEFAULT NULL,
  `employment_status` ENUM('tetap','kontrak','magang') NOT NULL DEFAULT 'tetap',
  `phone`       VARCHAR(20)     DEFAULT NULL,
  `is_active`   TINYINT(1)      NOT NULL DEFAULT 1,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_employee_id` (`employee_id`),
  UNIQUE KEY `uq_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────
-- Tabel: attendances
-- ─────────────────────────────────────────
CREATE TABLE `attendances` (
  `id`               INT UNSIGNED    NOT NULL AUTO_INCREMENT,
  `user_id`          INT UNSIGNED    NOT NULL,
  `date`             DATE            NOT NULL,
  -- Check-in
  `check_in_time`    TIME            DEFAULT NULL,
  `check_in_lat`     DECIMAL(10,8)   DEFAULT NULL COMMENT 'GPS latitude saat check-in',
  `check_in_lng`     DECIMAL(11,8)   DEFAULT NULL COMMENT 'GPS longitude saat check-in',
  `check_in_photo`   VARCHAR(255)    DEFAULT NULL COMMENT 'Nama file foto check-in',
  -- Check-out
  `check_out_time`   TIME            DEFAULT NULL,
  `check_out_lat`    DECIMAL(10,8)   DEFAULT NULL,
  `check_out_lng`    DECIMAL(11,8)   DEFAULT NULL,
  `check_out_photo`  VARCHAR(255)    DEFAULT NULL,
  -- Status (dihitung otomatis)
  `status`           ENUM('hadir','terlambat','pulang_awal','terlambat_pulang_awal','alpha') NOT NULL DEFAULT 'alpha',
  -- Koreksi admin
  `is_corrected`     TINYINT(1)      NOT NULL DEFAULT 0,
  `corrected_by`     INT UNSIGNED    DEFAULT NULL,
  `corrected_at`     TIMESTAMP       NULL DEFAULT NULL,
  `correction_note`  TEXT            DEFAULT NULL,
  `created_at`       TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_user_date` (`user_id`, `date`),
  KEY `idx_date` (`date`),
  KEY `idx_status` (`status`),
  CONSTRAINT `fk_att_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `fk_att_corrected` FOREIGN KEY (`corrected_by`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────
-- Tabel: leave_requests (Pengajuan Keterangan)
-- ─────────────────────────────────────────
CREATE TABLE `leave_requests` (
  `id`            INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `user_id`       INT UNSIGNED  NOT NULL,
  `date`          DATE          NOT NULL COMMENT 'Tanggal yang bersangkutan',
  `type`          ENUM('terlambat','pulang_awal') NOT NULL,
  `reason`        TEXT          NOT NULL,
  `submitted_at`  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_lr_user` (`user_id`),
  KEY `idx_lr_date` (`date`),
  CONSTRAINT `fk_lr_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────
-- Tabel: cuti_requests (Pengajuan Cuti Karyawan Tetap)
-- ─────────────────────────────────────────
CREATE TABLE `cuti_requests` (
  `id`                 INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id`            INT UNSIGNED NOT NULL,
  `start_date`         DATE NOT NULL,
  `end_date`           DATE NOT NULL,
  `days_count`         INT UNSIGNED NOT NULL DEFAULT 1,
  `reason`             TEXT NOT NULL,
  `status`             ENUM('menunggu_manager','menunggu_ketua','disetujui','ditolak_manager','ditolak_ketua') NOT NULL DEFAULT 'menunggu_manager',
  `manager_id`         INT UNSIGNED DEFAULT NULL,
  `manager_note`       TEXT DEFAULT NULL,
  `manager_action_at`  TIMESTAMP NULL DEFAULT NULL,
  `ketua_id`           INT UNSIGNED DEFAULT NULL,
  `ketua_note`         TEXT DEFAULT NULL,
  `ketua_action_at`    TIMESTAMP NULL DEFAULT NULL,
  `created_at`         TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_cuti_user` (`user_id`),
  KEY `idx_cuti_status` (`status`),
  KEY `idx_cuti_dates` (`start_date`, `end_date`),
  CONSTRAINT `fk_cuti_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_cuti_manager` FOREIGN KEY (`manager_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fk_cuti_ketua` FOREIGN KEY (`ketua_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────
-- Tabel: holidays (Hari Libur Nasional)
-- ─────────────────────────────────────────
CREATE TABLE `holidays` (
  `id`    INT UNSIGNED  NOT NULL AUTO_INCREMENT,
  `date`  DATE          NOT NULL,
  `name`  VARCHAR(150)  NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_holiday_date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ─────────────────────────────────────────
-- Tabel: audit_logs (Log Koreksi Admin)
-- ─────────────────────────────────────────
CREATE TABLE `audit_logs` (
  `id`          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_id`    INT UNSIGNED    NOT NULL,
  `action`      VARCHAR(100)    NOT NULL,
  `target_id`   INT UNSIGNED    DEFAULT NULL,
  `old_value`   JSON            DEFAULT NULL,
  `new_value`   JSON            DEFAULT NULL,
  `reason`      TEXT            DEFAULT NULL,
  `created_at`  TIMESTAMP       NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_audit_admin` (`admin_id`),
  CONSTRAINT `fk_audit_admin` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;

-- ─────────────────────────────────────────
-- Data Awal (Seed Data)
-- ─────────────────────────────────────────

-- Seed users:
INSERT INTO `users` (`employee_id`, `name`, `email`, `password`, `role`, `department`, `position`, `employment_status`) VALUES
('ADM001', 'Administrator', 'admin@kdpms.com', '$2y$10$eImvV7d2x/7wQcglD6mP1O1sQo1wY7f65Z84vP4k6vj4M640Q1sQo', 'admin', 'IT', 'System Administrator', 'tetap'),
('HR001', 'Staff HR', 'hr@kdpms.com', '$2y$10$eImvV7d2x/7wQcglD6mP1O1sQo1wY7f65Z84vP4k6vj4M640Q1sQo', 'hr', 'Human Resources', 'HR Officer', 'tetap'),
('MGR001', 'Manager Operasional', 'manager@kdpms.com', '$2y$10$eImvV7d2x/7wQcglD6mP1O1sQo1wY7f65Z84vP4k6vj4M640Q1sQo', 'manager', 'Operasional', 'Manager', 'tetap'),
('KTU001', 'Ketua KDPMS', 'ketua@kdpms.com', '$2y$10$eImvV7d2x/7wQcglD6mP1O1sQo1wY7f65Z84vP4k6vj4M640Q1sQo', 'ketua', 'Direksi', 'Ketua', 'tetap'),
('EMP001', 'Budi Santoso', 'budi@kdpms.com', '$2y$10$eImvV7d2x/7wQcglD6mP1O1sQo1wY7f65Z84vP4k6vj4M640Q1sQo', 'karyawan', 'Teknik', 'Engineer', 'tetap');

-- Catatan: password hash di atas adalah bcrypt untuk string "password"
-- GANTI password semua akun setelah instalasi!

-- Hari libur nasional 2026 (contoh)
INSERT INTO `holidays` (`date`, `name`) VALUES
('2026-01-01', 'Tahun Baru Masehi'),
('2026-01-27', 'Isra Mi\'raj'),
('2026-02-09', 'Tahun Baru Imlek'),
('2026-03-28', 'Hari Raya Nyepi'),
('2026-04-03', 'Wafat Isa Almasih'),
('2026-04-20', 'Hari Raya Idul Fitri'),
('2026-04-21', 'Hari Raya Idul Fitri (Hari Kedua)'),
('2026-05-01', 'Hari Buruh Internasional'),
('2026-05-14', 'Kenaikan Isa Almasih'),
('2026-05-24', 'Hari Raya Waisak'),
('2026-06-01', 'Hari Lahir Pancasila'),
('2026-06-27', 'Hari Raya Idul Adha'),
('2026-07-17', 'Tahun Baru Islam 1448 H'),
('2026-08-17', 'Hari Kemerdekaan Republik Indonesia'),
('2026-09-25', 'Maulid Nabi Muhammad SAW'),
('2026-12-25', 'Hari Raya Natal');
