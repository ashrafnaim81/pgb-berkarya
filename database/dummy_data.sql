-- ============================================================
-- Dummy Data untuk Testing
-- 5 Sekolah dengan pelbagai status permohonan
-- ============================================================

USE `pgb_berkarya`;

-- ============================================================
-- 1. SK SERI UTAMA (JBA0004) - Batu Pahat
-- Permohonan: 3 (Selesai, Semakan JPN, Dihantar)
-- ============================================================

INSERT INTO `permohonan` (
    `kod_sekolah`, `peringkat`, `nama_program`, `tarikh_mula`, `tarikh_tamat`,
    `kaedah`, `tempat`, `kategori_peserta`, `penganjur_utama`, `penganjur_bersama`,
    `nama_pengetua`, `telefon_pengetua`, `email_pengetua`,
    `nama_gpk`, `telefon_gpk`, `email_gpk`,
    `nama_penyelaras`, `telefon_penyelaras`, `email_penyelaras`,
    `fail_kertas_kerja`, `fail_template_sijil`, `fail_poster`,
    `status`, `tarikh_hantar`,
    `ppd_verifikasi_oleh`, `ppd_verifikasi_tarikh`, `ppd_komen`,
    `jpn_verifikasi_oleh`, `jpn_verifikasi_tarikh`, `jpn_komen`,
    `created_at`
) VALUES
(
    'JBA0004', 'daerah', 'Program Kepimpinan Pelajar Cemerlang 2025',
    '2025-03-15', '2025-03-16', 'bersemuka', 'Dewan Sekolah SK Seri Utama',
    '["sk","sjkc","sjkt"]', 'SK Seri Utama', 'PPD Batu Pahat',
    'Encik Ahmad bin Hassan', '0127654321', 'ahmad.hassan@moe.gov.my',
    'Puan Siti Aminah binti Yusof', '0198765432', 'siti.aminah@moe.gov.my',
    'Cik Nur Fatimah binti Ali', '0176543210', 'nur.fatimah@moe.gov.my',
    'dummy/kertas_kerja_1.pdf', 'dummy/sijil_1.pdf', 'dummy/poster_1.jpg',
    9, '2025-01-10 09:00:00',
    1, '2025-01-12 14:30:00', 'Program yang sangat baik. Diluluskan.',
    1, '2025-01-14 10:00:00', 'Tahniah atas inisiatif yang cemerlang.',
    '2025-01-08 08:00:00'
),
(
    'JBA0004', 'negeri', 'Karnival Sains dan Matematik Johor 2025',
    '2025-04-20', '2025-04-22', 'hibrid', 'Dewan Konvensyen UTHM',
    '["sk","sm"]', 'SK Seri Utama', 'JPN Johor',
    'Encik Ahmad bin Hassan', '0127654321', 'ahmad.hassan@moe.gov.my',
    'Puan Siti Aminah binti Yusof', '0198765432', 'siti.aminah@moe.gov.my',
    'Encik Mohd Rizal bin Osman', '0123456789', 'mohd.rizal@moe.gov.my',
    'dummy/kertas_kerja_2.pdf', 'dummy/sijil_2.pdf', 'dummy/poster_2.jpg',
    5, '2025-01-15 10:00:00',
    1, '2025-01-17 11:00:00', 'Disokong untuk peringkat negeri.',
    NULL, NULL, NULL,
    '2025-01-14 09:00:00'
),
(
    'JBA0004', 'daerah', 'Pertandingan Pidato Bahasa Melayu',
    '2025-05-10', '2025-05-10', 'bersemuka', 'Dewan SK Seri Utama',
    '["sk"]', 'SK Seri Utama', NULL,
    'Encik Ahmad bin Hassan', '0127654321', 'ahmad.hassan@moe.gov.my',
    'Puan Siti Aminah binti Yusof', '0198765432', 'siti.aminah@moe.gov.my',
    'Puan Haslinda binti Karim', '0134567890', 'haslinda.karim@moe.gov.my',
    'dummy/kertas_kerja_3.pdf', 'dummy/sijil_3.pdf', 'dummy/poster_3.jpg',
    1, '2025-01-20 08:30:00',
    NULL, NULL, NULL,
    NULL, NULL, NULL,
    '2025-01-19 14:00:00'
);

-- ============================================================
-- 2. SMK DATO BENTARA LUAR (JEA0010) - Batu Pahat
-- Permohonan: 2 (Surat Keluar, Ditolak)
-- ============================================================

