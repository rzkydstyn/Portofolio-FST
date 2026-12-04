-- ============================================================================
-- PortoFST - import untuk MySQL terkelola (Vercel/Railway/Aiven/TiDB)
-- Database harus sudah dibuat di provider. File ini tidak membuat/memilih DB.
-- Sumber: database/student_portfolio.sql
-- ============================================================================

-- ============================================================================
-- PortoFST — Student Achievement & Portfolio System
-- Database: database yang sudah dibuat di provider
-- Target   : MySQL 8 / MariaDB 10.4+ / TiDB Cloud
-- Import   : mysql client atau query console provider
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;
SET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';

DROP TABLE IF EXISTS `activity_logs`;
DROP TABLE IF EXISTS `bookmarks`;
DROP TABLE IF EXISTS `notifications`;
DROP TABLE IF EXISTS `pelatihan`;
DROP TABLE IF EXISTS `organisasi`;
DROP TABLE IF EXISTS `prestasi`;
DROP TABLE IF EXISTS `mahasiswa_profiles`;
DROP TABLE IF EXISTS `sessions`;
DROP TABLE IF EXISTS `users`;

-- ----------------------------------------------------------------------------
-- users
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `email` VARCHAR(150) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('admin','mahasiswa') NOT NULL DEFAULT 'mahasiswa',
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `last_login_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_role` (`role`),
    KEY `idx_users_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- mahasiswa_profiles
-- ----------------------------------------------------------------------------
CREATE TABLE `mahasiswa_profiles` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `nim` VARCHAR(20) NOT NULL,
    `program_studi` VARCHAR(100) NOT NULL,
    `fakultas` VARCHAR(150) NOT NULL DEFAULT 'Fakultas Sains dan Teknologi',
    `foto` VARCHAR(255) NULL DEFAULT NULL,
    `bio` TEXT NULL DEFAULT NULL,
    `telepon` VARCHAR(30) NULL DEFAULT NULL,
    `instagram` VARCHAR(100) NULL DEFAULT NULL,
    `linkedin` VARCHAR(190) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_profiles_user` (`user_id`),
    UNIQUE KEY `uq_profiles_nim` (`nim`),
    KEY `idx_profiles_prodi` (`program_studi`),
    CONSTRAINT `fk_profiles_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- prestasi
-- ----------------------------------------------------------------------------
CREATE TABLE `prestasi` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `nama_kegiatan` VARCHAR(200) NOT NULL,
    `kategori` ENUM('Akademik','Nonakademik','Penelitian','Kompetisi','Organisasi','Pelatihan','Pengabdian Masyarakat') NOT NULL,
    `tingkat` ENUM('Lokal','Regional','Nasional','Internasional') NOT NULL,
    `penyelenggara` VARCHAR(200) NOT NULL,
    `tanggal` DATE NOT NULL,
    `peringkat` VARCHAR(100) NULL DEFAULT NULL,
    `deskripsi` TEXT NULL DEFAULT NULL,
    `dokumen_bukti` VARCHAR(255) NULL DEFAULT NULL,
    `foto_dokumentasi` VARCHAR(255) NULL DEFAULT NULL,
    `status` ENUM('Menunggu Verifikasi','Terverifikasi','Ditolak') NOT NULL DEFAULT 'Menunggu Verifikasi',
    `catatan_admin` TEXT NULL DEFAULT NULL,
    `verified_by` INT UNSIGNED NULL DEFAULT NULL,
    `verified_at` DATETIME NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_prestasi_user` (`user_id`),
    KEY `idx_prestasi_status` (`status`),
    KEY `idx_prestasi_kategori` (`kategori`),
    KEY `idx_prestasi_tanggal` (`tanggal`),
    CONSTRAINT `fk_prestasi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_prestasi_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- organisasi
-- ----------------------------------------------------------------------------
CREATE TABLE `organisasi` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `nama_organisasi` VARCHAR(200) NOT NULL,
    `jabatan` VARCHAR(100) NOT NULL,
    `periode` VARCHAR(50) NOT NULL,
    `deskripsi` TEXT NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_organisasi_user` (`user_id`),
    CONSTRAINT `fk_organisasi_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- pelatihan
-- ----------------------------------------------------------------------------
CREATE TABLE `pelatihan` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `nama_kegiatan` VARCHAR(200) NOT NULL,
    `penyelenggara` VARCHAR(200) NOT NULL,
    `tanggal` DATE NOT NULL,
    `deskripsi` TEXT NULL DEFAULT NULL,
    `sertifikat` VARCHAR(255) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_pelatihan_user` (`user_id`),
    KEY `idx_pelatihan_tanggal` (`tanggal`),
    CONSTRAINT `fk_pelatihan_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- notifications
-- ----------------------------------------------------------------------------
CREATE TABLE `notifications` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `tipe` VARCHAR(20) NOT NULL DEFAULT 'info',
    `judul` VARCHAR(150) NOT NULL,
    `pesan` TEXT NOT NULL,
    `link` VARCHAR(255) NULL DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notifications_user_read` (`user_id`, `is_read`),
    KEY `idx_notifications_created` (`created_at`),
    CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- bookmarks
-- ----------------------------------------------------------------------------
CREATE TABLE `bookmarks` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NOT NULL,
    `portfolio_user_id` INT UNSIGNED NOT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bookmark_pair` (`user_id`, `portfolio_user_id`),
    KEY `idx_bookmark_target` (`portfolio_user_id`),
    CONSTRAINT `fk_bookmark_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_bookmark_target` FOREIGN KEY (`portfolio_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- activity_logs
