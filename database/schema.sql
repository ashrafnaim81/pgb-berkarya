-- ============================================================
-- Database Schema: Sistem Permohonan Program PGB Berkarya
-- Version: 1.0.0
-- Compatible: MySQL 5.7+ / MariaDB 10.2+
-- ============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- Create database if not exists
CREATE DATABASE IF NOT EXISTS `pgb_berkarya`
    DEFAULT CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE `pgb_berkarya`;

-- ============================================================
-- Table: sekolah
-- Data sekolah dari CSV
-- ============================================================
DROP TABLE IF EXISTS `sekolah`;
CREATE TABLE `sekolah` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kod_sekolah` VARCHAR(20) NOT NULL,
    `nama_sekolah` VARCHAR(255) NOT NULL,
    `negeri` VARCHAR(50) DEFAULT 'JOHOR',
    `ppd` VARCHAR(100) NOT NULL,
    `parlimen` VARCHAR(100) DEFAULT NULL,
    `dun` VARCHAR(100) DEFAULT NULL,
    `peringkat` VARCHAR(50) DEFAULT NULL COMMENT 'Rendah/Menengah',
    `jenis` VARCHAR(50) DEFAULT NULL COMMENT 'SK/SM/SJKC/SJKT',
    `alamat` TEXT DEFAULT NULL,
    `poskod` VARCHAR(10) DEFAULT NULL,
    `bandar` VARCHAR(100) DEFAULT NULL,
    `telefon` VARCHAR(50) DEFAULT NULL,
    `fax` VARCHAR(50) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `lokasi` VARCHAR(50) DEFAULT NULL COMMENT 'Bandar/Luar Bandar',
    `gred` VARCHAR(20) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_kod_sekolah` (`kod_sekolah`),
    KEY `idx_ppd` (`ppd`),
    KEY `idx_negeri` (`negeri`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: users
-- Pengguna sistem (Sekolah, PPD, JPN)
-- ============================================================
DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kod_sekolah` VARCHAR(20) DEFAULT NULL COMMENT 'Kod sekolah untuk user sekolah',
    `username` VARCHAR(50) DEFAULT NULL COMMENT 'Username untuk PPD/JPN',
    `password` VARCHAR(255) NOT NULL,
    `nama` VARCHAR(255) DEFAULT NULL,
    `email` VARCHAR(100) DEFAULT NULL,
    `telefon` VARCHAR(20) DEFAULT NULL,
    `level` TINYINT UNSIGNED NOT NULL DEFAULT 10 COMMENT '10=Sekolah, 50=PPD, 80=JPN, 100=Admin',
    `ppd` VARCHAR(100) DEFAULT NULL COMMENT 'PPD untuk user PPD',
    `status` TINYINT(1) NOT NULL DEFAULT 1 COMMENT '1=Aktif, 0=Tidak Aktif',
    `last_login` TIMESTAMP NULL DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_kod_sekolah` (`kod_sekolah`),
    UNIQUE KEY `uk_username` (`username`),
    KEY `idx_level` (`level`),
    KEY `idx_ppd` (`ppd`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: permohonan
-- Permohonan program PGB Berkarya
-- Note: Fields allow NULL to support draft functionality (status=0)
-- ============================================================
DROP TABLE IF EXISTS `permohonan`;
CREATE TABLE `permohonan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `kod_sekolah` VARCHAR(20) NOT NULL,
    `no_rujukan` VARCHAR(50) DEFAULT NULL COMMENT 'Auto-generated reference number',

    -- Maklumat Program (NULL allowed for drafts)
    `peringkat` ENUM('daerah', 'negeri') NULL DEFAULT NULL COMMENT 'Peringkat Daerah/Negeri',
    `nama_program` VARCHAR(255) NULL DEFAULT NULL,
    `tarikh_mula` DATE NULL DEFAULT NULL,
    `tarikh_tamat` DATE NULL DEFAULT NULL,
    `kaedah` ENUM('bersemuka', 'dalam_talian', 'hibrid') NULL DEFAULT NULL,
    `tempat` VARCHAR(255) NULL DEFAULT NULL,
    `kategori_peserta` VARCHAR(100) NULL DEFAULT NULL COMMENT 'JSON array: sk,sm,sjkc,sjkt',
    `penganjur_utama` VARCHAR(255) NULL DEFAULT NULL,
    `penganjur_bersama` VARCHAR(255) DEFAULT NULL,

    -- Maklumat Pemohon - Pengetua/Guru Besar (NULL allowed for drafts)
    `nama_pengetua` VARCHAR(255) NULL DEFAULT NULL,
    `telefon_pengetua` VARCHAR(20) NULL DEFAULT NULL,
    `email_pengetua` VARCHAR(100) NULL DEFAULT NULL,

    -- Maklumat Pemohon - GPK Kokurikulum (NULL allowed for drafts)
    `nama_gpk` VARCHAR(255) NULL DEFAULT NULL,
    `telefon_gpk` VARCHAR(20) NULL DEFAULT NULL,
    `email_gpk` VARCHAR(100) NULL DEFAULT NULL,

    -- Maklumat Pemohon - Guru Penyelaras (NULL allowed for drafts)
    `nama_penyelaras` VARCHAR(255) NULL DEFAULT NULL,
    `telefon_penyelaras` VARCHAR(20) NULL DEFAULT NULL,
    `email_penyelaras` VARCHAR(100) NULL DEFAULT NULL,

    -- Dokumen Upload
    `fail_kertas_kerja` VARCHAR(255) DEFAULT NULL,
    `fail_template_sijil` VARCHAR(255) DEFAULT NULL,
    `fail_poster` VARCHAR(255) DEFAULT NULL,

    -- Status dan Kelulusan
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=Draf, 1=Dihantar, 2=Semakan PPD, 3=Lulus PPD, 4=Tolak PPD, 5=Semakan JPN, 6=Lulus JPN, 7=Tolak JPN, 8=Surat Keluar, 9=Selesai',
    `tarikh_hantar` TIMESTAMP NULL DEFAULT NULL,

    -- Verifikasi PPD
    `ppd_verifikasi_oleh` INT UNSIGNED DEFAULT NULL,
    `ppd_verifikasi_tarikh` TIMESTAMP NULL DEFAULT NULL,
    `ppd_komen` TEXT DEFAULT NULL,
    `ppd_fail_surat` VARCHAR(255) DEFAULT NULL,

    -- Verifikasi JPN
    `jpn_verifikasi_oleh` INT UNSIGNED DEFAULT NULL,
    `jpn_verifikasi_tarikh` TIMESTAMP NULL DEFAULT NULL,
    `jpn_komen` TEXT DEFAULT NULL,
    `jpn_fail_surat` VARCHAR(255) DEFAULT NULL,

    -- Timestamps
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,

    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_no_rujukan` (`no_rujukan`),
    KEY `idx_kod_sekolah` (`kod_sekolah`),
    KEY `idx_status` (`status`),
    KEY `idx_peringkat` (`peringkat`),
    KEY `idx_tarikh_hantar` (`tarikh_hantar`),
    CONSTRAINT `fk_permohonan_sekolah` FOREIGN KEY (`kod_sekolah`) REFERENCES `sekolah` (`kod_sekolah`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: laporan
-- Laporan selepas program selesai
-- ============================================================
DROP TABLE IF EXISTS `laporan`;
CREATE TABLE `laporan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `permohonan_id` INT UNSIGNED NOT NULL,
    `kod_sekolah` VARCHAR(20) NOT NULL,
    `fail_laporan` VARCHAR(255) NOT NULL,
    `catatan` TEXT DEFAULT NULL,
    `status` TINYINT UNSIGNED NOT NULL DEFAULT 0 COMMENT '0=Dihantar, 1=Diterima PPD, 2=Diterima JPN',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_permohonan` (`permohonan_id`),
    KEY `idx_kod_sekolah` (`kod_sekolah`),
    CONSTRAINT `fk_laporan_permohonan` FOREIGN KEY (`permohonan_id`) REFERENCES `permohonan` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_laporan_sekolah` FOREIGN KEY (`kod_sekolah`) REFERENCES `sekolah` (`kod_sekolah`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Table: log_aktiviti
-- Log aktiviti sistem
-- ============================================================
DROP TABLE IF EXISTS `log_aktiviti`;
CREATE TABLE `log_aktiviti` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED DEFAULT NULL,
    `aktiviti` VARCHAR(255) NOT NULL,
    `jadual` VARCHAR(50) DEFAULT NULL,
    `jadual_id` INT UNSIGNED DEFAULT NULL,
    `data_lama` JSON DEFAULT NULL,
    `data_baru` JSON DEFAULT NULL,
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `user_agent` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_user` (`user_id`),
    KEY `idx_jadual` (`jadual`, `jadual_id`),
    KEY `idx_created` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================
-- Trigger: Auto-generate no_rujukan (only for submitted, not drafts)
-- ============================================================
DELIMITER //
CREATE TRIGGER `trg_permohonan_no_rujukan` BEFORE INSERT ON `permohonan`
FOR EACH ROW
BEGIN
    DECLARE new_no INT;
    DECLARE year_now VARCHAR(4);

    -- Only generate no_rujukan if status > 0 (submitted, not draft)
    IF NEW.status > 0 THEN
        SET year_now = YEAR(CURDATE());

        SELECT COALESCE(MAX(CAST(SUBSTRING(no_rujukan, -4) AS UNSIGNED)), 0) + 1 INTO new_no
        FROM permohonan
        WHERE no_rujukan LIKE CONCAT('PGB/', year_now, '/%');

        SET NEW.no_rujukan = CONCAT('PGB/', year_now, '/', LPAD(new_no, 4, '0'));
    ELSE
        SET NEW.no_rujukan = NULL;
    END IF;
END//
DELIMITER ;

-- ============================================================
-- Trigger: Generate no_rujukan when draft is submitted
-- ============================================================
DELIMITER //
CREATE TRIGGER `trg_permohonan_submit` BEFORE UPDATE ON `permohonan`
FOR EACH ROW
BEGIN
    DECLARE new_no INT;
    DECLARE year_now VARCHAR(4);

    -- Generate no_rujukan when status changes from 0 (draft) to 1+ (submitted)
    IF OLD.status = 0 AND NEW.status > 0 AND NEW.no_rujukan IS NULL THEN
        SET year_now = YEAR(CURDATE());

        SELECT COALESCE(MAX(CAST(SUBSTRING(no_rujukan, -4) AS UNSIGNED)), 0) + 1 INTO new_no
        FROM permohonan
        WHERE no_rujukan LIKE CONCAT('PGB/', year_now, '/%');

        SET NEW.no_rujukan = CONCAT('PGB/', year_now, '/', LPAD(new_no, 4, '0'));
    END IF;
END//
DELIMITER ;

-- ============================================================
-- Insert Default Admin User
-- ============================================================
INSERT INTO `users` (`username`, `password`, `nama`, `email`, `level`, `status`) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@jpnjohor.gov.my', 100, 1);
-- Default password: password

SET FOREIGN_KEY_CHECKS = 1;