INSERT INTO `permohonan` (
    `kod_sekolah`, `peringkat`, `nama_program`, `tarikh_mula`, `tarikh_tamat`,
    `kaedah`, `tempat`, `kategori_peserta`, `penganjur_utama`, `penganjur_bersama`,
    `nama_pengetua`, `telefon_pengetua`, `email_pengetua`,
    `nama_gpk`, `telefon_gpk`, `email_gpk`,
    `nama_penyelaras`, `telefon_penyelaras`, `email_penyelaras`,
    `fail_kertas_kerja`, `fail_template_sijil`, `fail_poster`,
    `status`, `tarikh_hantar`,
    `ppd_verifikasi_oleh`, `ppd_verifikasi_tarikh`, `ppd_komen`, `ppd_fail_surat`,
    `created_at`
) VALUES
(
    'JEA0010', 'daerah', 'Kem Motivasi SPM 2025',
    '2025-02-20', '2025-02-22', 'bersemuka', 'Kem Bina Semangat Johor',
    '["sm"]', 'SMK Dato Bentara Luar', 'Yayasan Johor',
    'Tuan Haji Ismail bin Jusoh', '0129876543', 'ismail.jusoh@moe.gov.my',
    'Puan Noraini binti Mohd', '0178901234', 'noraini.mohd@moe.gov.my',
    'Encik Azman bin Sulaiman', '0145678901', 'azman.sulaiman@moe.gov.my',
    'dummy/kertas_kerja_4.pdf', 'dummy/sijil_4.pdf', 'dummy/poster_4.jpg',
    8, '2025-01-05 09:00:00',
    1, '2025-01-07 10:00:00', 'Diluluskan. Surat kelulusan disertakan.', 'dummy/surat_kelulusan_1.pdf',
    '2025-01-03 11:00:00'
),
(
    'JEA0010', 'daerah', 'Majlis Anugerah Kecemerlangan',
    '2025-06-15', '2025-06-15', 'bersemuka', 'Dewan SMK Dato Bentara Luar',
    '["sm"]', 'SMK Dato Bentara Luar', NULL,
    'Tuan Haji Ismail bin Jusoh', '0129876543', 'ismail.jusoh@moe.gov.my',
    'Puan Noraini binti Mohd', '0178901234', 'noraini.mohd@moe.gov.my',
    'Puan Zarina binti Ahmad', '0156789012', 'zarina.ahmad@moe.gov.my',
    'dummy/kertas_kerja_5.pdf', 'dummy/sijil_5.pdf', 'dummy/poster_5.jpg',
    4, '2025-01-18 14:00:00',
    1, '2025-01-19 09:30:00', 'Kertas kerja tidak lengkap. Sila kemaskini dan hantar semula.', NULL,
    '2025-01-17 16:00:00'
);

-- ============================================================
-- 3. SK BANDAR (JBA0022) - Batu Pahat
-- Permohonan: 3 (Surat Keluar JPN, Semakan PPD, Draf)
-- ============================================================

INSERT INTO `permohonan` (
    `kod_sekolah`, `peringkat`, `nama_program`, `tarikh_mula`, `tarikh_tamat`,
    `kaedah`, `tempat`, `kategori_peserta`, `penganjur_utama`, `penganjur_bersama`,
    `nama_pengetua`, `telefon_pengetua`, `email_pengetua`,
    `nama_gpk`, `telefon_gpk`, `email_gpk`,
    `nama_penyelaras`, `telefon_penyelaras`, `email_penyelaras`,
    `fail_kertas_kerja`, `fail_template_sijil`, `fail_poster`,
    `status`, `tarikh_hantar`,
    `ppd_verifikasi_oleh`, `ppd_verifikasi_tarikh`, `ppd_komen`, `ppd_fail_surat`,
    `jpn_verifikasi_oleh`, `jpn_verifikasi_tarikh`, `jpn_komen`, `jpn_fail_surat`,
    `created_at`
) VALUES
(
    'JBA0022', 'negeri', 'Festival Kesenian dan Kebudayaan Johor',
    '2025-07-10', '2025-07-12', 'bersemuka', 'Dataran Bandaraya Johor Bahru',
    '["sk","sm","sjkc","sjkt"]', 'SK Bandar', 'JPN Johor & Yayasan Warisan Johor',
    'Puan Hjh Rosnah binti Abdullah', '0123456780', 'rosnah.abdullah@moe.gov.my',
    'Encik Kamal bin Idris', '0187654321', 'kamal.idris@moe.gov.my',
    'Cik Nurul Huda binti Razak', '0167890123', 'nurul.huda@moe.gov.my',
    'dummy/kertas_kerja_6.pdf', 'dummy/sijil_6.pdf', 'dummy/poster_6.jpg',
    8, '2025-01-02 08:00:00',
    1, '2025-01-04 11:00:00', 'Disokong untuk ke peringkat negeri.', 'dummy/surat_ppd_2.pdf',
    1, '2025-01-08 14:00:00', 'Diluluskan. Program ini selaras dengan aspirasi JPN Johor.', 'dummy/surat_jpn_1.pdf',
    '2025-01-01 10:00:00'
),
(
    'JBA0022', 'daerah', 'Program Jom Membaca Bersama',
    '2025-04-05', '2025-04-05', 'hibrid', 'Perpustakaan SK Bandar',
    '["sk"]', 'SK Bandar', 'Perpustakaan Negara Malaysia',
    'Puan Hjh Rosnah binti Abdullah', '0123456780', 'rosnah.abdullah@moe.gov.my',
    'Encik Kamal bin Idris', '0187654321', 'kamal.idris@moe.gov.my',
    'Puan Salina binti Hassan', '0178901234', 'salina.hassan@moe.gov.my',
    'dummy/kertas_kerja_7.pdf', 'dummy/sijil_7.pdf', 'dummy/poster_7.jpg',
    2, '2025-01-19 15:00:00',
    NULL, NULL, NULL, NULL,
    NULL, NULL, NULL, NULL,
    '2025-01-18 09:00:00'
),
(
    'JBA0022', 'daerah', 'Pertandingan Bercerita Tahap 1',
    '2025-05-20', '2025-05-20', 'bersemuka', 'Dewan SK Bandar',
    '["sk"]', 'SK Bandar', NULL,
    'Puan Hjh Rosnah binti Abdullah', '0123456780', 'rosnah.abdullah@moe.gov.my',
    'Encik Kamal bin Idris', '0187654321', 'kamal.idris@moe.gov.my',
    'Cik Aishah binti Omar', '0145678900', 'aishah.omar@moe.gov.my',
    NULL, NULL, NULL,
    0, NULL,
    NULL, NULL, NULL, NULL,
    NULL, NULL, NULL, NULL,
    '2025-01-20 11:00:00'
);