-- ----------------------------------------------------------------------------
CREATE TABLE `activity_logs` (
    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
    `user_id` INT UNSIGNED NULL DEFAULT NULL,
    `action` VARCHAR(50) NOT NULL,
    `entity_type` VARCHAR(50) NULL DEFAULT NULL,
    `entity_id` INT UNSIGNED NULL DEFAULT NULL,
    `description` TEXT NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_logs_user` (`user_id`),
    KEY `idx_logs_action` (`action`),
    KEY `idx_logs_created` (`created_at`),
    CONSTRAINT `fk_logs_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- sessions (dipakai saat SESSION_DRIVER=database, mis. di Vercel)
-- ----------------------------------------------------------------------------
CREATE TABLE `sessions` (
    `id` VARCHAR(128) NOT NULL,
    `user_id` INT UNSIGNED NULL DEFAULT NULL,
    `ip_address` VARCHAR(45) NULL DEFAULT NULL,
    `user_agent` VARCHAR(255) NULL DEFAULT NULL,
    `payload` MEDIUMTEXT NOT NULL,
    `last_activity` INT UNSIGNED NOT NULL,
    PRIMARY KEY (`id`),
    KEY `idx_sessions_activity` (`last_activity`),
    KEY `idx_sessions_user` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- DATA DUMMY
-- Password admin     : Admin@12345
-- Password mahasiswa : Mahasiswa@123
-- ============================================================================

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 'Administrator FST', 'admin@fst.ac.id', '$2y$10$gP5mbSBz9INgCCVWh.BcbecKXuoUpULMS9b0p5srzR1OqotSTe.4K', 'admin', 1, '2026-11-30 08:12:00', '2026-08-01 08:00:00', '2026-11-30 08:12:00'),
(2, 'Aulia Rahma Putri', 'aulia@student.fst.ac.id', '$2y$10$KlGryq3IEoRQh5HIu2NKhu3pEn7sHMZf8iXN4I8pvlsZ7Qm3JMNtm', 'mahasiswa', 1, '2026-11-30 07:45:00', '2025-08-12 09:15:00', '2026-11-30 07:45:00'),
(3, 'Bagas Pratama Nugroho', 'bagas@student.fst.ac.id', '$2y$10$KlGryq3IEoRQh5HIu2NKhu3pEn7sHMZf8iXN4I8pvlsZ7Qm3JMNtm', 'mahasiswa', 1, '2026-11-29 20:10:00', '2025-08-14 10:20:00', '2026-11-29 20:10:00'),
(4, 'Citra Dewi Lestari', 'citra@student.fst.ac.id', '$2y$10$KlGryq3IEoRQh5HIu2NKhu3pEn7sHMZf8iXN4I8pvlsZ7Qm3JMNtm', 'mahasiswa', 1, '2026-11-29 15:30:00', '2025-08-15 08:45:00', '2026-11-29 15:30:00'),
(5, 'Dimas Aryo Wibowo', 'dimas@student.fst.ac.id', '$2y$10$KlGryq3IEoRQh5HIu2NKhu3pEn7sHMZf8iXN4I8pvlsZ7Qm3JMNtm', 'mahasiswa', 1, '2026-11-28 13:05:00', '2025-08-18 11:00:00', '2026-11-28 13:05:00'),
(6, 'Eka Nur Fadillah', 'eka@student.fst.ac.id', '$2y$10$KlGryq3IEoRQh5HIu2NKhu3pEn7sHMZf8iXN4I8pvlsZ7Qm3JMNtm', 'mahasiswa', 1, '2026-11-27 19:20:00', '2025-08-20 07:30:00', '2026-11-27 19:20:00');

INSERT INTO `mahasiswa_profiles` (`id`, `user_id`, `nim`, `program_studi`, `fakultas`, `foto`, `bio`, `telepon`, `instagram`, `linkedin`, `created_at`, `updated_at`) VALUES
(1, 2, '223040101', 'Informatika', 'Fakultas Sains dan Teknologi', 'uploads/contoh/avatar-aulia.jpg', 'Mahasiswa Informatika yang berfokus pada pengembangan web, kecerdasan buatan, dan desain produk digital. Aktif membangun solusi teknologi yang berdampak bagi komunitas.', '0812-3456-7801', '@auliarahmap', 'https://www.linkedin.com/in/auliarahmaputri', '2025-08-12 09:15:00', '2026-11-20 10:12:00'),
(2, 3, '223040102', 'Sistem Informasi', 'Fakultas Sains dan Teknologi', 'uploads/contoh/avatar-bagas.jpg', 'Fokus pada analisis proses bisnis, manajemen produk, dan pengembangan sistem informasi. Menikmati kolaborasi lintas disiplin untuk menghasilkan layanan digital yang efisien.', '0812-3456-7802', '@bagaspratama', 'https://www.linkedin.com/in/bagasprataman', '2025-08-14 10:20:00', '2026-11-18 14:00:00'),
(3, 4, '223040103', 'Teknologi Informasi', 'Fakultas Sains dan Teknologi', 'uploads/contoh/avatar-citra.jpg', 'Antusias di bidang UI/UX, multimedia, dan pengembangan aplikasi. Percaya bahwa teknologi yang baik harus mudah dipahami dan menyenangkan digunakan.', '0812-3456-7803', '@citradewi', 'https://www.linkedin.com/in/citradewilestari', '2025-08-15 08:45:00', '2026-11-19 09:30:00'),
(4, 5, '223040104', 'Sains Data', 'Fakultas Sains dan Teknologi', 'uploads/contoh/avatar-dimas.jpg', 'Menekuni analisis data, visualisasi, dan machine learning. Senang mengubah data yang rumit menjadi wawasan yang mudah dipahami dan dapat ditindaklanjuti.', '0812-3456-7804', '@dimasaryo', 'https://www.linkedin.com/in/dimasaryowibowo', '2025-08-18 11:00:00', '2026-11-15 16:40:00'),
(5, 6, '223040105', 'Kimia', 'Fakultas Sains dan Teknologi', 'uploads/contoh/avatar-eka.jpg', 'Mahasiswa Kimia yang tertarik pada kimia hijau, analisis laboratorium, dan edukasi sains untuk masyarakat. Aktif dalam kegiatan akademik dan pengabdian.', '0812-3456-7805', '@ekanurfadillah', 'https://www.linkedin.com/in/ekanurfadillah', '2025-08-20 07:30:00', '2026-11-21 12:10:00');

-- ----------------------------------------------------------------------------
-- Prestasi
-- ----------------------------------------------------------------------------
INSERT INTO `prestasi` (`id`, `user_id`, `nama_kegiatan`, `kategori`, `tingkat`, `penyelenggara`, `tanggal`, `peringkat`, `deskripsi`, `dokumen_bukti`, `foto_dokumentasi`, `status`, `catatan_admin`, `verified_by`, `verified_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'Juara 1 Hackathon Nasional Transformasi Digital', 'Kompetisi', 'Nasional', 'Kementerian Komunikasi dan Informatika Republik Indonesia', '2025-11-15', 'Juara 1', 'Membangun prototipe layanan pengaduan masyarakat berbasis web bersama tim beranggotakan tiga orang. Bertanggung jawab pada arsitektur aplikasi, desain basis data, dan presentasi akhir.', 'uploads/contoh/bukti-1.pdf', 'uploads/contoh/dokumentasi-1.jpg', 'Terverifikasi', NULL, 1, '2025-11-22 10:15:00', '2025-11-18 09:20:00', '2025-11-22 10:15:00'),
(2, 2, 'Top 10 Finalist ASEAN Data Science Explorers', 'Kompetisi', 'Internasional', 'ASEAN Data Science Explorers', '2026-08-20', 'Top 10 Finalist', 'Menganalisis data mobilitas perkotaan dan menyusun rekomendasi kebijakan transportasi publik. Menyajikan temuan dalam forum final regional.', 'uploads/contoh/bukti-2.pdf', 'uploads/contoh/dokumentasi-2.jpg', 'Terverifikasi', NULL, 1, '2026-08-28 14:20:00', '2026-08-23 11:10:00', '2026-08-28 14:20:00'),
(3, 2, 'Artikel Terbaik Lomba Penelitian Inovasi Kampus', 'Penelitian', 'Nasional', 'Komite Inovasi Pendidikan Tinggi', '2025-06-10', 'Artikel Terbaik', 'Melakukan penelitian pengembangan sistem deteksi dini stunting menggunakan data posyandu. Artikel dipublikasikan pada prosiding seminar nasional.', 'uploads/contoh/bukti-3.pdf', NULL, 'Terverifikasi', NULL, 1, '2025-06-18 09:00:00', '2025-06-12 13:30:00', '2025-06-18 09:00:00'),
(4, 2, 'Asisten Praktikum Struktur Data', 'Akademik', 'Lokal', 'Program Studi Informatika FST', '2025-02-01', 'Asisten Terbaik Semester Ganjil', 'Mendampingi 40 mahasiswa dalam praktikum struktur data, menyusun modul latihan, dan melakukan evaluasi tugas pemrograman.', 'uploads/contoh/bukti-4.pdf', NULL, 'Terverifikasi', NULL, 1, '2025-02-12 10:00:00', '2025-02-03 08:45:00', '2025-02-12 10:00:00'),
(5, 2, 'Juara 2 UI/UX Design Competition', 'Nonakademik', 'Nasional', 'Indonesia Creative Technology Festival', '2024-10-05', 'Juara 2', 'Merancang aplikasi pengelolaan sampah rumah tangga dengan pendekatan riset pengguna dan pengujian prototipe. Menyusun design system dan prototype interaktif.', 'uploads/contoh/bukti-1.pdf', 'uploads/contoh/dokumentasi-3.jpg', 'Terverifikasi', NULL, 1, '2024-10-10 15:30:00', '2024-10-07 10:15:00', '2024-10-10 15:30:00'),
(6, 2, 'AWS Academy Cloud Foundations', 'Pelatihan', 'Internasional', 'Amazon Web Services Academy', '2026-03-12', 'Lulus dengan Predikat Baik', 'Menyelesaikan pelatihan dasar komputasi awan, keamanan, arsitektur, dan layanan inti AWS.', 'uploads/contoh/bukti-2.pdf', NULL, 'Terverifikasi', NULL, 1, '2026-03-20 09:15:00', '2026-03-14 08:00:00', '2026-03-20 09:15:00'),
(7, 2, 'Volunteer Pengajar Literasi Digital', 'Pengabdian Masyarakat', 'Lokal', 'Komunitas Peduli Pendidikan', '2026-09-10', 'Volunteer Aktif', 'Mengajar dasar penggunaan komputer dan keamanan digital untuk 30 siswa sekolah dasar selama tiga bulan.', 'uploads/contoh/bukti-3.pdf', 'uploads/contoh/dokumentasi-4.jpg', 'Menunggu Verifikasi', NULL, NULL, NULL, '2026-11-25 19:30:00', '2026-11-25 19:30:00'),
(8, 2, 'Juara 1 Competitive Programming Tingkat Regional', 'Kompetisi', 'Regional', 'APTIKOM Wilayah III', '2026-10-01', 'Juara 1', 'Menyelesaikan serangkaian soal algoritma dan struktur data dalam kompetisi tim regional.', 'uploads/contoh/bukti-4.pdf', NULL, 'Ditolak', 'Dokumen sertifikat yang diunggah belum terbaca jelas. Mohon unggah kembali bukti asli yang lebih tajam beserta surat keterangan peserta.', NULL, NULL, '2026-10-05 10:00:00', '2026-10-12 13:12:00'),
(9, 3, 'Juara 2 Business Plan Competition', 'Kompetisi', 'Nasional', 'Festival Kewirausahaan Mahasiswa Indonesia', '2025-09-21', 'Juara 2', 'Menyusun rencana bisnis platform penghubung UMKM lokal dengan mahasiswa desain. Bertanggung jawab pada riset pasar dan model bisnis.', 'uploads/contoh/bukti-1.pdf', 'uploads/contoh/dokumentasi-5.jpg', 'Terverifikasi', NULL, 1, '2025-09-29 11:30:00', '2025-09-24 14:20:00', '2025-09-29 11:30:00'),
(10, 3, 'Ketua Himpunan Mahasiswa Sistem Informasi', 'Organisasi', 'Lokal', 'Himpunan Mahasiswa Sistem Informasi', '2025-08-01', 'Ketua Umum', 'Memimpin organisasi dengan 5 divisi dan 48 anggota, menyusun program kerja tahunan, serta menggagas bootcamp analisis proses bisnis.', 'uploads/contoh/bukti-2.pdf', NULL, 'Terverifikasi', NULL, 1, '2025-08-15 09:00:00', '2025-08-05 10:00:00', '2025-08-15 09:00:00'),
(11, 3, 'Google Analytics Certification', 'Pelatihan', 'Internasional', 'Google Skillshop', '2026-04-18', 'Certified', 'Menyelesaikan sertifikasi analisis web, pengukuran konversi, dan pelaporan performa digital.', 'uploads/contoh/bukti-3.pdf', NULL, 'Terverifikasi', NULL, 1, '2026-04-22 10:00:00', '2026-04-20 08:30:00', '2026-04-22 10:00:00'),
(12, 3, 'Penelitian Perancangan Sistem Monitoring Beasiswa', 'Penelitian', 'Lokal', 'Fakultas Sains dan Teknologi', '2025-12-01', 'Ketua Peneliti', 'Merancang purwarupa sistem monitoring beasiswa berbasis dashboard untuk meningkatkan transparansi seleksi.', 'uploads/contoh/bukti-4.pdf', NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, '2026-11-26 09:40:00', '2026-11-26 09:40:00'),
(13, 3, 'Juara 3 Lomba Poster Digital', 'Nonakademik', 'Nasional', 'Festival Inovasi Indonesia', '2024-08-17', 'Juara 3', 'Membuat poster kampanye literasi keuangan digital untuk mahasiswa dengan pendekatan visual data.', 'uploads/contoh/bukti-1.pdf', 'uploads/contoh/dokumentasi-6.jpg', 'Terverifikasi', NULL, 1, '2024-08-25 13:00:00', '2024-08-20 16:10:00', '2024-08-25 13:00:00'),
(14, 4, 'Juara 1 LKTI Smart Campus', 'Penelitian', 'Nasional', 'Kompetisi Inovasi Kampus Nusantara', '2025-07-10', 'Juara 1', 'Meneliti rancangan sistem pengelolaan energi kampus berbasis sensor dan dashboard real-time. Menyusun laporan, prototipe, dan presentasi ilmiah.', 'uploads/contoh/bukti-2.pdf', 'uploads/contoh/dokumentasi-1.jpg', 'Terverifikasi', NULL, 1, '2025-07-18 08:30:00', '2025-07-12 09:10:00', '2025-07-18 08:30:00'),
(15, 4, 'Microsoft Azure Fundamentals', 'Pelatihan', 'Internasional', 'Microsoft Learn', '2026-02-20', 'Certified AZ-900', 'Menyelesaikan sertifikasi fundamental komputasi awan, layanan Azure, keamanan, dan tata kelola.', 'uploads/contoh/bukti-3.pdf', NULL, 'Terverifikasi', NULL, 1, '2026-02-26 10:30:00', '2026-02-22 11:00:00', '2026-02-26 10:30:00'),
(16, 4, 'Koordinator Media Kreatif BEM FST', 'Organisasi', 'Lokal', 'Badan Eksekutif Mahasiswa Fakultas Sains dan Teknologi', '2025-09-01', 'Koordinator', 'Mengelola tim desain, fotografi, dan media sosial untuk 18 program kerja fakultas.', 'uploads/contoh/bukti-4.pdf', 'uploads/contoh/dokumentasi-2.jpg', 'Terverifikasi', NULL, 1, '2025-09-10 14:45:00', '2025-09-03 09:30:00', '2025-09-10 14:45:00'),
(17, 4, 'Juara 3 National Web Design Challenge', 'Kompetisi', 'Nasional', 'Asosiasi Desainer Web Indonesia', '2026-06-14', 'Juara 3', 'Merancang situs kampanye kesehatan mental dengan fokus aksesibilitas dan performa.', 'uploads/contoh/bukti-1.pdf', NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, '2026-11-24 16:20:00', '2026-11-24 16:20:00'),
(18, 5, 'Juara 1 Kompetisi Statistik Terapan', 'Akademik', 'Nasional', 'Badan Pusat Statistik', '2025-05-20', 'Juara 1', 'Menganalisis data ketenagakerjaan daerah dan menyusun rekomendasi kebijakan berbasis bukti.', 'uploads/contoh/bukti-2.pdf', 'uploads/contoh/dokumentasi-3.jpg', 'Terverifikasi', NULL, 1, '2025-05-28 09:15:00', '2025-05-22 10:40:00', '2025-05-28 09:15:00'),
(19, 5, 'Penelitian Analisis Sentimen Kebijakan Kampus', 'Penelitian', 'Regional', 'Fakultas Sains dan Teknologi', '2026-01-30', 'Peneliti Utama', 'Menggunakan analisis sentimen media sosial untuk memetakan persepsi mahasiswa terhadap layanan akademik.', 'uploads/contoh/bukti-3.pdf', NULL, 'Terverifikasi', NULL, 1, '2026-02-05 11:00:00', '2026-02-01 08:00:00', '2026-02-05 11:00:00'),
(20, 5, 'Belajar Machine Learning untuk Pemula', 'Pelatihan', 'Nasional', 'Dicoding Indonesia', '2024-12-10', 'Lulus', 'Menyelesaikan kelas dasar machine learning, termasuk regresi, klasifikasi, dan evaluasi model.', 'uploads/contoh/bukti-4.pdf', NULL, 'Terverifikasi', NULL, 1, '2024-12-16 13:10:00', '2024-12-12 09:00:00', '2024-12-16 13:10:00'),
(21, 5, 'Pengurus Komunitas Data Science FST', 'Organisasi', 'Lokal', 'Komunitas Data Science FST', '2026-02-01', 'Pengurus', 'Mengoordinasikan kelas belajar mingguan dan proyek kolaboratif analisis data.', NULL, NULL, 'Ditolak', 'Periode kepengurusan belum dicantumkan secara lengkap. Silakan unggah surat keterangan dan perbaiki periode.', NULL, NULL, '2026-02-08 10:00:00', '2026-02-14 09:20:00'),
(22, 6, 'Juara 2 Olimpiade Kimia Nasional', 'Akademik', 'Nasional', 'Himpunan Kimia Indonesia', '2024-11-11', 'Juara 2', 'Menyelesaikan babak teori dan praktikum analisis kualitatif dengan predikat juara kedua.', 'uploads/contoh/bukti-1.pdf', 'uploads/contoh/dokumentasi-4.jpg', 'Terverifikasi', NULL, 1, '2024-11-19 10:20:00', '2024-11-14 08:30:00', '2024-11-19 10:20:00'),
(23, 6, 'Asisten Laboratorium Kimia Dasar', 'Akademik', 'Lokal', 'Laboratorium Kimia FST', '2025-09-01', 'Asisten Laboratorium', 'Mendampingi praktikum kimia dasar, menyiapkan alat dan bahan, serta memastikan prosedur keselamatan kerja.', 'uploads/contoh/bukti-2.pdf', NULL, 'Terverifikasi', NULL, 1, '2025-09-09 09:00:00', '2025-09-02 13:00:00', '2025-09-09 09:00:00'),
(24, 6, 'Seminar Nasional Green Chemistry', 'Pelatihan', 'Nasional', 'Himpunan Kimia Indonesia', '2026-05-17', 'Peserta', 'Mengikuti seminar nasional tentang sintesis ramah lingkungan dan pengelolaan limbah laboratorium.', 'uploads/contoh/bukti-3.pdf', NULL, 'Menunggu Verifikasi', NULL, NULL, NULL, '2026-11-27 10:10:00', '2026-11-27 10:10:00'),
(25, 6, 'Proyek Pengabdian Edukasi Lingkungan', 'Pengabdian Masyarakat', 'Regional', 'Karang Taruna dan FST', '2026-08-05', 'Fasilitator', 'Menyelenggarakan workshop pengelolaan sampah rumah tangga dan pembuatan kompos bagi warga.', 'uploads/contoh/bukti-4.pdf', 'uploads/contoh/dokumentasi-5.jpg', 'Menunggu Verifikasi', NULL, NULL, NULL, '2026-11-22 15:45:00', '2026-11-22 15:45:00');

-- ----------------------------------------------------------------------------
-- Organisasi
-- ----------------------------------------------------------------------------
INSERT INTO `organisasi` (`id`, `user_id`, `nama_organisasi`, `jabatan`, `periode`, `deskripsi`, `created_at`, `updated_at`) VALUES
(1, 2, 'Badan Eksekutif Mahasiswa Fakultas Sains dan Teknologi', 'Sekretaris Divisi Akademik', '2024–2025', 'Mengelola administrasi divisi, menyusun laporan program kerja, dan mengoordinasikan forum aspirasi akademik mahasiswa.', '2025-09-01 09:00:00', '2026-09-10 10:00:00'),
(2, 2, 'Himpunan Mahasiswa Informatika', 'Anggota Divisi Riset dan Teknologi', '2023–2024', 'Terlibat dalam kelas pemrograman internal, riset teknologi kampus, dan pendampingan mahasiswa baru.', '2025-08-20 10:00:00', '2026-09-10 10:00:00'),
(3, 3, 'Himpunan Mahasiswa Sistem Informasi', 'Ketua Umum', '2025–2026', 'Memimpin lima divisi, menyusun rencana strategis organisasi, dan menjalin kemitraan dengan industri.', '2025-10-01 09:30:00', '2026-10-01 09:30:00'),
(4, 3, 'Badan Eksekutif Mahasiswa Fakultas Sains dan Teknologi', 'Staf Divisi Advokasi', '2024–2025', 'Menangani aspirasi mahasiswa, menyusun kajian kebijakan, dan mendampingi program kesejahteraan mahasiswa.', '2025-09-15 11:00:00', '2026-09-15 11:00:00'),
(5, 4, 'Badan Eksekutif Mahasiswa Fakultas Sains dan Teknologi', 'Koordinator Media Kreatif', '2025–2026', 'Mengelola arah visual, dokumentasi, dan konten media sosial untuk seluruh program kerja fakultas.', '2025-10-05 08:40:00', '2026-10-05 08:40:00'),
(6, 4, 'Komunitas Fotografi Kampus', 'Anggota Aktif', '2023–2024', 'Mendokumentasikan kegiatan kampus dan mengikuti pameran fotografi tahunan.', '2025-09-12 15:20:00', '2026-09-12 15:20:00'),
(7, 5, 'Komunitas Data Science FST', 'Pengurus Divisi Akademik', '2025–2026', 'Mengorganisasi kelas belajar data, menyusun studi kasus mingguan, dan mendampingi proyek anggota.', '2026-02-10 10:00:00', '2026-10-10 10:00:00'),
(8, 6, 'Himpunan Mahasiswa Kimia', 'Sekretaris', '2024–2025', 'Mengelola arsip organisasi, notulensi rapat, dan koordinasi administrasi kegiatan himpunan.', '2025-09-05 09:10:00', '2026-09-05 09:10:00');

-- ----------------------------------------------------------------------------
-- Pelatihan
-- ----------------------------------------------------------------------------
INSERT INTO `pelatihan` (`id`, `user_id`, `nama_kegiatan`, `penyelenggara`, `tanggal`, `deskripsi`, `sertifikat`, `created_at`, `updated_at`) VALUES
(1, 2, 'AWS Cloud Practitioner Essentials', 'Amazon Web Services', '2026-03-10', 'Pelatihan 20 jam mengenai dasar komputasi awan, model biaya, keamanan, dan arsitektur AWS.', 'uploads/contoh/sertifikat-1.pdf', '2026-03-15 09:00:00', '2026-03-15 09:00:00'),
(2, 2, 'Product Design Fundamentals', 'Dicoding Indonesia', '2024-09-15', 'Kelas mengenai riset pengguna, wireframing, prototipe, dan pengujian kegunaan.', 'uploads/contoh/sertifikat-2.pdf', '2024-09-20 10:00:00', '2024-09-20 10:00:00'),
(3, 3, 'Google Analytics Certification', 'Google Skillshop', '2026-04-15', 'Sertifikasi pengukuran performa situs, analisis audiens, dan pelaporan pemasaran digital.', 'uploads/contoh/sertifikat-1.pdf', '2026-04-20 08:30:00', '2026-04-20 08:30:00'),
(4, 3, 'Scrum Fundamentals Certified', 'Coursera', '2025-10-20', 'Pelatihan metodologi Scrum, peran tim, artefak, dan praktik sprint.', 'uploads/contoh/sertifikat-2.pdf', '2025-10-25 13:00:00', '2025-10-25 13:00:00'),
(5, 4, 'Microsoft Azure Fundamentals', 'Microsoft Learn', '2026-02-18', 'Pelatihan dan sertifikasi AZ-900 tentang layanan cloud, keamanan, dan tata kelola Azure.', 'uploads/contoh/sertifikat-1.pdf', '2026-02-25 10:00:00', '2026-02-25 10:00:00'),
(6, 4, 'UI/UX Research Bootcamp', 'Skilvul', '2025-08-09', 'Bootcamp intensif mengenai wawancara pengguna, usability testing, dan penyusunan insight.', 'uploads/contoh/sertifikat-2.pdf', '2025-08-15 09:00:00', '2025-08-15 09:00:00'),
(7, 5, 'Machine Learning untuk Pemula', 'Dicoding Indonesia', '2024-12-08', 'Kelas dasar machine learning dengan studi kasus klasifikasi dan regresi.', 'uploads/contoh/sertifikat-1.pdf', '2024-12-15 09:00:00', '2024-12-15 09:00:00'),
(8, 5, 'Data Visualization with Tableau', 'Coursera', '2026-01-12', 'Pelatihan visualisasi data interaktif dan penyusunan dashboard analitik.', 'uploads/contoh/sertifikat-2.pdf', '2026-01-18 09:00:00', '2026-01-18 09:00:00'),
(9, 6, 'Seminar Nasional Green Chemistry', 'Himpunan Kimia Indonesia', '2026-05-17', 'Seminar tentang sintesis ramah lingkungan, katalis hijau, dan pengelolaan limbah laboratorium.', NULL, '2026-05-20 09:00:00', '2026-05-20 09:00:00'),
(10, 6, 'Pelatihan Keselamatan dan Kesehatan Kerja Laboratorium', 'Fakultas Sains dan Teknologi', '2025-02-22', 'Pelatihan prosedur K3, penanganan bahan kimia, dan tanggap darurat laboratorium.', 'uploads/contoh/sertifikat-1.pdf', '2025-02-25 09:00:00', '2025-02-25 09:00:00');

-- ----------------------------------------------------------------------------
-- Notifikasi
-- ----------------------------------------------------------------------------
INSERT INTO `notifications` (`id`, `user_id`, `tipe`, `judul`, `pesan`, `link`, `is_read`, `created_at`) VALUES
(1, 2, 'success', 'Prestasi terverifikasi', 'Prestasi "Top 10 Finalist ASEAN Data Science Explorers" telah berhasil diverifikasi oleh admin.', 'mahasiswa/prestasi.php', 1, '2026-08-28 14:20:00'),
(2, 2, 'danger', 'Prestasi perlu diperbaiki', 'Prestasi "Juara 1 Competitive Programming Tingkat Regional" ditolak. Catatan admin: Dokumen sertifikat belum terbaca jelas. Mohon unggah kembali bukti asli yang lebih tajam.', 'mahasiswa/prestasi.php', 0, '2026-10-12 13:12:00'),
(3, 2, 'info', 'Selamat datang di PortoFST', 'Lengkapi profil dan tambahkan prestasi pertama Anda untuk mulai membangun portofolio.', 'mahasiswa/profil.php', 1, '2025-08-12 09:20:00'),
(4, 2, 'warning', 'Pengajuan menunggu verifikasi', 'Prestasi "Volunteer Pengajar Literasi Digital" sedang menunggu verifikasi admin.', 'mahasiswa/prestasi.php', 0, '2026-11-25 19:31:00'),
(5, 3, 'success', 'Prestasi terverifikasi', 'Prestasi "Juara 2 Business Plan Competition" telah berhasil diverifikasi oleh admin.', 'mahasiswa/prestasi.php', 1, '2025-09-29 11:30:00'),
(6, 3, 'success', 'Prestasi terverifikasi', 'Prestasi "Google Analytics Certification" telah berhasil diverifikasi oleh admin.', 'mahasiswa/prestasi.php', 0, '2026-04-22 10:00:00'),
(7, 3, 'warning', 'Pengajuan menunggu verifikasi', 'Prestasi "Penelitian Perancangan Sistem Monitoring Beasiswa" sedang menunggu verifikasi admin.', 'mahasiswa/prestasi.php', 0, '2026-11-26 09:41:00'),
(8, 4, 'success', 'Prestasi terverifikasi', 'Prestasi "Juara 1 LKTI Smart Campus" telah berhasil diverifikasi oleh admin.', 'mahasiswa/prestasi.php', 1, '2025-07-18 08:30:00'),
(9, 4, 'warning', 'Pengajuan menunggu verifikasi', 'Prestasi "Juara 3 National Web Design Challenge" sedang menunggu verifikasi admin.', 'mahasiswa/prestasi.php', 0, '2026-11-24 16:21:00'),
(10, 4, 'info', 'Selamat datang di PortoFST', 'Lengkapi profil dan tambahkan prestasi pertama Anda untuk mulai membangun portofolio.', 'mahasiswa/profil.php', 1, '2025-08-15 08:50:00'),
(11, 5, 'success', 'Prestasi terverifikasi', 'Prestasi "Juara 1 Kompetisi Statistik Terapan" telah berhasil diverifikasi oleh admin.', 'mahasiswa/prestasi.php', 1, '2025-05-28 09:15:00'),
(12, 5, 'danger', 'Prestasi perlu diperbaiki', 'Prestasi "Pengurus Komunitas Data Science FST" ditolak. Catatan admin: Periode kepengurusan belum lengkap. Silakan unggah surat keterangan dan perbaiki periode.', 'mahasiswa/prestasi.php', 1, '2026-02-14 09:20:00'),
(13, 5, 'info', 'Profil diperbarui', 'Perubahan bio dan tautan LinkedIn Anda berhasil disimpan.', 'mahasiswa/profil.php', 1, '2026-11-15 16:41:00'),
(14, 6, 'success', 'Prestasi terverifikasi', 'Prestasi "Asisten Laboratorium Kimia Dasar" telah berhasil diverifikasi oleh admin.', 'mahasiswa/prestasi.php', 1, '2025-09-09 09:00:00'),
(15, 6, 'warning', 'Pengajuan menunggu verifikasi', 'Prestasi "Seminar Nasional Green Chemistry" sedang menunggu verifikasi admin.', 'mahasiswa/prestasi.php', 0, '2026-11-27 10:11:00'),
(16, 6, 'warning', 'Pengajuan menunggu verifikasi', 'Prestasi "Proyek Pengabdian Edukasi Lingkungan" sedang menunggu verifikasi admin.', 'mahasiswa/prestasi.php', 0, '2026-11-22 15:46:00');

-- ----------------------------------------------------------------------------
-- Bookmark
-- ----------------------------------------------------------------------------
INSERT INTO `bookmarks` (`id`, `user_id`, `portfolio_user_id`, `created_at`) VALUES
(1, 2, 3, '2026-11-20 10:30:00'),
(2, 2, 4, '2026-11-21 09:15:00'),
(3, 2, 5, '2026-11-23 14:20:00'),
(4, 3, 2, '2026-11-19 16:00:00'),
(5, 3, 4, '2026-11-22 11:45:00'),
(6, 4, 2, '2026-11-24 09:05:00'),
(7, 5, 2, '2026-11-25 13:30:00'),
(8, 5, 3, '2026-11-26 15:10:00'),
(9, 6, 2, '2026-11-27 08:40:00');

-- ----------------------------------------------------------------------------
-- Activity logs
-- ----------------------------------------------------------------------------
INSERT INTO `activity_logs` (`id`, `user_id`, `action`, `entity_type`, `entity_id`, `description`, `ip_address`, `created_at`) VALUES
(1, 1, 'login', 'auth', NULL, 'Administrator FST masuk ke sistem.', '127.0.0.1', '2026-11-30 08:12:00'),
(2, 2, 'login', 'auth', NULL, 'Aulia Rahma Putri masuk ke sistem.', '127.0.0.1', '2026-11-30 07:45:00'),
(3, 2, 'create', 'prestasi', 7, 'Menambahkan prestasi "Volunteer Pengajar Literasi Digital".', '127.0.0.1', '2026-11-25 19:30:00'),
(4, 3, 'create', 'prestasi', 12, 'Menambahkan prestasi "Penelitian Perancangan Sistem Monitoring Beasiswa".', '127.0.0.1', '2026-11-26 09:40:00'),
(5, 1, 'reject', 'prestasi', 8, 'Menolak prestasi "Juara 1 Competitive Programming Tingkat Regional" milik Aulia Rahma Putri.', '127.0.0.1', '2026-10-12 13:12:00'),
(6, 1, 'verify', 'prestasi', 2, 'Memverifikasi prestasi "Top 10 Finalist ASEAN Data Science Explorers" milik Aulia Rahma Putri.', '127.0.0.1', '2026-08-28 14:20:00'),
(7, 1, 'verify', 'prestasi', 11, 'Memverifikasi prestasi "Google Analytics Certification" milik Bagas Pratama Nugroho.', '127.0.0.1', '2026-04-22 10:00:00'),
(8, 4, 'login', 'auth', NULL, 'Citra Dewi Lestari masuk ke sistem.', '127.0.0.1', '2026-11-29 15:30:00'),
(9, 4, 'create', 'prestasi', 17, 'Menambahkan prestasi "Juara 3 National Web Design Challenge".', '127.0.0.1', '2026-11-24 16:20:00'),
(10, 5, 'update', 'organisasi', 7, 'Memperbarui pengalaman organisasi "Komunitas Data Science FST".', '127.0.0.1', '2026-10-10 10:00:00'),
(11, 1, 'verify', 'prestasi', 14, 'Memverifikasi prestasi "Juara 1 LKTI Smart Campus" milik Citra Dewi Lestari.', '127.0.0.1', '2025-07-18 08:30:00'),
(12, 1, 'verify', 'prestasi', 18, 'Memverifikasi prestasi "Juara 1 Kompetisi Statistik Terapan" milik Dimas Aryo Wibowo.', '127.0.0.1', '2025-05-28 09:15:00'),
(13, 1, 'verify', 'prestasi', 22, 'Memverifikasi prestasi "Juara 2 Olimpiade Kimia Nasional" milik Eka Nur Fadillah.', '127.0.0.1', '2024-11-19 10:20:00'),
(14, 2, 'bookmark', 'bookmark', 1, 'Menyimpan portofolio Bagas Pratama Nugroho ke bookmark.', '127.0.0.1', '2026-11-20 10:30:00'),
(15, 2, 'update', 'profil', 2, 'Memperbarui profil dan bio mahasiswa.', '127.0.0.1', '2026-11-20 10:12:00'),
(16, 3, 'login', 'auth', NULL, 'Bagas Pratama Nugroho masuk ke sistem.', '127.0.0.1', '2026-11-29 20:10:00'),
(17, 4, 'bookmark', 'bookmark', 6, 'Menyimpan portofolio Aulia Rahma Putri ke bookmark.', '127.0.0.1', '2026-11-24 09:05:00'),
(18, 5, 'login', 'auth', NULL, 'Dimas Aryo Wibowo masuk ke sistem.', '127.0.0.1', '2026-11-28 13:05:00'),
(19, 6, 'login', 'auth', NULL, 'Eka Nur Fadillah masuk ke sistem.', '127.0.0.1', '2026-11-27 19:20:00'),
(20, 6, 'create', 'prestasi', 24, 'Menambahkan prestasi "Seminar Nasional Green Chemistry".', '127.0.0.1', '2026-11-27 10:10:00'),
(21, 1, 'export', 'prestasi', NULL, 'Mengekspor data prestasi mahasiswa ke format CSV.', '127.0.0.1', '2026-11-29 09:00:00'),
(22, 1, 'login', 'auth', NULL, 'Administrator FST masuk ke sistem.', '127.0.0.1', '2026-11-29 08:55:00'),
(23, 2, 'bookmark', 'bookmark', 2, 'Menyimpan portofolio Citra Dewi Lestari ke bookmark.', '127.0.0.1', '2026-11-21 09:15:00'),
(24, 5, 'bookmark', 'bookmark', 7, 'Menyimpan portofolio Aulia Rahma Putri ke bookmark.', '127.0.0.1', '2026-11-25 13:30:00'),
(25, 1, 'verify', 'prestasi', 23, 'Memverifikasi prestasi "Asisten Laboratorium Kimia Dasar" milik Eka Nur Fadillah.', '127.0.0.1', '2025-09-09 09:00:00');

SET FOREIGN_KEY_CHECKS = 1;

-- Selesai.
