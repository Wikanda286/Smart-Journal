-- Smart Journal — Database Schema & Seed Data
-- Proyek Akhir Pemrograman Web 2026 (Tim bolo labubu - UDINUS)
-- Engine: InnoDB | Charset: utf8mb4 | Collation: utf8mb4_unicode_ci

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET NAMES utf8mb4;
SET time_zone = "+07:00";

START TRANSACTION;

-- --------------------------------------------------------
-- 1. Tabel `user` (autentikasi admin dengan password_hash / bcrypt)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `user` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `updated_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_user_username` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 2. Tabel `article` (konten jurnal, hasil AI, audit trail, soft delete)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `judul` TEXT DEFAULT NULL,
  `isi` TEXT DEFAULT NULL,
  `gambar` TEXT DEFAULT NULL,
  `tanggal` DATETIME DEFAULT CURRENT_TIMESTAMP,
  `username` VARCHAR(50) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `updated_by` VARCHAR(50) DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  `mood` ENUM('positif','netral','negatif') DEFAULT NULL,
  `mood_word` VARCHAR(50) DEFAULT NULL,
  `summary` TEXT DEFAULT NULL,
  `ai_status` ENUM('belum','sukses','gagal','manual') NOT NULL DEFAULT 'belum',
  `ai_source` ENUM('none','ai','manual') NOT NULL DEFAULT 'none',
  `ai_analyzed_at` DATETIME DEFAULT NULL,
  `ai_error` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_article_tanggal` (`tanggal`),
  KEY `idx_article_mood` (`mood`),
  KEY `idx_article_ai_status` (`ai_status`),
  KEY `idx_article_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 3. Tabel `tags` (master tag topik untuk filter halaman publik)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `tags` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `slug` VARCHAR(60) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_tags_name` (`name`),
  UNIQUE KEY `uniq_tags_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 4. Tabel `article_tags` (relasi many-to-many artikel dan tag)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `article_tags` (
  `article_id` INT(11) NOT NULL,
  `tag_id` INT(11) NOT NULL,
  `source` ENUM('ai','manual') NOT NULL DEFAULT 'ai',
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`article_id`, `tag_id`),
  KEY `idx_article_tags_tag` (`tag_id`),
  CONSTRAINT `fk_article_tags_article`
    FOREIGN KEY (`article_id`) REFERENCES `article` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_article_tags_tag`
    FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 5. Tabel `gallery` (foto galeri, alt-text, kategori, audit trail, soft delete)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `judul` VARCHAR(150) DEFAULT NULL,
  `gambar` VARCHAR(255) NOT NULL,
  `tanggal` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `username` VARCHAR(50) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  `updated_at` DATETIME DEFAULT NULL,
  `updated_by` VARCHAR(50) DEFAULT NULL,
  `deleted_at` DATETIME DEFAULT NULL,
  `deleted_by` VARCHAR(50) DEFAULT NULL,
  `alt_text` VARCHAR(255) DEFAULT NULL,
  `kategori` VARCHAR(60) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_gallery_tanggal` (`tanggal`),
  KEY `idx_gallery_deleted_at` (`deleted_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- 6. Tabel `ai_logs` (pencatatan append-only sukses/gagal panggilan API AI)
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `ai_logs` (
  `id` INT(11) NOT NULL AUTO_INCREMENT,
  `article_id` INT(11) DEFAULT NULL,
  `provider` VARCHAR(30) NOT NULL DEFAULT 'gemini',
  `model` VARCHAR(80) DEFAULT NULL,
  `status` ENUM('sukses','gagal') NOT NULL,
  `http_code` INT(11) DEFAULT NULL,
  `error_message` TEXT DEFAULT NULL,
  `raw_response` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_by` VARCHAR(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_ai_logs_article` (`article_id`),
  KEY `idx_ai_logs_status_date` (`status`, `created_at`),
  CONSTRAINT `fk_ai_logs_article`
    FOREIGN KEY (`article_id`) REFERENCES `article` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Seed Akun Uji (password sudah di-hash menggunakan password_hash() bcrypt)
-- Akun demo penguji : demo  / demo123
-- Akun admin lokal  : admin / admin123
-- --------------------------------------------------------
INSERT IGNORE INTO `user` (`id`, `username`, `password`, `created_at`, `created_by`) VALUES
(1, 'admin', '$2y$10$1ZJjBraxgtnJADBux1jN0Os89IQ9GoMFTRJ4wWMIk/oPtVx7zhL9m', '2026-12-24 10:00:00', 'system'),
(2, 'demo',  '$2y$10$KSFPmOHu9QZon0VOc1qzHOZVgGzcm5QmIxBIaN6thW/gXZZSwuokG', '2026-12-31 16:00:00', 'admin');

-- --------------------------------------------------------
-- Seed Artikel Demo (4 sudah memiliki contoh tag/mood + 2 siap diuji tombol Analisis AI)
-- --------------------------------------------------------
INSERT IGNORE INTO `article`
  (`id`, `judul`, `isi`, `gambar`, `tanggal`, `username`, `created_at`, `created_by`, `mood`, `mood_word`, `ai_status`, `ai_source`, `ai_analyzed_at`, `ai_error`)
VALUES
(1, 'Belajar di Perpustakaan Kampus', 'Hari ini menghabiskan sore di perpustakaan kampus untuk merangkum materi Pemrograman Berbasis Web dan menyiapkan rancangan skema database Smart Journal bersama kelompok. Suasananya tenang dan fokus.', 'library.jpeg', '2026-12-18 15:30:00', 'demo', '2026-12-18 15:30:00', 'demo', 'positif', 'tenang', 'sukses', 'ai', '2026-12-18 15:35:00', NULL),
(2, 'Diskusi Pembagian Tugas di Ruang Kelas', 'Setelah kelas selesai, tim berdiskusi di ruang kelas membahas pembagian ticket Backend AI, Backend Aplikasi, Frontend, serta jadwal deploy ke hosting publik.', 'activity.png', '2026-12-21 14:20:00', 'demo', '2026-12-21 14:20:00', 'demo', 'netral', 'fokus', 'sukses', 'ai', '2026-12-21 14:25:00', NULL),
(3, 'Integrasi PHP Native dan Gemini API', 'Berhasil menghubungkan endpoint AJAX PHP Native dengan Google Gemini API menggunakan cURL dan JSON mode. Sempat menemui HTTP 503 pada model 3.8-flash lalu beralih ke gemini-3.5-flash-lite yang jauh lebih stabil.', 'learn_web.png', '2026-12-25 14:15:00', 'demo', '2026-12-25 14:15:00', 'demo', 'positif', 'semangat', 'sukses', 'ai', '2026-12-25 14:20:00', NULL),
(4, 'Revisi Desain Tema dan Uji Mobile', 'Menyelaraskan tampilan halaman publik dan admin memakai tema forest-sage dari Figma. Sempat lelah mencari penyebab overflow layar HP, tetapi akhirnya tuntas sebelum deadline.', 'figma.png', '2026-12-29 19:10:00', 'demo', '2026-12-29 19:10:00', 'demo', 'negatif', 'lelah', 'manual', 'manual', '2026-12-29 19:20:00', NULL),
(5, 'Persiapan Presentasi Proyek Akhir PBW', 'Hari ini seluruh fitur utama sudah aktif di hosting publik HTTPS. Selanjutnya tim menyusun dokumentasi teknis, user guide bergambar, dan latihan demo lima menit.', 'learn_web.png', '2026-12-31 11:00:00', 'demo', '2026-12-31 11:00:00', 'demo', NULL, NULL, 'belum', 'none', NULL, NULL),
(6, 'Catatan Awal Semester di Ruang Baca', 'Mengulas kembali dasar HTML, CSS, JavaScript, AJAX, dan PHP Native untuk mempersiapkan capstone Web Daily Journal sepanjang satu semester.', 'library.jpeg', '2026-11-12 09:40:00', 'demo', '2026-11-12 09:40:00', 'demo', NULL, NULL, 'belum', 'none', NULL, NULL);

-- --------------------------------------------------------
-- Seed Tags & Relasi article_tags
-- --------------------------------------------------------
INSERT IGNORE INTO `tags` (`id`, `name`, `slug`, `created_at`) VALUES
(1, 'kuliah', 'kuliah', '2026-12-18 15:35:00'),
(2, 'perpustakaan', 'perpustakaan', '2026-12-18 15:35:00'),
(3, 'database', 'database', '2026-12-18 15:35:00'),
(4, 'tim', 'tim', '2026-12-21 14:25:00'),
(5, 'pemrograman', 'pemrograman', '2026-12-25 14:20:00'),
(6, 'ai', 'ai', '2026-12-25 14:20:00'),
(7, 'desain', 'desain', '2026-12-29 19:20:00'),
(8, 'frontend', 'frontend', '2026-12-29 19:20:00');

INSERT IGNORE INTO `article_tags` (`article_id`, `tag_id`, `source`, `created_at`) VALUES
(1, 1, 'ai', '2026-12-18 15:35:00'),
(1, 2, 'ai', '2026-12-18 15:35:00'),
(1, 3, 'ai', '2026-12-18 15:35:00'),
(2, 1, 'ai', '2026-12-21 14:25:00'),
(2, 4, 'ai', '2026-12-21 14:25:00'),
(3, 3, 'ai', '2026-12-25 14:20:00'),
(3, 5, 'ai', '2026-12-25 14:20:00'),
(3, 6, 'ai', '2026-12-25 14:20:00'),
(4, 7, 'manual', '2026-12-29 19:20:00'),
(4, 8, 'manual', '2026-12-29 19:20:00');

-- --------------------------------------------------------
-- Seed Gallery Demo (3 foto agar carousel 3-frame langsung terisi)
-- --------------------------------------------------------
INSERT IGNORE INTO `gallery`
  (`id`, `judul`, `gambar`, `tanggal`, `username`, `created_at`, `created_by`, `alt_text`, `kategori`)
VALUES
(1, 'Suasana Perpustakaan Kampus', 'library.jpeg', '2026-12-18 16:00:00', 'demo', '2026-12-18 16:00:00', 'demo', 'Dokumentasi belajar kelompok di perpustakaan kampus', 'Kampus'),
(2, 'Kegiatan Diskusi Kelas', 'activity.png', '2026-12-21 15:00:00', 'demo', '2026-12-21 15:00:00', 'demo', 'Aktivitas diskusi mata kuliah Pemrograman Berbasis Web', 'Kelas'),
(3, 'Eksplorasi Desain Antarmuka', 'figma.png', '2026-12-29 20:00:00', 'demo', '2026-12-29 20:00:00', 'demo', 'Perancangan antarmuka Smart Journal pada Figma', 'Desain');

-- --------------------------------------------------------
-- Seed Contoh Log AI (1 sukses + 1 simulasi kegagalan HTTP 503)
-- --------------------------------------------------------
INSERT IGNORE INTO `ai_logs`
  (`id`, `article_id`, `provider`, `model`, `status`, `http_code`, `error_message`, `raw_response`, `created_at`, `created_by`)
VALUES
(1, 3, 'gemini', 'gemini-3.5-flash-lite', 'sukses', 200, NULL, '{"tags":["pemrograman","database","ai"],"mood":"positif","mood_word":"semangat"}', '2026-12-25 14:20:00', 'demo'),
(2, 4, 'gemini', 'gemini-3.8-flash', 'gagal', 503, 'Layanan AI sedang sibuk (HTTP 503). Silakan coba lagi beberapa saat atau isi manual.', '{"error":{"code":503,"status":"UNAVAILABLE"}}', '2026-12-29 19:15:00', 'demo');

COMMIT;