-- ============================================================
-- 4. SJKC AI CHUN 1 (JBC0001) - Batu Pahat
-- Permohonan: 2 (Selesai, Dihantar)
-- ============================================================

INSERT INTO `permohonan` (
    `kod_sekolah`, `peringkat`, `nama_program`, `tarikh_mula`, `tarikh_tamat`,
    `kaedah`, `tempat`, `kategori_peserta`, `penganjur_utama`, `penganjur_bersama`,
    `nama_pengetua`, `telefon_pengetua`, `email_pengetua`,
    `nama_gpk`, `telefon_gpk`, `email_gpk`,
    `nama_penyelaras`, `telefon_penyelaras`, `email_penyelaras`,
    `fail_kertas_kerja`, `fail_template_sijil`, `fail_poster`,
    `status`, `tarikh_hantar`,
    `ppd_verifikasi_oleh`, `ppd_verifikasi_tarikh`, `ppd_komen`, `ppd_fail_surat`,
    `created_at`
) VALUES
(
    'JBC0001', 'daerah', 'Pertandingan Kaligrafi Cina Peringkat Daerah',
    '2025-02-08', '2025-02-08', 'bersemuka', 'Dewan SJKC Ai Chun',
    '["sjkc"]', 'SJKC Ai Chun 1', 'Persatuan Kaligrafi Batu Pahat',
    'Encik Tan Ah Kow', '0198765430', 'tan.ahkow@moe.gov.my',
    'Puan Lim Mei Ling', '0167890120', 'lim.meiling@moe.gov.my',
    'Cik Wong Siew Lan', '0123450987', 'wong.siewlan@moe.gov.my',
    'dummy/kertas_kerja_9.pdf', 'dummy/sijil_9.pdf', 'dummy/poster_9.jpg',
    9, '2025-01-08 10:00:00',
    1, '2025-01-10 09:00:00', 'Program kebudayaan yang baik. Diluluskan.', 'dummy/surat_kelulusan_3.pdf',
    '2025-01-06 14:00:00'
),
(
    'JBC0001', 'daerah', 'Pertandingan Wushu Sekolah Rendah',
    '2025-06-01', '2025-06-02', 'bersemuka', 'Dewan Serbaguna Batu Pahat',
    '["sk","sjkc","sjkt"]', 'SJKC Ai Chun 1', 'Persatuan Wushu Johor',
    'Encik Tan Ah Kow', '0198765430', 'tan.ahkow@moe.gov.my',
    'Puan Lim Mei Ling', '0167890120', 'lim.meiling@moe.gov.my',
    'Encik Lee Chong Wei', '0145670089', 'lee.chongwei@moe.gov.my',
    'dummy/kertas_kerja_10.pdf', 'dummy/sijil_10.pdf', 'dummy/poster_10.jpg',
    1, '2025-01-21 08:00:00',
    NULL, NULL, NULL, NULL,
    '2025-01-20 16:00:00'
);

