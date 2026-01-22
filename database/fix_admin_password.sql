-- ============================================================
-- Fix Admin Passwords
-- Password: admin123
-- ============================================================

USE `pgb_berkarya`;

-- Update all admin passwords with correct hash
UPDATE `users`
SET `password` = '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm'
WHERE `level` >= 50;

-- Verify
SELECT username, nama, level,
    CASE
        WHEN level = 50 THEN 'PPD'
        WHEN level = 80 THEN 'JPN'
        WHEN level = 100 THEN 'Super Admin'
    END as jenis
FROM users WHERE level >= 50 ORDER BY level, username;
