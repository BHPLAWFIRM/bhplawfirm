-- BHP Lawyer Desk: struktur database (MySQL 5.7+ / MariaDB 10.3+).
-- Opsional: tabel juga dibuat otomatis saat aplikasi pertama kali dibuka.
-- Impor lewat phpMyAdmin > pilih database > tab Import.

CREATE TABLE IF NOT EXISTS `bhp_records` (
  `col` VARCHAR(48) NOT NULL,
  `id` VARCHAR(120) NOT NULL,
  `data` LONGTEXT NULL,
  `deleted` TINYINT(1) NOT NULL DEFAULT 0,
  `ver` BIGINT UNSIGNED NOT NULL,
  `seq` BIGINT UNSIGNED NOT NULL,
  `updated_by` VARCHAR(120) NULL,
  `updated_at` DATETIME NOT NULL,
  PRIMARY KEY (`col`, `id`),
  KEY `ver` (`ver`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bhp_counters` (
  `name` VARCHAR(32) NOT NULL PRIMARY KEY,
  `val` BIGINT UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bhp_passwords` (
  `user_id` VARCHAR(120) NOT NULL PRIMARY KEY,
  `hash` VARCHAR(255) NOT NULL,
  `updated_at` DATETIME NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `bhp_login_attempts` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
  `ip` VARCHAR(64) NOT NULL,
  `at` INT UNSIGNED NOT NULL,
  KEY `ip_at` (`ip`, `at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
