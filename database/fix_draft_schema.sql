-- ============================================================
-- Fix: Allow NULL values for draft permohonan
-- Version: 1.0.1
-- Date: 2026-01-22
-- Description: Modifies permohonan table to allow NULL values
--              for fields that might be empty when saving as draft
-- ============================================================

USE `pgb_berkarya`;

-- Allow NULL for ENUM and required fields (for draft functionality)
ALTER TABLE `permohonan`
    MODIFY `peringkat` ENUM('daerah', 'negeri') NULL DEFAULT NULL,
    MODIFY `nama_program` VARCHAR(255) NULL DEFAULT NULL,
    MODIFY `tarikh_mula` DATE NULL DEFAULT NULL,
    MODIFY `tarikh_tamat` DATE NULL DEFAULT NULL,
    MODIFY `kaedah` ENUM('bersemuka', 'dalam_talian', 'hibrid') NULL DEFAULT NULL,
    MODIFY `tempat` VARCHAR(255) NULL DEFAULT NULL,
    MODIFY `kategori_peserta` VARCHAR(100) NULL DEFAULT NULL,
    MODIFY `penganjur_utama` VARCHAR(255) NULL DEFAULT NULL,
    MODIFY `nama_pengetua` VARCHAR(255) NULL DEFAULT NULL,
    MODIFY `telefon_pengetua` VARCHAR(20) NULL DEFAULT NULL,
    MODIFY `email_pengetua` VARCHAR(100) NULL DEFAULT NULL,
    MODIFY `nama_gpk` VARCHAR(255) NULL DEFAULT NULL,
    MODIFY `telefon_gpk` VARCHAR(20) NULL DEFAULT NULL,
    MODIFY `email_gpk` VARCHAR(100) NULL DEFAULT NULL,
    MODIFY `nama_penyelaras` VARCHAR(255) NULL DEFAULT NULL,
    MODIFY `telefon_penyelaras` VARCHAR(20) NULL DEFAULT NULL,
    MODIFY `email_penyelaras` VARCHAR(100) NULL DEFAULT NULL;

-- Update the trigger to only generate no_rujukan when status > 0 (not for drafts)
DROP TRIGGER IF EXISTS `trg_permohonan_no_rujukan`;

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

-- Also add a trigger to generate no_rujukan when draft is submitted
DROP TRIGGER IF EXISTS `trg_permohonan_submit`;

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