-- ============================================================
-- 5. SK PARIT RAJA (JBA0100) - Batu Pahat
-- Permohonan: 2 (Lulus PPD, Semakan JPN)
-- ============================================================

INSERT INTO `permohonan` (
    `kod_sekolah`, `peringkat`, `nama_program`, `tarikh_mula`, `tarikh_tamat`,
    `kaedah`, `tempat`, `kategori_peserta`, `penganjur_utama`, `penganjur_bersama`,
    `nama_pengetua`, `telefon_pengetua`, `email_pengetua`,
    `nama_gpk`, `telefon_gpk`, `email_gpk`,
    `nama_penyelaras`, `telefon_penyelaras`, `email_penyelaras`,
    `fail_kertas_kerja`, `fail_template_sijil`, `fail_poster`,
    `status`, `tarikh_hantar`,
    `ppd_verifikasi_oleh`, `ppd_verifikasi_tarikh`, `ppd_komen`,
    `created_at`
) VALUES
(
    'JBA0100', 'daerah', 'Bengkel Robotik dan Coding',
    '2025-03-25', '2025-03-26', 'bersemuka', 'Makmal Komputer SK Parit Raja',
    '["sk"]', 'SK Parit Raja', 'Universiti Teknologi Malaysia',
    'Tuan Haji Razali bin Awang', '0128765432', 'razali.awang@moe.gov.my',
    'Encik Hafiz bin Hamid', '0176543211', 'hafiz.hamid@moe.gov.my',
    'Puan Marina binti Yusof', '0189012345', 'marina.yusof@moe.gov.my',
    'dummy/kertas_kerja_11.pdf', 'dummy/sijil_11.pdf', 'dummy/poster_11.jpg',
    3, '2025-01-12 09:00:00',
    1, '2025-01-14 10:30:00', 'Inisiatif STEM yang baik. Diluluskan.',
    '2025-01-10 14:00:00'
),
(
    'JBA0100', 'negeri', 'Olimpiad Matematik Johor 2025',
    '2025-08-15', '2025-08-16', 'hibrid', 'Universiti Tun Hussein Onn Malaysia',
    '["sk","sm"]', 'SK Parit Raja', 'JPN Johor & UTHM',
    'Tuan Haji Razali bin Awang', '0128765432', 'razali.awang@moe.gov.my',
    'Encik Hafiz bin Hamid', '0176543211', 'hafiz.hamid@moe.gov.my',
    'Encik Faizal bin Rahman', '0134567891', 'faizal.rahman@moe.gov.my',
    'dummy/kertas_kerja_12.pdf', 'dummy/sijil_12.pdf', 'dummy/poster_12.jpg',
    5, '2025-01-08 11:00:00',
    1, '2025-01-10 14:00:00', 'Disokong untuk peringkat negeri. Diteruskan ke JPN.',
    '2025-01-05 09:00:00'
);

-- ============================================================
-- Laporan untuk permohonan yang selesai
-- ============================================================

-- Laporan JBA0004
INSERT INTO `laporan` (`permohonan_id`, `kod_sekolah`, `fail_laporan`, `catatan`, `status`, `created_at`)
SELECT id, 'JBA0004', 'dummy/laporan_1.pdf', 'Program berjalan dengan lancar. Seramai 150 pelajar hadir.', 2, '2025-03-20 10:00:00'
FROM permohonan WHERE kod_sekolah = 'JBA0004' AND status = 9 LIMIT 1;

-- Laporan JBC0001
INSERT INTO `laporan` (`permohonan_id`, `kod_sekolah`, `fail_laporan`, `catatan`, `status`, `created_at`)
SELECT id, 'JBC0001', 'dummy/laporan_9.pdf', 'Pertandingan berjaya dengan 45 peserta dari 12 sekolah.', 1, '2025-02-15 10:00:00'
FROM permohonan WHERE kod_sekolah = 'JBC0001' AND status = 9 LIMIT 1;

-- ============================================================
-- UPDATE no_rujukan
-- ============================================================
SET @counter = 0;
UPDATE permohonan SET no_rujukan = CONCAT('PGB/2026/', LPAD(@counter := @counter + 1, 4, '0')) WHERE no_rujukan IS NULL;

-- ============================================================
-- Summary
-- ============================================================
-- JBA0004 (SK Seri Utama): 3 permohonan
-- JEA0010 (SMK Dato Bentara Luar): 2 permohonan
-- JBA0022 (SK Bandar): 3 permohonan
-- JBC0001 (SJKC Ai Chun 1): 2 permohonan
-- JBA0100 (SK Parit Raja): 2 permohonan
-- Total: 12 permohonan, 2 laporan
-- ============================================================
