-- ============================================================
-- Admin Users: PPD dan JPN Johor
-- Password default: admin123
-- ============================================================

USE `pgb_berkarya`;

-- ============================================================
-- PPD Admin Users (Level 50)
-- Setiap PPD ada admin sendiri
-- Password hash for 'admin123': $2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm
-- ============================================================

INSERT INTO `users` (`username`, `password`, `nama`, `email`, `telefon`, `level`, `ppd`, `status`) VALUES
('ppd_batupahat', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Batu Pahat', 'ppd.batupahat@moe.gov.my', '074321000', 50, 'PPD BATU PAHAT', 1),
('ppd_johorbahru', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Johor Bahru', 'ppd.johorbahru@moe.gov.my', '072231000', 50, 'PPD JOHOR BAHRU', 1),
('ppd_kluang', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Kluang', 'ppd.kluang@moe.gov.my', '077721000', 50, 'PPD KLUANG', 1),
('ppd_kotatiggi', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Kota Tinggi', 'ppd.kotatiggi@moe.gov.my', '078831000', 50, 'PPD KOTA TINGGI', 1),
('ppd_kulai', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Kulai', 'ppd.kulai@moe.gov.my', '076621000', 50, 'PPD KULAI', 1),
('ppd_mersing', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Mersing', 'ppd.mersing@moe.gov.my', '097991000', 50, 'PPD MERSING', 1),
('ppd_muar', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Muar', 'ppd.muar@moe.gov.my', '069521000', 50, 'PPD MUAR', 1),
('ppd_pasirgudang', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Pasir Gudang', 'ppd.pasirgudang@moe.gov.my', '072511000', 50, 'PPD PASIR GUDANG', 1),
('ppd_pontian', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Pontian', 'ppd.pontian@moe.gov.my', '076861000', 50, 'PPD PONTIAN', 1),
('ppd_segamat', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Segamat', 'ppd.segamat@moe.gov.my', '079431000', 50, 'PPD SEGAMAT', 1),
('ppd_tangkak', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin PPD Tangkak', 'ppd.tangkak@moe.gov.my', '069781000', 50, 'PPD TANGKAK', 1)
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    nama = VALUES(nama),
    ppd = VALUES(ppd);

-- ============================================================
-- JPN Admin Users (Level 80)
-- ============================================================

INSERT INTO `users` (`username`, `password`, `nama`, `email`, `telefon`, `level`, `ppd`, `status`) VALUES
('jpn_admin', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Admin JPN Johor', 'jpn.admin@moe.gov.my', '072761000', 80, NULL, 1),
('jpn_pengarah', '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm', 'Pengarah JPN Johor', 'pengarah.jpn@moe.gov.my', '072761001', 80, NULL, 1)
ON DUPLICATE KEY UPDATE
    password = VALUES(password),
    nama = VALUES(nama);

-- ============================================================
-- Super Admin (Level 100) - Already exists from schema
-- ============================================================

UPDATE `users` SET password = '$2y$10$gFTtVeSiq8tm2g5TKciJnO14nQErRrSqWwXQrYXdY9o1LZ465FVjm' WHERE username = 'admin' AND level = 100;

-- ============================================================
-- Verify inserted users
-- ============================================================
SELECT username, nama, level,
    CASE
        WHEN level = 50 THEN 'PPD'
        WHEN level = 80 THEN 'JPN'
        WHEN level = 100 THEN 'Super Admin'
    END as jenis,
    ppd
FROM users WHERE level >= 50 ORDER BY level, username;
